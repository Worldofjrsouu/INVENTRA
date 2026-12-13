<?php

namespace App\Services;

use App\Models\InventoryTransaction;
use App\Models\ReplenishmentRequest;
use App\Models\SupplierDelivery;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Builds role-specific, read-only dashboard action queues.
 * Every count is a real aggregate query; no dashboard action mutates stock.
 */
class DashboardQueueService
{
    protected function deliveriesReady(): bool
    {
        return Schema::hasTable('supplier_deliveries');
    }

    protected function requestsReady(): bool
    {
        return Schema::hasTable('replenishment_requests');
    }

    protected function discrepancyReady(): bool
    {
        return $this->deliveriesReady() && Schema::hasColumn('supplier_deliveries', 'discrepancy_status');
    }

    public function overdueDeliveryCount(): int
    {
        return $this->deliveriesReady() ? SupplierDelivery::overdue()->count() : 0;
    }

    public function openDiscrepancyCount(): int
    {
        return $this->discrepancyReady()
            ? SupplierDelivery::where('discrepancy_status', SupplierDelivery::DISCREPANCY_OPEN)->count()
            : 0;
    }

    public function pendingProcurementReviewCount(): int
    {
        return $this->requestsReady()
            ? ReplenishmentRequest::where('status', ReplenishmentRequest::STATUS_PENDING_PROCUREMENT)->count()
            : 0;
    }

    public function pendingRequestCount(): int
    {
        return $this->requestsReady()
            ? ReplenishmentRequest::whereIn('status', ReplenishmentRequest::ADMIN_REVIEWABLE_STATUSES)->count()
            : 0;
    }

    /** Approved requests with some (but not all) quantity accepted into stock. */
    public function partiallyFulfilledRequestCount(): int
    {
        if (!$this->requestsReady() || !$this->deliveriesReady()) {
            return 0;
        }

        $hasProposed = Schema::hasColumn('replenishment_requests', 'proposed_quantity');
        $targetExpr = $hasProposed
            ? 'COALESCE(r.proposed_quantity, r.quantity)'
            : 'r.quantity';
        $groupByCols = $hasProposed
            ? ['r.id', 'r.quantity', 'r.proposed_quantity']
            : ['r.id', 'r.quantity'];

        return DB::table('replenishment_requests as r')
            ->join('supplier_deliveries as d', 'd.replenishment_request_id', '=', 'r.id')
            ->where('r.status', ReplenishmentRequest::STATUS_APPROVED)
            ->whereIn('d.status', SupplierDelivery::COMPLETED_STATUSES)
            ->groupBy($groupByCols)
            ->havingRaw("SUM(d.actual_received_quantity) > 0 AND SUM(d.actual_received_quantity) < {$targetExpr}")
            ->select('r.id')
            ->get()
            ->count();
    }

    /** Approved requests that still have quantity not received and not already committed to open deliveries. */
    public function awaitingCoordinationCount(): int
    {
        if (!$this->requestsReady()) {
            return 0;
        }

        if (!$this->deliveriesReady()) {
            return ReplenishmentRequest::where('status', ReplenishmentRequest::STATUS_APPROVED)->count();
        }

        $completed = "'" . implode("','", SupplierDelivery::COMPLETED_STATUSES) . "'";
        $targetExpr = Schema::hasColumn('replenishment_requests', 'proposed_quantity')
            ? 'COALESCE(replenishment_requests.proposed_quantity, replenishment_requests.quantity)'
            : 'replenishment_requests.quantity';

        return (int) ReplenishmentRequest::where('status', ReplenishmentRequest::STATUS_APPROVED)
            ->whereRaw(
                "{$targetExpr} > COALESCE((SELECT SUM(d.actual_received_quantity) FROM supplier_deliveries d WHERE d.replenishment_request_id = replenishment_requests.id AND d.status IN ({$completed})), 0)"
                . " + COALESCE((SELECT SUM(d2.expected_quantity) FROM supplier_deliveries d2 WHERE d2.replenishment_request_id = replenishment_requests.id AND d2.status NOT IN ({$completed})), 0)"
            )
            ->count();
    }

    public function forAdmin(): array
    {
        $recent = $this->recentTransactions();

        return [
            'title' => 'Admin Action Queue',
            'items' => [
                $this->item('Pending Approvals', $this->pendingRequestCount(), 'urgent', 'clipboard-check', 'Procurement proposals awaiting final Admin approval', route('admin.replenishment-requests.index', ['status' => 'pending_admin'])),
                $this->item('Open Discrepancies', $this->openDiscrepancyCount(), 'urgent', 'alert-octagon', 'Delivery discrepancies awaiting resolution', route('admin.deliveries.index', ['discrepancy' => 'open'])),
                $this->item('Overdue Deliveries', $this->overdueDeliveryCount(), 'urgent', 'clock', 'Past expected date and not yet received', route('admin.deliveries.index', ['status' => 'overdue'])),
                $this->item('Partially Fulfilled', $this->partiallyFulfilledRequestCount(), 'info', 'package-open', 'Approved requests with balance still outstanding', route('admin.replenishment-requests.index', ['status' => 'approved', 'fulfillment' => 'partially_fulfilled'])),
            ],
            'recent_title' => 'Recent Inventory Activity',
            'recent'       => $recent->map(fn ($tx) => [
                'label' => ($tx->product?->product_name ?? 'Product') . ' — ' . ($tx->transaction_type === 'stock_in' ? '+' : '-') . $tx->quantity,
                'sub'   => ($tx->user?->name ?? 'System') . ' · ' . $tx->created_at?->format('M d, h:i A'),
            ])->all(),
        ];
    }

