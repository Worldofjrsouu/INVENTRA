<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ReplenishmentRequest;
use App\Models\SupplierDelivery;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class AdminReplenishmentRequestController extends Controller
{
    public function index(Request $request)
    {
        $statusFilter      = trim((string) $request->query('status', 'all')) ?: 'all';
        $priorityFilter    = trim((string) $request->query('priority', 'all')) ?: 'all';
        $fulfillmentFilter = trim((string) $request->query('fulfillment', 'all')) ?: 'all';
        $productFilter     = trim((string) $request->query('product_id', ''));
        $requesterFilter   = trim((string) $request->query('requested_by', ''));
        $search            = trim((string) $request->query('search', ''));
        $tableReady        = Schema::hasTable('replenishment_requests');

        if (!$tableReady) {
            return view('admin.replenishment_requests.index', [
                'requests'          => collect(),
                'statusFilter'      => $statusFilter,
                'priorityFilter'    => $priorityFilter,
                'fulfillmentFilter' => $fulfillmentFilter,
                'productFilter'     => $productFilter,
                'requesterFilter'   => $requesterFilter,
                'search'            => $search,
                'stats'             => ['pending' => 0, 'approved' => 0, 'rejected' => 0],
                'products'          => collect(),
                'requesters'        => collect(),
                'tableReady'        => false,
            ]);
        }

        $completedStatusesSql = "'" . implode("','", SupplierDelivery::COMPLETED_STATUSES) . "'";

        $requests = ReplenishmentRequest::with(['product.category', 'requester', 'reviewer', 'deliveries'])
            ->when($statusFilter !== 'all', fn ($q) => $q->where('status', $statusFilter))
            ->when($priorityFilter !== 'all', fn ($q) => $q->where('priority', $priorityFilter))
            ->when($fulfillmentFilter === 'partially_fulfilled' && Schema::hasTable('supplier_deliveries'), function ($q) use ($completedStatusesSql) {
                $q->where('status', ReplenishmentRequest::STATUS_APPROVED)
                    ->whereRaw(
                        "COALESCE((SELECT SUM(d.actual_received_quantity) FROM supplier_deliveries d WHERE d.replenishment_request_id = replenishment_requests.id AND d.status IN ({$completedStatusesSql})), 0) > 0"
                    )
                    ->whereRaw(
                        "COALESCE((SELECT SUM(d.actual_received_quantity) FROM supplier_deliveries d WHERE d.replenishment_request_id = replenishment_requests.id AND d.status IN ({$completedStatusesSql})), 0) < replenishment_requests.quantity"
                    );
            })
            ->when($productFilter !== '', fn ($q) => $q->where('product_id', (int) $productFilter))
            ->when($requesterFilter !== '', fn ($q) => $q->where('requested_by', (int) $requesterFilter))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('reason', 'like', "%{$search}%")
                        ->orWhere('decision_notes', 'like', "%{$search}%")
                        ->orWhereHas('product', fn ($p) => $p->withTrashed()->where('product_name', 'like', "%{$search}%"))
                        ->orWhereHas('requester', fn ($u) => $u->where('name', 'like', "%{$search}%"));
                });
            })
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 WHEN status = 'approved' THEN 1 ELSE 2 END")
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $stats = [
            'pending'  => ReplenishmentRequest::where('status', ReplenishmentRequest::STATUS_PENDING)->count(),
            'approved' => ReplenishmentRequest::where('status', ReplenishmentRequest::STATUS_APPROVED)->count(),
            'rejected' => ReplenishmentRequest::where('status', ReplenishmentRequest::STATUS_REJECTED)->count(),
        ];

        $products   = Product::withTrashed()->orderBy('product_name')->get(['id', 'product_name']);
        $requesters = User::where('role', 'staff')->orderBy('name')->get(['id', 'name']);

        return view('admin.replenishment_requests.index', compact(
            'requests',
            'statusFilter',
            'priorityFilter',
            'fulfillmentFilter',
            'productFilter',
            'requesterFilter',
            'search',
            'stats',
            'products',
            'requesters',
            'tableReady'
        ));
    }

    public function show(ReplenishmentRequest $replenishmentRequest)
    {
        $replenishmentRequest->load([
            'product.category',
            'product.supplier',
            'requester',
            'reviewer',
            'deliveries.supplier',
            'deliveries.creator',
            'deliveries.receiver',
        ]);

        return view('admin.replenishment_requests.show', compact('replenishmentRequest'));
    }

    public function approve(Request $request, ReplenishmentRequest $replenishmentRequest)
    {
        $validated = $request->validate([
            'decision_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($replenishmentRequest, $validated) {
            /** @var ReplenishmentRequest $locked */
            $locked = ReplenishmentRequest::where('id', $replenishmentRequest->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (!$locked->isPending()) {
                throw ValidationException::withMessages([
                    'status' => "Replenishment request #{$locked->id} has already been {$locked->status} and cannot be reviewed again.",
                ]);
            }

            $activeProduct = Product::where('id', $locked->product_id)->exists();
            if (!$activeProduct) {
                throw ValidationException::withMessages([
                    'product_id' => 'Cannot approve this replenishment request because the referenced product is archived. Restore the product first or reject the request.',
                ]);
            }

            $locked->update([
                'status'         => ReplenishmentRequest::STATUS_APPROVED,
                'reviewed_by'    => (int) Auth::id(),
                'reviewed_at'    => now(),
                'decision_notes' => isset($validated['decision_notes']) && trim((string) $validated['decision_notes']) !== ''
                    ? trim((string) $validated['decision_notes'])
                    : null,
            ]);
        });

        return redirect()
            ->route('admin.replenishment-requests.show', $replenishmentRequest)
            ->with('success', "Replenishment request #{$replenishmentRequest->id} approved. Procurement Officer can now coordinate linked deliveries.");
    }

    public function reject(Request $request, ReplenishmentRequest $replenishmentRequest)
    {
        $validated = $request->validate([
            'decision_notes' => ['required', 'string', 'max:1000'],
        ], [
            'decision_notes.required' => 'Decision notes are required when rejecting a replenishment request.',
        ]);

        DB::transaction(function () use ($replenishmentRequest, $validated) {
            /** @var ReplenishmentRequest $locked */
            $locked = ReplenishmentRequest::where('id', $replenishmentRequest->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (!$locked->isPending()) {
                throw ValidationException::withMessages([
                    'status' => "Replenishment request #{$locked->id} has already been {$locked->status} and cannot be reviewed again.",
                ]);
            }

            $locked->update([
                'status'         => ReplenishmentRequest::STATUS_REJECTED,
                'reviewed_by'    => (int) Auth::id(),
                'reviewed_at'    => now(),
                'decision_notes' => trim($validated['decision_notes']),
            ]);
        });

        return redirect()
            ->route('admin.replenishment-requests.show', $replenishmentRequest)
            ->with('success', "Replenishment request #{$replenishmentRequest->id} rejected with recorded decision notes.");
    }
}
