<?php

namespace App\Services;

use App\Models\InventoryTransaction;
use App\Models\ReplenishmentRequest;
use App\Models\Supplier;
use App\Models\SupplierDelivery;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

class SupplierProfileService
{
    /**
     * Build the complete, role-scoped, N+1-free profile payload for a Supplier.
     *
     * @param  'admin'|'procurement'|'staff'  $role
     * @return array{
     *     activeTab: string,
     *     metrics: array<string, int>,
     *     products: LengthAwarePaginator,
     *     deliveries: LengthAwarePaginator,
     *     replenishmentRequests: LengthAwarePaginator,
     *     activityLog: Collection<int, array<string, mixed>>,
     *     hasDeliveriesTable: bool,
     *     hasReplenishmentTable: bool
     * }
     */
    public function build(Supplier $supplier, Request $request, string $role, ?int $viewerUserId = null): array
    {
        $validTabs = ['overview', 'products', 'deliveries', 'replenishment', 'activity'];
        $requestedTab = (string) $request->query('tab', 'overview');
        $activeTab = in_array($requestedTab, $validTabs, true) ? $requestedTab : 'overview';

        $hasDeliveriesTable = Schema::hasTable('supplier_deliveries');
        $hasDiscrepancyCol  = $hasDeliveriesTable && Schema::hasColumn('supplier_deliveries', 'discrepancy_status');
        $hasReplenishmentTable = Schema::hasTable('replenishment_requests');
        $hasReplenishmentFk    = $hasDeliveriesTable && Schema::hasColumn('supplier_deliveries', 'replenishment_request_id');

        // 1. Overview metrics strictly from actual DB records for this supplier
        $activeProductsCount = $supplier->products()->count();
        $lowStockProductsCount = $supplier->products()
            ->where(function ($q) {
                $q->where('stock_quantity', '<=', 0)
                    ->orWhereColumn('stock_quantity', '<=', 'low_stock_threshold');
            })
            ->count();

        $totalDeliveries             = 0;
        $completedDeliveries         = 0;
        $pendingDeliveries           = 0;
        $inTransitDeliveries         = 0;
        $partiallyReceivedDeliveries = 0;
        $delayedOrOverdueDeliveries  = 0;
        $openDiscrepancies           = 0;

        if ($hasDeliveriesTable) {
            $baseDeliveries = $supplier->supplierDeliveries();

            $totalDeliveries             = (clone $baseDeliveries)->count();
            $completedDeliveries         = (clone $baseDeliveries)->where('status', SupplierDelivery::STATUS_RECEIVED)->count();
            $pendingDeliveries           = (clone $baseDeliveries)->where('status', SupplierDelivery::STATUS_PENDING)->count();
            $inTransitDeliveries         = (clone $baseDeliveries)->where('status', SupplierDelivery::STATUS_IN_TRANSIT)->count();
            $partiallyReceivedDeliveries = (clone $baseDeliveries)->where('status', SupplierDelivery::STATUS_PARTIALLY_RECEIVED)->count();
            $delayedOrOverdueDeliveries  = (clone $baseDeliveries)
                ->where(function ($q) {
                    $q->where('status', SupplierDelivery::STATUS_DELAYED)
                        ->orWhere(fn ($overdue) => $overdue->overdue());
                })
                ->count();

            if ($hasDiscrepancyCol) {
                $openDiscrepancies = (clone $baseDeliveries)
                    ->where('discrepancy_status', SupplierDelivery::DISCREPANCY_OPEN)
                    ->count();
            }
        }

        // 2. Paginated active products supplied (eager-loaded category)
        $products = $supplier->products()
            ->with('category')
            ->orderBy('product_name')
            ->paginate(10, ['*'], 'products_page')
            ->withQueryString();

        // 3. Paginated supplier delivery history (eager-loaded relationships)
        if ($hasDeliveriesTable) {
            $deliveryRelations = ['product', 'creator', 'receiver', 'inventoryTransaction'];
            if ($hasReplenishmentTable && $hasReplenishmentFk) {
                $deliveryRelations[] = 'replenishmentRequest';
            }
            if ($hasDiscrepancyCol) {
                $deliveryRelations[] = 'discrepancyResolver';
            }

            $deliveries = $supplier->supplierDeliveries()
                ->with($deliveryRelations)
                ->latest()
                ->paginate(10, ['*'], 'deliveries_page')
                ->withQueryString();
        } else {
            $deliveries = new LengthAwarePaginator([], 0, 10, 1, [
                'path'     => $request->url(),
                'pageName' => 'deliveries_page',
            ]);
        }

        // 4. Paginated replenishment activity associated with this supplier (role-scoped)
        if ($hasReplenishmentTable) {
            $replenishmentQuery = ReplenishmentRequest::query()
                ->with(['product.category', 'proposedSupplier', 'requester', 'reviewer', 'deliveries'])
                ->where(function ($q) use ($supplier, $hasDeliveriesTable, $hasReplenishmentFk) {
                    $q->whereHas('product', fn ($p) => $p->withTrashed()->where('supplier_id', $supplier->id));

                    if (Schema::hasColumn('replenishment_requests', 'proposed_supplier_id')) {
                        $q->orWhere('proposed_supplier_id', $supplier->id);
                    }

                    if ($hasDeliveriesTable && $hasReplenishmentFk) {
                        $q->orWhereHas('deliveries', fn ($d) => $d->where('supplier_id', $supplier->id));
                    }
                });

            if ($role === 'procurement') {
                $replenishmentQuery->whereIn('status', [
                    ReplenishmentRequest::STATUS_PENDING_PROCUREMENT,
                    ReplenishmentRequest::STATUS_PENDING_ADMIN,
                    ReplenishmentRequest::STATUS_APPROVED,
                ]);
            } elseif ($role === 'staff' && $viewerUserId !== null) {
                $replenishmentQuery->where('requested_by', $viewerUserId);
            }

            $replenishmentRequests = $replenishmentQuery
                ->latest()
                ->paginate(10, ['*'], 'requests_page')
                ->withQueryString();
        } else {
            $replenishmentRequests = new LengthAwarePaginator([], 0, 10, 1, [
                'path'     => $request->url(),
                'pageName' => 'requests_page',
            ]);
        }

        // 5. Chronological Supplier Activity History from existing records (no duplicates)
        $activityLog = $this->buildActivityHistory(
            $supplier,
            $hasDeliveriesTable,
            $hasDiscrepancyCol,
            $hasReplenishmentTable && $hasReplenishmentFk
        );

        $metrics = [
            'active_products'     => $activeProductsCount,
            'low_stock_products'  => $lowStockProductsCount,
            'total_deliveries'    => $totalDeliveries,
            'completed_deliveries' => $completedDeliveries,
            'pending_deliveries'  => $pendingDeliveries,
            'in_transit_deliveries' => $inTransitDeliveries,
            'partially_received'  => $partiallyReceivedDeliveries,
            'delayed_or_overdue'  => $delayedOrOverdueDeliveries,
            'open_discrepancies'  => $openDiscrepancies,
            'replenishment_count' => $replenishmentRequests->total(),
        ];

        return compact(
            'activeTab',
            'metrics',
            'products',
            'deliveries',
            'replenishmentRequests',
            'activityLog',
            'hasDeliveriesTable',
            'hasReplenishmentTable'
        );
    }