    public function forStaff(int $userId): array
    {
        $awaiting = $this->deliveriesReady()
            ? SupplierDelivery::whereIn('status', SupplierDelivery::PROCUREMENT_MUTABLE_STATUSES)->count()
            : 0;
        $partial = $this->deliveriesReady()
            ? SupplierDelivery::where('status', SupplierDelivery::STATUS_PARTIALLY_RECEIVED)->count()
            : 0;

        $metrics = app(InventoryService::class)->getMetrics();
        $lowOrOut = $metrics['lowStockCount'] + $metrics['outOfStockCount'];
        $expiry = $metrics['expiredCount'] + $metrics['expiringSoonCount'];

        $recent = $this->recentTransactions();

        return [
            'title' => 'Staff Action Queue',
            'items' => [
                $this->item('Awaiting Verification', $awaiting, 'urgent', 'package-check', 'Incoming deliveries to physically verify', route('staff.deliveries.index', ['status' => 'incoming'])),
                $this->item('Overdue Deliveries', $this->overdueDeliveryCount(), 'urgent', 'clock', 'Expected date passed, not yet received', route('staff.deliveries.index', ['status' => 'overdue'])),
                $this->item('Partially Received', $partial, 'info', 'package-open', 'Short deliveries needing follow-up', route('staff.deliveries.index', ['status' => 'partially_received'])),
                $this->item('Low / Out of Stock', $lowOrOut, 'urgent', 'alert-triangle', 'Products needing replenishment attention', route('staff.inventory.index')),
                $this->item('Expired / Expiring Soon', $expiry, 'info', 'calendar-clock', 'Expired or expiring within 60 days', route('staff.inventory.index')),
            ],
            'recent_title' => 'Recent Stock Activity',
            'recent'       => $recent->map(fn ($tx) => [
                'label' => ($tx->product?->product_name ?? 'Product') . ' — ' . ($tx->transaction_type === 'stock_in' ? '+' : '-') . $tx->quantity,
                'sub'   => ($tx->user?->name ?? 'System') . ' · ' . $tx->created_at?->format('M d, h:i A'),
            ])->all(),
        ];
    }

    public function forProcurement(): array
    {
        $awaitingSupplier = $this->deliveriesReady()
            ? SupplierDelivery::whereIn('status', [SupplierDelivery::STATUS_PENDING, SupplierDelivery::STATUS_IN_TRANSIT])->count()
            : 0;

        $recent = $this->deliveriesReady()
            ? SupplierDelivery::with(['supplier', 'product'])->latest('updated_at')->take(5)->get()
            : collect();

        return [
            'title' => 'Procurement Action Queue',
            'items' => [
                $this->item('Pending Proposal Review', $this->pendingProcurementReviewCount(), 'urgent', 'file-edit', 'Staff requests awaiting supplier & quantity proposal', route('procurement.replenishment-requests.index', ['status' => 'pending_procurement'])),
                $this->item('Awaiting Coordination', $this->awaitingCoordinationCount(), 'urgent', 'clipboard-check', 'Approved requests needing delivery scheduling', route('procurement.replenishment-requests.index', ['status' => 'approved'])),
                $this->item('Awaiting Supplier Updates', $awaitingSupplier, 'info', 'truck', 'Pending or in-transit deliveries', route('procurement.deliveries.index')),
                $this->item('Overdue Deliveries', $this->overdueDeliveryCount(), 'urgent', 'clock', 'Past expected date and not yet received', route('procurement.deliveries.index', ['status' => 'overdue'])),
                $this->item('Open Discrepancies', $this->openDiscrepancyCount(), 'urgent', 'alert-octagon', 'Supplier discrepancies to follow up', route('procurement.deliveries.index')),
                $this->item('Partially Fulfilled', $this->partiallyFulfilledRequestCount(), 'info', 'package-open', 'Approved requests with balance outstanding', route('procurement.replenishment-requests.index', ['status' => 'approved'])),
            ],
            'recent_title' => 'Recent Delivery Status Changes',
            'recent'       => $recent->map(fn ($d) => [
                'label' => '#' . $d->id . ' ' . ($d->product?->product_name ?? 'Product') . ' — ' . $d->statusLabel(),
                'sub'   => ($d->supplier?->supplier_name ?? 'Supplier') . ' · ' . $d->updated_at?->format('M d, h:i A'),
            ])->all(),
        ];
    }

    protected function recentTransactions()
    {
        return Schema::hasTable('inventory_transactions')
            ? InventoryTransaction::with(['product', 'user'])->latest()->take(5)->get()
            : collect();
    }

    protected function item(string $label, int $count, string $level, string $icon, string $hint, string $url): array
    {
        return compact('label', 'count', 'level', 'icon', 'hint', 'url');
    }
}
