<?php

namespace App\Http\Controllers\Procurement;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ReplenishmentRequest;
use App\Models\Supplier;
use App\Models\SupplierDelivery;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class DeliveryController extends Controller
{
    public function index(Request $request)
    {
        $statusFilter = trim((string) $request->query('status', 'all')) ?: 'all';
        $search = trim((string) $request->query('search', ''));
        $tableReady = Schema::hasTable('supplier_deliveries');

        if (!$tableReady) {
            return view('procurement.deliveries.index', [
                'deliveries'   => collect(),
                'statusFilter' => $statusFilter,
                'search'       => $search,
                'stats'        => ['pending' => 0, 'in_transit' => 0, 'delayed' => 0, 'received' => 0],
                'tableReady'   => false,
            ]);
        }

        $relations = ['supplier', 'product', 'creator', 'receiver', 'inventoryTransaction'];
        if (Schema::hasTable('replenishment_requests') && Schema::hasColumn('supplier_deliveries', 'replenishment_request_id')) {
            $relations[] = 'replenishmentRequest';
        }
        $hasDiscrepancyCol = Schema::hasColumn('supplier_deliveries', 'discrepancy_status');
        if ($hasDiscrepancyCol) {
            $relations[] = 'discrepancyResolver';
        }

        $deliveries = SupplierDelivery::with($relations)
            ->when($statusFilter === 'overdue', fn ($q) => $q->overdue())
            ->when($statusFilter !== 'all' && $statusFilter !== 'overdue', fn ($q) => $q->where('status', $statusFilter))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('supplier_reference', 'like', "%{$search}%")
                        ->orWhere('notes', 'like', "%{$search}%")
                        ->orWhere('discrepancy_notes', 'like', "%{$search}%")
                        ->orWhereHas('supplier', fn ($s) => $s->where('supplier_name', 'like', "%{$search}%"))
                        ->orWhereHas('product', fn ($p) => $p->where('product_name', 'like', "%{$search}%"));
                });
            })
            ->orderByRaw("CASE WHEN status = 'delayed' THEN 0 WHEN status = 'in_transit' THEN 1 WHEN status = 'pending' THEN 2 WHEN status = 'partially_received' THEN 3 ELSE 4 END")
            ->orderBy('expected_delivery_date', 'asc')
            ->paginate(12)
            ->withQueryString();

        $stats = [
            'pending'            => SupplierDelivery::where('status', SupplierDelivery::STATUS_PENDING)->count(),
            'in_transit'         => SupplierDelivery::where('status', SupplierDelivery::STATUS_IN_TRANSIT)->count(),
            'delayed'            => SupplierDelivery::where('status', SupplierDelivery::STATUS_DELAYED)->count(),
            'partially_received' => SupplierDelivery::where('status', SupplierDelivery::STATUS_PARTIALLY_RECEIVED)->count(),
            'received'           => SupplierDelivery::where('status', SupplierDelivery::STATUS_RECEIVED)->count(),
            'open_discrepancies' => $hasDiscrepancyCol
                ? SupplierDelivery::where('discrepancy_status', SupplierDelivery::DISCREPANCY_OPEN)->count()
                : 0,
            'overdue'            => SupplierDelivery::overdue()->count(),
        ];

        return view('procurement.deliveries.index', compact(
            'deliveries',
            'statusFilter',
            'search',
            'stats',
            'tableReady'
        ));
    }

    public function create(Request $request)
    {
        $suppliers = Supplier::orderBy('supplier_name')->get();
        $products  = Product::with('supplier')->orderBy('product_name')->get();

        $approvedRequests = Schema::hasTable('replenishment_requests')
            ? ReplenishmentRequest::with(['product.supplier', 'deliveries'])
                ->where('status', ReplenishmentRequest::STATUS_APPROVED)
                ->latest('reviewed_at')
                ->get()
                ->filter(fn (ReplenishmentRequest $req) => $req->remainingPlannedQuantity() > 0)
                ->values()
            : collect();

        $selectedRequestId = $request->query('replenishment_request_id');
        $selectedRequest = $selectedRequestId
            ? $approvedRequests->firstWhere('id', (int) $selectedRequestId)
            : null;

        return view('procurement.deliveries.create', compact(
            'suppliers',
            'products',
            'approvedRequests',
            'selectedRequest'
        ));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'replenishment_request_id' => ['required', 'integer', 'exists:replenishment_requests,id'],
            'supplier_id'              => ['required', 'integer', Rule::exists('suppliers', 'id')->whereNull('deleted_at')],
            'product_id'               => ['required', 'integer', Rule::exists('products', 'id')->whereNull('deleted_at')],
            'expected_quantity'        => ['required', 'integer', 'min:1'],
            'expected_delivery_date'   => ['required', 'date'],
            'supplier_reference'       => ['nullable', 'string', 'max:100'],
            'notes'                    => ['nullable', 'string', 'max:1000'],
        ], [
            'replenishment_request_id.required' => 'Every new supplier delivery must be linked to an Admin-approved replenishment request.',
            'replenishment_request_id.exists'   => 'The selected replenishment request does not exist.',
            'supplier_id.exists'                => 'Selected supplier is invalid or has been archived.',
            'product_id.exists'                 => 'Selected supplement product is invalid or has been archived.',
        ]);

        $delivery = DB::transaction(function () use ($validated) {
            /** @var ReplenishmentRequest $repRequest */
            $repRequest = ReplenishmentRequest::where('id', (int) $validated['replenishment_request_id'])
                ->lockForUpdate()
                ->firstOrFail();

            if (!$repRequest->isApproved()) {
                throw ValidationException::withMessages([
                    'replenishment_request_id' => 'Deliveries can only be created from Admin-approved replenishment requests.',
                ]);
            }

            if ((int) $validated['product_id'] !== (int) $repRequest->product_id) {
                throw ValidationException::withMessages([
                    'product_id' => 'The delivery product must match the approved replenishment request product.',
                ]);
            }

            if (!Product::where('id', $repRequest->product_id)->exists()) {
                throw ValidationException::withMessages([
                    'product_id' => 'Cannot schedule delivery because the product is archived.',
                ]);
            }

            if (!Supplier::where('id', (int) $validated['supplier_id'])->exists()) {
                throw ValidationException::withMessages([
                    'supplier_id' => 'Cannot schedule delivery because the supplier is archived.',
                ]);
            }

            $alreadyReceived = (int) SupplierDelivery::where('replenishment_request_id', $repRequest->id)
                ->whereIn('status', SupplierDelivery::COMPLETED_STATUSES)
                ->sum('actual_received_quantity');
            $openPlanned = (int) SupplierDelivery::where('replenishment_request_id', $repRequest->id)
                ->whereNotIn('status', SupplierDelivery::COMPLETED_STATUSES)
                ->sum('expected_quantity');
            $remaining = max(0, (int) $repRequest->quantity - ($alreadyReceived + $openPlanned));

            if ((int) $validated['expected_quantity'] > $remaining) {
                throw ValidationException::withMessages([
                    'expected_quantity' => "Expected quantity ({$validated['expected_quantity']}) exceeds the remaining approved request balance ({$remaining} unit(s) remaining out of {$repRequest->quantity}).",
                ]);
            }

            return SupplierDelivery::create([
                'supplier_id'              => (int) $validated['supplier_id'],
                'product_id'               => (int) $validated['product_id'],
                'replenishment_request_id' => $repRequest->id,
                'expected_quantity'        => (int) $validated['expected_quantity'],
                'expected_delivery_date'   => $validated['expected_delivery_date'],
                'supplier_reference'       => $validated['supplier_reference'] ?? null,
                'status'                   => SupplierDelivery::STATUS_PENDING,
                'notes'                    => $validated['notes'] ?? null,
                'created_by'               => (int) Auth::id(),
            ]);
        });

        return redirect()
            ->route('procurement.deliveries.index')
            ->with('success', "Supplier delivery #{$delivery->id} created for Approved Request #{$delivery->replenishment_request_id} (Pending). Stock will only update after Inventory Staff confirms physical receipt.");
    }

    public function edit(SupplierDelivery $delivery)
    {
        $relations = ['supplier', 'product', 'receiver', 'inventoryTransaction'];
        if (Schema::hasTable('replenishment_requests') && Schema::hasColumn('supplier_deliveries', 'replenishment_request_id')) {
            $relations[] = 'replenishmentRequest';
        }
        $delivery->load($relations);
        $suppliers = Supplier::orderBy('supplier_name')->get();
        $products  = Product::orderBy('product_name')->get();

        return view('procurement.deliveries.edit', compact('delivery', 'suppliers', 'products'));
    }

    public function update(Request $request, SupplierDelivery $delivery)
    {
        // Once physically received by Staff, Procurement may only update discrepancy/follow-up notes.
        if ($delivery->isReceived()) {
            $validated = $request->validate([
                'discrepancy_notes' => ['nullable', 'string', 'max:1000'],
                'notes'             => ['nullable', 'string', 'max:1000'],
            ]);

            $delivery->update([
                'discrepancy_notes' => $validated['discrepancy_notes'] ?? $delivery->discrepancy_notes,
                'notes'             => $validated['notes'] ?? $delivery->notes,
            ]);

            return redirect()
                ->route('procurement.deliveries.index')
                ->with('success', 'Follow-up notes updated for received delivery.');
        }

        $validated = $request->validate([
            'supplier_id'            => ['required', 'integer', 'exists:suppliers,id'],
            'product_id'             => ['required', 'integer', 'exists:products,id'],
            'expected_quantity'      => ['required', 'integer', 'min:1'],
            'expected_delivery_date' => ['required', 'date'],
            'supplier_reference'     => ['nullable', 'string', 'max:100'],
            'status'                 => ['required', Rule::in(SupplierDelivery::PROCUREMENT_MUTABLE_STATUSES)],
            'notes'                  => ['nullable', 'string', 'max:1000'],
            'discrepancy_notes'      => ['nullable', 'string', 'max:1000'],
        ], [
            'status.in' => 'Procurement Officers may only set delivery status to Pending, In Transit, or Delayed. Physical receipt confirmation must be performed by Inventory Staff.',
        ]);

        DB::transaction(function () use ($delivery, $validated) {
            if ($delivery->replenishment_request_id !== null) {
                /** @var ReplenishmentRequest $repRequest */
                $repRequest = ReplenishmentRequest::where('id', $delivery->replenishment_request_id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ((int) $validated['product_id'] !== (int) $repRequest->product_id) {
                    throw ValidationException::withMessages([
                        'product_id' => 'The delivery product must match the linked replenishment request product.',
                    ]);
                }

                $alreadyReceived = (int) SupplierDelivery::where('replenishment_request_id', $repRequest->id)
                    ->where('id', '!=', $delivery->id)
                    ->whereIn('status', SupplierDelivery::COMPLETED_STATUSES)
                    ->sum('actual_received_quantity');
                $otherOpenPlanned = (int) SupplierDelivery::where('replenishment_request_id', $repRequest->id)
                    ->where('id', '!=', $delivery->id)
                    ->whereNotIn('status', SupplierDelivery::COMPLETED_STATUSES)
                    ->sum('expected_quantity');
                $maxAllowed = max(0, (int) $repRequest->quantity - ($alreadyReceived + $otherOpenPlanned));

                if ((int) $validated['expected_quantity'] > $maxAllowed) {
                    throw ValidationException::withMessages([
                        'expected_quantity' => "Expected quantity ({$validated['expected_quantity']}) exceeds the remaining approved request balance ({$maxAllowed} unit(s) allowed).",
                    ]);
                }
            }

            $delivery->update($validated);
        });

        return redirect()
            ->route('procurement.deliveries.index')
            ->with('success', "Delivery #{$delivery->id} updated to {$delivery->statusLabel()}.");
    }
}
