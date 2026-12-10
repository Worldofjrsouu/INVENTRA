<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ReplenishmentRequest;
use App\Models\Supplier;
use App\Models\SupplierDelivery;
use App\Models\InventoryTransaction;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class InventoryService
{
    /**
     * Get centralized, consistent inventory metrics across the application.
     * When $categoryName is provided (and not 'all'), metrics are scoped to that category.
     */
    public function getMetrics(?string $categoryName = null): array
    {
        $today = Carbon::today()->toDateString();
        $sixtyDaysOut = Carbon::today()->addDays(60)->toDateString();
        $filterCategory = ($categoryName !== null && $categoryName !== '' && $categoryName !== 'all')
            ? $categoryName
            : null;

        $productQuery = fn () => Product::query()->when(
            $filterCategory,
            fn ($q) => $q->whereHas('category', fn ($catQ) => $catQ->where('name', $filterCategory))
        );

        $totalProducts = $productQuery()->count();
        $totalStockUnits = (int) ($productQuery()->sum('stock_quantity') ?? 0);
        $totalSuppliers = $filterCategory
            ? (int) $productQuery()->whereNotNull('supplier_id')->distinct('supplier_id')->count('supplier_id')
            : Supplier::count();

        $totalCostValue = (float) ($productQuery()->selectRaw('SUM(stock_quantity * purchase_price) as total')->value('total') ?? 0);
        $totalRetailValue = $totalCostValue;

        // In Stock: quantity strictly above the low stock threshold
        $inStockCount = $productQuery()->whereColumn('stock_quantity', '>', 'low_stock_threshold')->count();

        // Low Stock: quantity > 0 and <= threshold
        $lowStockCount = $productQuery()->where('stock_quantity', '>', 0)
            ->whereColumn('stock_quantity', '<=', 'low_stock_threshold')
            ->count();

        // Out of Stock: quantity <= 0
        $outOfStockCount = $productQuery()->where('stock_quantity', '<=', 0)->count();

        // Expired: ONLY count supplements that currently have physical stock on hand (> 0)
        $expiredCount = $productQuery()->where('stock_quantity', '>', 0)
            ->whereNotNull('expiration_date')
            ->where('expiration_date', '<', $today)
            ->count();

        // Expiring Soon (within 60 days, not yet expired, has stock)
        $expiringSoonCount = $productQuery()->where('stock_quantity', '>', 0)
            ->whereNotNull('expiration_date')
            ->where('expiration_date', '>=', $today)
            ->where('expiration_date', '<=', $sixtyDaysOut)
            ->count();

        return [
            'totalProducts'     => $totalProducts,
            'totalStockUnits'   => $totalStockUnits,
            'totalSuppliers'    => $totalSuppliers,
            'totalCostValue'    => $totalCostValue,
            'totalRetailValue'  => $totalRetailValue,
            'inStockCount'      => $inStockCount,
            'lowStockCount'     => $lowStockCount,
            'outOfStockCount'   => $outOfStockCount,
            'expiredCount'      => $expiredCount,
            'expiringSoonCount' => $expiringSoonCount,
        ];
    }

    /**
     * Build unified global alerts with role-aware target URLs.
     */
    public function getGlobalAlerts(?string $userRole = null): array
    {
        $metrics = $this->getMetrics();
        $items = [];

        $inventoryRoute = match ($userRole) {
            'staff' => route('staff.inventory.index'),
            'procurement' => route('procurement.reports.index'),
            default => route('inventory.index'),
        };

        if ($metrics['outOfStockCount'] > 0) {
            $items[] = [
                'level' => 'danger',
                'title' => 'Out of Stock Alert',
                'text'  => "{$metrics['outOfStockCount']} supplement(s) are at 0 quantity and need restocking.",
                'link'  => $inventoryRoute,
            ];
        }

        if ($metrics['lowStockCount'] > 0) {
            $items[] = [
                'level' => 'warning',
                'title' => 'Low Stock Warning',
                'text'  => "{$metrics['lowStockCount']} supplement(s) have reached or fallen below low stock threshold.",
                'link'  => $inventoryRoute,
            ];
        }

        if ($metrics['expiredCount'] > 0) {
            $items[] = [
                'level' => 'danger',
                'title' => 'Expiration Warning',
                'text'  => "{$metrics['expiredCount']} in-stock supplement(s) have passed their expiration date.",
                'link'  => $inventoryRoute,
            ];
        }

        return [
            'lowStock'   => $metrics['lowStockCount'],
            'outOfStock' => $metrics['outOfStockCount'],
            'expired'    => $metrics['expiredCount'],
            'total'      => count($items),
            'items'      => $items,
        ];
    }

    /**
     * Atomically receive stock (Stock In) for a product with concurrency protection.
     */
    public function recordStockIn(int $productId, int $quantity, ?int $userId, ?int $supplierId = null, ?string $remarks = null, ?string $expirationDate = null): InventoryTransaction
    {
        if ($quantity <= 0) {
            throw ValidationException::withMessages([
                'quantity' => 'Stock-in quantity must be a positive integer greater than zero.',
            ]);
        }

        return DB::transaction(function () use ($productId, $quantity, $userId, $supplierId, $remarks, $expirationDate) {
            /** @var Product $product */
            $product = Product::where('id', $productId)->lockForUpdate()->firstOrFail();

            $product->stock_quantity += $quantity;
            if ($expirationDate) {
                $product->expiration_date = $expirationDate;
            }
            if ($supplierId && !$product->supplier_id) {
                $product->supplier_id = $supplierId;
            }
            $product->save();

            return InventoryTransaction::create([
                'product_id'       => $product->id,
                'user_id'          => $userId,
                'supplier_id'      => $supplierId ?: $product->supplier_id,
                'transaction_type' => 'stock_in',
                'quantity'         => $quantity,
                'remarks'          => $remarks ?: 'Stock received into inventory',
            ]);
        });
    }

    /**
     * Atomically issue/dispatch stock (Stock Out) for a product, preventing negative stock.
     */
    public function recordStockOut(int $productId, int $quantity, ?int $userId, ?string $remarks = null): InventoryTransaction
    {
        if ($quantity <= 0) {
            throw ValidationException::withMessages([
                'quantity' => 'Stock-out quantity must be a positive integer greater than zero.',
            ]);
        }

        return DB::transaction(function () use ($productId, $quantity, $userId, $remarks) {
            /** @var Product $product */
            $product = Product::where('id', $productId)->lockForUpdate()->firstOrFail();

            if ($product->stock_quantity < $quantity) {
                throw ValidationException::withMessages([
                    'quantity' => "Cannot dispatch {$quantity} units. Current available stock is {$product->stock_quantity} units.",
                ]);
            }

            $product->stock_quantity -= $quantity;
            $product->save();

            return InventoryTransaction::create([
                'product_id'       => $product->id,
                'user_id'          => $userId,
                'supplier_id'      => $product->supplier_id,
                'transaction_type' => 'stock_out',
                'quantity'         => $quantity,
                'remarks'          => $remarks ?: 'Stock issued from inventory',
            ]);
        });
    }

    /**
     * Adjust stock quantity directly during product editing, logging the delta as an audit transaction.
     */
    public function adjustStock(Product $product, int $newQuantity, ?int $userId, ?string $remarks = null): ?InventoryTransaction
    {
        if ($newQuantity < 0) {
            throw ValidationException::withMessages([
                'stock_quantity' => 'Stock quantity cannot be negative.',
            ]);
        }

        return DB::transaction(function () use ($product, $newQuantity, $userId, $remarks) {
            /** @var Product $lockedProduct */
            $lockedProduct = Product::where('id', $product->id)->lockForUpdate()->firstOrFail();
            $oldQuantity = (int) $lockedProduct->stock_quantity;
            $diff = $newQuantity - $oldQuantity;

            if ($diff === 0) {
                return null;
            }

            $lockedProduct->stock_quantity = $newQuantity;
            $lockedProduct->save();

            $type = $diff > 0 ? 'stock_in' : 'stock_out';
            $absDiff = abs($diff);

            return InventoryTransaction::create([
                'product_id'       => $lockedProduct->id,
                'user_id'          => $userId,
                'supplier_id'      => $lockedProduct->supplier_id,
                'transaction_type' => $type,
                'quantity'         => $absDiff,
                'remarks'          => $remarks ?: "Manual inventory reconciliation (adjusted from {$oldQuantity} to {$newQuantity})",
            ]);
        });
    }

    /**
     * Atomically verify and confirm physical receipt of a supplier delivery (Staff only).
     * Creates exactly one stock_in transaction, updates product stock, prevents duplicate confirmation,
     * and marks the delivery as received only after stock-in succeeds.
     */
    public function confirmSupplierDeliveryReceipt(
        int $deliveryId,
        int $actualQuantity,
        int $staffUserId,
        ?string $discrepancyNotes = null,
        ?string $expirationDate = null,
        ?string $remarks = null
    ): SupplierDelivery {
        if ($actualQuantity <= 0) {
            throw ValidationException::withMessages([
                'actual_received_quantity' => 'Verified received quantity must be at least 1 unit. Zero-unit and negative receipts are not permitted.',
            ]);
        }

        return DB::transaction(function () use ($deliveryId, $actualQuantity, $staffUserId, $discrepancyNotes, $expirationDate, $remarks) {
            /** @var SupplierDelivery $delivery */
            $delivery = SupplierDelivery::where('id', $deliveryId)->lockForUpdate()->firstOrFail();

            if ($delivery->isReceived()) {
                throw ValidationException::withMessages([
                    'delivery' => 'This supplier delivery has already been physically verified and received.',
                ]);
            }

            if ($actualQuantity > (int) $delivery->expected_quantity) {
                throw ValidationException::withMessages([
                    'actual_received_quantity' => "Actual received quantity ({$actualQuantity}) cannot exceed the planned delivery quantity ({$delivery->expected_quantity}).",
                ]);
            }

            // Lock parent ReplenishmentRequest when linked to prevent cumulative over-receipt across concurrent shipments.
            if ($delivery->replenishment_request_id !== null && Schema::hasTable('replenishment_requests')) {
                /** @var ReplenishmentRequest $repRequest */
                $repRequest = ReplenishmentRequest::where('id', $delivery->replenishment_request_id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $alreadyReceived = (int) SupplierDelivery::where('replenishment_request_id', $repRequest->id)
                    ->whereIn('status', SupplierDelivery::COMPLETED_STATUSES)
                    ->sum('actual_received_quantity');

                if ($alreadyReceived + $actualQuantity > (int) $repRequest->quantity) {
                    $remainingAllowed = max(0, (int) $repRequest->quantity - $alreadyReceived);
                    throw ValidationException::withMessages([
                        'actual_received_quantity' => "Receiving {$actualQuantity} unit(s) would exceed the approved replenishment request quantity ({$remainingAllowed} unit(s) remaining out of {$repRequest->quantity}).",
                    ]);
                }
            }

            $isShortDelivery = $actualQuantity < (int) $delivery->expected_quantity;
            $cleanDiscrepancy = trim((string) ($discrepancyNotes ?? ''));
            if ($isShortDelivery && $cleanDiscrepancy === '') {
                throw ValidationException::withMessages([
                    'discrepancy_notes' => 'Discrepancy notes are required when actual received quantity differs from planned delivery quantity.',
                ]);
            }

            /** @var Product $product */
            $product = Product::where('id', $delivery->product_id)->lockForUpdate()->firstOrFail();

            $product->stock_quantity += $actualQuantity;
            if ($expirationDate) {
                $product->expiration_date = $expirationDate;
            }
            if ($delivery->supplier_id && !$product->supplier_id) {
                $product->supplier_id = $delivery->supplier_id;
            }
            $product->save();

            $refPart = $delivery->supplier_reference ? " [Ref: {$delivery->supplier_reference}]" : '';
            $txRemark = trim((string) ($remarks ?? ''));
            if ($txRemark === '') {
                $label = $isShortDelivery ? 'partially verified' : 'verified';
                $txRemark = "Supplier delivery #{$delivery->id}{$refPart} {$label} (Planned: {$delivery->expected_quantity}, Received: {$actualQuantity})";
            }
            if ($cleanDiscrepancy !== '') {
                $txRemark .= " | Discrepancy: {$cleanDiscrepancy}";
            }

            $transaction = InventoryTransaction::create([
                'product_id'       => $product->id,
                'user_id'          => $staffUserId,
                'supplier_id'      => $delivery->supplier_id ?: $product->supplier_id,
                'transaction_type' => 'stock_in',
                'quantity'         => $actualQuantity,
                'remarks'          => $txRemark,
            ]);

            $updatePayload = [
                'status'                   => $isShortDelivery ? SupplierDelivery::STATUS_PARTIALLY_RECEIVED : SupplierDelivery::STATUS_RECEIVED,
                'actual_received_quantity' => $actualQuantity,
                'discrepancy_notes'        => $cleanDiscrepancy !== '' ? $cleanDiscrepancy : $delivery->discrepancy_notes,
                'received_by'              => $staffUserId,
                'received_at'              => now(),
                'inventory_transaction_id' => $transaction->id,
            ];

            if (Schema::hasColumn('supplier_deliveries', 'discrepancy_status')) {
                $updatePayload['discrepancy_status'] = $isShortDelivery
                    ? SupplierDelivery::DISCREPANCY_OPEN
                    : SupplierDelivery::DISCREPANCY_NONE;
            }

            $delivery->update($updatePayload);

            return $delivery->fresh(['supplier', 'product', 'creator', 'receiver', 'inventoryTransaction']);
        });
    }
}