    /**
     * Assemble a chronological feed of supplier-related inventory activities
     * strictly from existing supplier_deliveries and inventory_transactions records.
     *
     * @return Collection<int, array<string, mixed>>
     */
    private function buildActivityHistory(
        Supplier $supplier,
        bool $hasDeliveriesTable,
        bool $hasDiscrepancyCol,
        bool $hasReplenishmentRelation
    ): Collection {
        $events = collect();
        $linkedTransactionIds = [];

        if ($hasDeliveriesTable) {
            $relations = ['product', 'creator', 'receiver'];
            if ($hasDiscrepancyCol) {
                $relations[] = 'discrepancyResolver';
            }
            if ($hasReplenishmentRelation) {
                $relations[] = 'replenishmentRequest';
            }

            $deliveries = $supplier->supplierDeliveries()
                ->with($relations)
                ->latest()
                ->take(30)
                ->get();

            foreach ($deliveries as $delivery) {
                if ($delivery->inventory_transaction_id) {
                    $linkedTransactionIds[] = (int) $delivery->inventory_transaction_id;
                }

                $productName = $delivery->product?->product_name ?? 'Unknown Product';
                $refSuffix   = $delivery->supplier_reference ? " ({$delivery->supplier_reference})" : '';
                $reqSuffix   = ($hasReplenishmentRelation && $delivery->replenishment_request_id)
                    ? " · Request #{$delivery->replenishment_request_id}"
                    : '';

                // Event 1: Delivery created / scheduled
                if ($delivery->created_at) {
                    $events->push([
                        'timestamp' => $delivery->created_at,
                        'type'      => 'delivery_created',
                        'badge'     => 'Delivery Scheduled',
                        'tone'      => 'blue',
                        'title'     => "Delivery #{$delivery->id}{$refSuffix} scheduled for {$productName}",
                        'detail'    => "Planned quantity: {$delivery->expected_quantity} unit(s)"
                            . ($delivery->expected_delivery_date ? ' · Expected: ' . $delivery->expected_delivery_date->format('M d, Y') : '')
                            . $reqSuffix,
                        'actor'     => $delivery->creator?->name ?? 'System',
                    ]);
                }

                // Event 2: Delivery status updated to in_transit or delayed (before receipt)
                if (
                    in_array($delivery->status, [SupplierDelivery::STATUS_IN_TRANSIT, SupplierDelivery::STATUS_DELAYED], true)
                    && $delivery->updated_at
                    && $delivery->created_at
                    && $delivery->updated_at->gt($delivery->created_at)
                ) {
                    $events->push([
                        'timestamp' => $delivery->updated_at,
                        'type'      => 'delivery_status',
                        'badge'     => $delivery->status === SupplierDelivery::STATUS_DELAYED ? 'Delivery Delayed' : 'In Transit',
                        'tone'      => $delivery->status === SupplierDelivery::STATUS_DELAYED ? 'amber' : 'indigo',
                        'title'     => "Delivery #{$delivery->id}{$refSuffix} marked {$delivery->statusLabel()}",
                        'detail'    => "{$productName} · Planned: {$delivery->expected_quantity} unit(s)"
                            . ($delivery->notes ? " · Notes: {$delivery->notes}" : ''),
                        'actor'     => $delivery->creator?->name ?? 'Procurement',
                    ]);
                }

                // Event 3: Delivery receipt confirmed (received or partially received)
                if ($delivery->received_at) {
                    $isPartial = $delivery->isPartiallyReceived();
                    $txRef = $delivery->inventory_transaction_id ? " · Inventory Transaction #{$delivery->inventory_transaction_id}" : '';
                    $discNote = $delivery->discrepancy_notes ? " · Discrepancy: {$delivery->discrepancy_notes}" : '';

                    $events->push([
                        'timestamp' => $delivery->received_at,
                        'type'      => $isPartial ? 'delivery_partial' : 'delivery_received',
                        'badge'     => $isPartial ? 'Partially Received' : 'Receipt Confirmed',
                        'tone'      => $isPartial ? 'amber' : 'green',
                        'title'     => "Delivery #{$delivery->id}{$refSuffix} verified — {$delivery->actual_received_quantity} of {$delivery->expected_quantity} unit(s) received",
                        'detail'    => "{$productName}{$txRef}{$discNote}",
                        'actor'     => $delivery->receiver?->name ?? 'Inventory Staff',
                    ]);
                }

                // Event 4: Discrepancy resolved by Admin
                if ($hasDiscrepancyCol && $delivery->discrepancy_resolved_at) {
                    $events->push([
                        'timestamp' => $delivery->discrepancy_resolved_at,
                        'type'      => 'discrepancy_resolved',
                        'badge'     => 'Discrepancy Resolved',
                        'tone'      => 'green',
                        'title'     => "Discrepancy resolved on Delivery #{$delivery->id}{$refSuffix}",
                        'detail'    => ($delivery->discrepancy_resolution_notes ?: 'Discrepancy closed after administrative review.')
                            . " ({$productName})",
                        'actor'     => $delivery->discrepancyResolver?->name ?? 'Admin',
                    ]);
                }
            }
        }

        // Event 5: Direct supplier-linked inventory transactions not already represented by a delivery receipt
        $txQuery = InventoryTransaction::with(['product', 'user'])
            ->where('supplier_id', $supplier->id)
            ->latest()
            ->take(25);

        if (!empty($linkedTransactionIds)) {
            $txQuery->whereNotIn('id', $linkedTransactionIds);
        }

        foreach ($txQuery->get() as $tx) {
            $productName = $tx->product?->product_name ?? 'Unknown Product';
            $txType = (string) ($tx->transaction_type ?? '');
            $typeLabel = match ($txType) {
                'stock_in'   => 'Direct Stock-In',
                'stock_out'  => 'Stock-Out',
                'adjustment' => 'Stock Adjustment',
                default      => ucfirst($txType),
            };
            $tone = match ($txType) {
                'stock_in'   => 'green',
                'stock_out'  => 'red',
                default      => 'slate',
            };

            $events->push([
                'timestamp' => $tx->created_at,
                'type'      => 'inventory_transaction',
                'badge'     => $typeLabel,
                'tone'      => $tone,
                'title'     => "Transaction #{$tx->id}: {$typeLabel} ({$tx->quantity} unit(s)) — {$productName}",
                'detail'    => $tx->remarks ?: 'Recorded via Inventory Management',
                'actor'     => $tx->user?->name ?? 'System',
            ]);
        }

        return $events
            ->sortByDesc(fn (array $event) => $event['timestamp']?->getTimestamp() ?? 0)
            ->take(50)
            ->values();
    }
}
