<?php

namespace App\Http\Controllers\Procurement;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ReplenishmentRequest;
use App\Models\Supplier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ReplenishmentRequestController extends Controller
{
    public function index(Request $request)
    {
        $statusFilter   = trim((string) $request->query('status', 'all')) ?: 'all';
        $priorityFilter = trim((string) $request->query('priority', 'all')) ?: 'all';
        $search         = trim((string) $request->query('search', ''));
        $tableReady     = Schema::hasTable('replenishment_requests');

        if (!$tableReady) {
            return view('procurement.replenishment_requests.index', [
                'requests'       => collect(),
                'statusFilter'   => $statusFilter,
                'priorityFilter' => $priorityFilter,
                'search'         => $search,
                'stats'          => [
                    'pending_procurement' => 0,
                    'pending_admin'       => 0,
                    'approved'            => 0,
                    'rejected'            => 0,
                ],
                'tableReady'     => false,
            ]);
        }

        $requests = ReplenishmentRequest::with(['product.category', 'product.supplier', 'proposedSupplier', 'requester', 'preparer', 'reviewer', 'deliveries'])
            ->when($statusFilter === 'pending_procurement', fn ($q) => $q->where('status', ReplenishmentRequest::STATUS_PENDING_PROCUREMENT))
            ->when($statusFilter === 'pending_admin', fn ($q) => $q->whereIn('status', ReplenishmentRequest::ADMIN_REVIEWABLE_STATUSES))
            ->when($statusFilter === 'approved', fn ($q) => $q->where('status', ReplenishmentRequest::STATUS_APPROVED))
            ->when($statusFilter === 'rejected', fn ($q) => $q->where('status', ReplenishmentRequest::STATUS_REJECTED))
            ->when($priorityFilter !== 'all', fn ($q) => $q->where('priority', $priorityFilter))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('reason', 'like', "%{$search}%")
                        ->orWhere('procurement_notes', 'like', "%{$search}%")
                        ->orWhere('decision_notes', 'like', "%{$search}%")
                        ->orWhereHas('product', fn ($p) => $p->withTrashed()->where('product_name', 'like', "%{$search}%"));
                });
            })
            ->orderByRaw("CASE WHEN status = 'pending_procurement' THEN 0 WHEN status = 'approved' THEN 1 WHEN status IN ('pending_admin', 'pending') THEN 2 ELSE 3 END")
            ->orderByRaw("CASE WHEN priority = 'urgent' THEN 0 WHEN priority = 'high' THEN 1 WHEN priority = 'normal' THEN 2 ELSE 3 END")
            ->latest()
            ->paginate(12)
            ->withQueryString();

        $stats = [
            'pending_procurement' => ReplenishmentRequest::where('status', ReplenishmentRequest::STATUS_PENDING_PROCUREMENT)->count(),
            'pending_admin'       => ReplenishmentRequest::whereIn('status', ReplenishmentRequest::ADMIN_REVIEWABLE_STATUSES)->count(),
            'approved'            => ReplenishmentRequest::where('status', ReplenishmentRequest::STATUS_APPROVED)->count(),
            'rejected'            => ReplenishmentRequest::where('status', ReplenishmentRequest::STATUS_REJECTED)->count(),
        ];

        return view('procurement.replenishment_requests.index', compact(
            'requests',
            'statusFilter',
            'priorityFilter',
            'search',
            'stats',
            'tableReady'
        ));
    }

    public function show(ReplenishmentRequest $replenishmentRequest)
    {
        $replenishmentRequest->load([
            'product.category',
            'product.supplier',
            'proposedSupplier',
            'requester',
            'preparer',
            'reviewer',
            'deliveries.supplier',
            'deliveries.receiver',
        ]);

        $suppliers = Supplier::orderBy('supplier_name')->get();

        return view('procurement.replenishment_requests.show', compact('replenishmentRequest', 'suppliers'));
    }

    /**
     * Prepare a replenishment proposal (confirm supplier, proposed quantity, expected delivery date, remarks)
     * and forward it to Admin for final approval. Procurement cannot give final approval or create a delivery here.
     */
    public function prepare(Request $request, ReplenishmentRequest $replenishmentRequest)
    {
        $validated = $request->validate([
            'proposed_supplier_id'   => ['required', 'integer', Rule::exists('suppliers', 'id')->whereNull('deleted_at')],
            'proposed_quantity'      => ['required', 'integer', 'min:1'],
            'proposed_delivery_date' => ['required', 'date'],
            'procurement_notes'      => ['nullable', 'string', 'max:1000'],
        ], [
            'proposed_supplier_id.exists' => 'Selected supplier is invalid or has been archived.',
        ]);

        DB::transaction(function () use ($replenishmentRequest, $validated) {
            /** @var ReplenishmentRequest $locked */
            $locked = ReplenishmentRequest::where('id', $replenishmentRequest->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (!$locked->isPendingProcurement()) {
                throw ValidationException::withMessages([
                    'status' => "Replenishment request #{$locked->id} is no longer awaiting Procurement review (current status: {$locked->statusLabel()}).",
                ]);
            }

            if (!Product::where('id', $locked->product_id)->exists()) {
                throw ValidationException::withMessages([
                    'product_id' => 'Cannot prepare proposal because the requested product has been archived.',
                ]);
            }

            $cleanNotes = isset($validated['procurement_notes']) ? trim((string) $validated['procurement_notes']) : '';

            $locked->update([
                'proposed_supplier_id'   => (int) $validated['proposed_supplier_id'],
                'proposed_quantity'      => (int) $validated['proposed_quantity'],
                'proposed_delivery_date' => $validated['proposed_delivery_date'],
                'procurement_notes'      => $cleanNotes !== '' ? $cleanNotes : null,
                'prepared_by'            => (int) Auth::id(),
                'prepared_at'            => now(),
                'status'                 => ReplenishmentRequest::STATUS_PENDING_ADMIN,
            ]);
        });

        return redirect()
            ->route('procurement.replenishment-requests.show', $replenishmentRequest)
            ->with('success', "Proposal for Request #{$replenishmentRequest->id} forwarded to Admin for final approval.");
    }
}
