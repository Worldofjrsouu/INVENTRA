<?php

namespace App\Services;

use App\Models\GymSetting;
use App\Models\InventoryReview;
use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\ReplenishmentRequest;
use App\Models\Supplier;
use App\Models\SupplierDelivery;
use App\Models\InventoryTransaction;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class InventoryService
{
    /**
     * Centralized expiration alert window in days (Admin-configurable, defaults to 60).
     */
    public function getExpirationAlertDays(): int
    {
        return GymSetting::expirationAlertDays();
    }

    /**
     * Get centralized, consistent inventory metrics across the application.
     * When $categoryName is provided (and not 'all'), metrics are scoped to that category.
     */
    public function getMetrics(?string $categoryName = null): array
    {
        $today = Carbon::today()->toDateString();
        $alertDays = $this->getExpirationAlertDays();
        $alertCutoff = Carbon::today()->addDays($alertDays)->toDateString();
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

        // In Stock: quantity strictly above the low stock threshold
        $inStockCount = $productQuery()->whereColumn('stock_quantity', '>', 'low_stock_threshold')->count();

        // Low Stock: quantity > 0 and <= threshold
        $lowStockCount = $productQuery()->where('stock_quantity', '>', 0)
            ->whereColumn('stock_quantity', '<=', 'low_stock_threshold')
            ->count();

        // Out of Stock: quantity <= 0
        $outOfStockCount = $productQuery()->where('stock_quantity', '<=', 0)->count();

        // Batch-aware expiration metrics (falls back cleanly to product-level when product_batches table is absent)
        $hasBatchesTable = Schema::hasTable('product_batches');

        if ($hasBatchesTable) {
            $expiredCount = $productQuery()->where(function ($q) use ($today) {
                $q->whereHas('batches', function ($b) use ($today) {
                    $b->where('quantity_remaining', '>', 0)
                      ->whereNotNull('expiration_date')
                      ->whereDate('expiration_date', '<', $today);
                })->orWhere(function ($legacy) use ($today) {
                    $legacy->whereDoesntHave('batches')
                        ->where('stock_quantity', '>', 0)
                        ->whereNotNull('expiration_date')
                        ->whereDate('expiration_date', '<', $today);
                });
            })->count();

            $expiringSoonCount = $productQuery()->where(function ($q) use ($today, $alertCutoff) {
                $q->whereHas('batches', function ($b) use ($today, $alertCutoff) {
                    $b->where('quantity_remaining', '>', 0)
                      ->whereNotNull('expiration_date')
                      ->whereDate('expiration_date', '>=', $today)
                      ->whereDate('expiration_date', '<=', $alertCutoff);
                })->orWhere(function ($legacy) use ($today, $alertCutoff) {
                    $legacy->whereDoesntHave('batches')
                        ->where('stock_quantity', '>', 0)
                        ->whereNotNull('expiration_date')
                        ->whereDate('expiration_date', '>=', $today)
                        ->whereDate('expiration_date', '<=', $alertCutoff);
                });
            })->count();

            $batchBaseQuery = fn () => ProductBatch::query()
                ->where('quantity_remaining', '>', 0)
                ->whereNotNull('expiration_date')
                ->whereHas('product', function ($p) use ($filterCategory) {
                    $p->whereNull('deleted_at')
                      ->when($filterCategory, fn ($q) => $q->whereHas('category', fn ($catQ) => $catQ->where('name', $filterCategory)));
                });

            $expiredBatchUnits = (int) $batchBaseQuery()->whereDate('expiration_date', '<', $today)->sum('quantity_remaining');
            $legacyExpiredUnits = (int) $productQuery()
                ->whereDoesntHave('batches')
                ->where('stock_quantity', '>', 0)
                ->whereNotNull('expiration_date')
                ->whereDate('expiration_date', '<', $today)
                ->sum('stock_quantity');
            $expiredUnits = $expiredBatchUnits + $legacyExpiredUnits;

            $expiringBatchUnits = (int) $batchBaseQuery()
                ->whereDate('expiration_date', '>=', $today)
                ->whereDate('expiration_date', '<=', $alertCutoff)
                ->sum('quantity_remaining');
            $legacyExpiringUnits = (int) $productQuery()
                ->whereDoesntHave('batches')
                ->where('stock_quantity', '>', 0)
                ->whereNotNull('expiration_date')
                ->whereDate('expiration_date', '>=', $today)
                ->whereDate('expiration_date', '<=', $alertCutoff)
                ->sum('stock_quantity');
            $expiringSoonUnits = $expiringBatchUnits + $legacyExpiringUnits;
        } else {
            // Expired: ONLY count supplements that currently have physical stock on hand (> 0)
            $expiredCount = $productQuery()->where('stock_quantity', '>', 0)
                ->whereNotNull('expiration_date')
                ->whereDate('expiration_date', '<', $today)
                ->count();

            $expiredUnits = (int) $productQuery()->where('stock_quantity', '>', 0)
                ->whereNotNull('expiration_date')
                ->whereDate('expiration_date', '<', $today)
                ->sum('stock_quantity');

            // Expiring Soon: on-hand stock > 0, expiration_date between today and today + configured alert days (inclusive)
            $expiringSoonCount = $productQuery()->where('stock_quantity', '>', 0)
                ->whereNotNull('expiration_date')
                ->whereDate('expiration_date', '>=', $today)
                ->whereDate('expiration_date', '<=', $alertCutoff)
                ->count();

            $expiringSoonUnits = (int) $productQuery()->where('stock_quantity', '>', 0)
                ->whereNotNull('expiration_date')
                ->whereDate('expiration_date', '>=', $today)
                ->whereDate('expiration_date', '<=', $alertCutoff)
                ->sum('stock_quantity');
        }

        return [
            'totalProducts'       => $totalProducts,
            'totalStockUnits'     => $totalStockUnits,
            'totalSuppliers'      => $totalSuppliers,
            'totalCostValue'      => $totalCostValue,
            'inStockCount'        => $inStockCount,
            'lowStockCount'       => $lowStockCount,
            'outOfStockCount'     => $outOfStockCount,
            'expiredCount'        => $expiredCount,
            'expiredUnits'        => $expiredUnits,
            'expiringSoonCount'   => $expiringSoonCount,
            'expiringSoonUnits'   => $expiringSoonUnits,
            'expirationAlertDays' => $alertDays,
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
    public function recordStockIn(int $productId, int $quantity, ?int $userId, ?int $supplierId = null, ?string $remarks = null, ?string $expirationDate = null, ?string $batchCode = null): InventoryTransaction
    {
        if ($quantity <= 0) {
            throw ValidationException::withMessages([
                'quantity' => 'Stock-in quantity must be a positive integer greater than zero.',
            ]);
        }

        return DB::transaction(function () use ($productId, $quantity, $userId, $supplierId, $remarks, $expirationDate, $batchCode) {
            /** @var Product $product */
            $product = Product::where('id', $productId)->lockForUpdate()->firstOrFail();
            $before = (int) $product->stock_quantity;
            $hasBatches = Schema::hasTable('product_batches');

            if ($hasBatches) {
                $this->ensureOpeningBatchForLegacyStock($product);
            }

            if ($supplierId && !$product->supplier_id) {
                $product->supplier_id = $supplierId;
            }

            $after = $before + $quantity;

            $payload = [
                'product_id'       => $product->id,
                'user_id'          => $userId,
                'supplier_id'      => $supplierId ?: $product->supplier_id,
                'transaction_type' => InventoryTransaction::TYPE_STOCK_IN,
                'quantity'         => $quantity,
                'remarks'          => $remarks ?: 'Stock received into inventory',
            ];

            if (Schema::hasColumn('inventory_transactions', 'quantity_before')) {
                $payload['quantity_before'] = $before;
                $payload['quantity_after']  = $after;
            }

            $transaction = InventoryTransaction::create($payload);

            if ($hasBatches) {
                ProductBatch::create([
                    'product_id'               => $product->id,
                    'supplier_id'              => $supplierId ?: $product->supplier_id,
                    'inventory_transaction_id' => $transaction->id,
                    'batch_code'               => $batchCode,
                    'quantity_received'        => $quantity,
                    'quantity_remaining'       => $quantity,
                    'expiration_date'          => $expirationDate ?: null,
                    'received_at'              => now(),
                ]);

                $this->syncProductFromBatches($product);
            } else {
                $product->stock_quantity = $after;
                if ($expirationDate) {
                    $product->expiration_date = $expirationDate;
                }
                $product->save();
            }

            return $transaction;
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
            $before = (int) $product->stock_quantity;

            if ($before < $quantity) {
                throw ValidationException::withMessages([
                    'quantity' => "Cannot dispatch {$quantity} units. Current available stock is {$before} units.",
                ]);
            }

            $hasBatches = Schema::hasTable('product_batches');
            if ($hasBatches) {
                $prioritizeExpired = str_contains(strtolower((string) $remarks), 'expired stock');
                $this->consumeBatchesFefo($product, $quantity, $prioritizeExpired);
                $this->syncProductFromBatches($product);
            } else {
                $product->stock_quantity -= $quantity;
                $product->save();
            }

            $payload = [
                'product_id'       => $product->id,
                'user_id'          => $userId,
                'supplier_id'      => $product->supplier_id,
                'transaction_type' => InventoryTransaction::TYPE_STOCK_OUT,
                'quantity'         => $quantity,
                'remarks'          => $remarks ?: 'Stock issued from inventory',
            ];

            if (Schema::hasColumn('inventory_transactions', 'quantity_before')) {
                $payload['quantity_before'] = $before;
                $payload['quantity_after']  = (int) $product->stock_quantity;
            }

            return InventoryTransaction::create($payload);
        });
    }

    /**
     * Atomically adjust stock quantity to a physical count, recording a distinct 'adjustment'
     * transaction with authoritative locked before/after quantities and audit remarks.
     */
    public function adjustStock(Product $product, int $newQuantity, ?int $userId, ?string $remarks = null, ?string $reason = null, ?string $expirationDate = null): ?InventoryTransaction
    {
        if ($newQuantity < 0) {
            throw ValidationException::withMessages([
                'stock_quantity' => 'Stock quantity cannot be negative.',
            ]);
        }

        return DB::transaction(function () use ($product, $newQuantity, $userId, $remarks, $reason, $expirationDate) {
            /** @var Product $lockedProduct */
            $lockedProduct = Product::where('id', $product->id)->lockForUpdate()->firstOrFail();
            $oldQuantity = (int) $lockedProduct->stock_quantity;
            $diff = $newQuantity - $oldQuantity;

            if ($diff === 0) {
                return null;
            }

            $absDiff = abs($diff);
            $cleanReason  = trim((string) ($reason ?? ''));
            $cleanRemarks = trim((string) ($remarks ?? ''));

            if ($cleanReason !== '') {
                $auditRemarks = Str::limit(
                    "[Adjustment: {$cleanReason}] {$cleanRemarks} (from {$oldQuantity} to {$newQuantity})",
                    255,
                    ''
                );
            } elseif ($cleanRemarks !== '') {
                $auditRemarks = str_contains($cleanRemarks, "(from {$oldQuantity} to {$newQuantity})")
                    ? Str::limit($cleanRemarks, 255, '')
                    : Str::limit("{$cleanRemarks} (from {$oldQuantity} to {$newQuantity})", 255, '');
            } else {
                $auditRemarks = "Manual inventory reconciliation (adjusted from {$oldQuantity} to {$newQuantity})";
            }

            $payload = [
                'product_id'       => $lockedProduct->id,
                'user_id'          => $userId,
                'supplier_id'      => $lockedProduct->supplier_id,
                'transaction_type' => InventoryTransaction::TYPE_ADJUSTMENT,
                'quantity'         => $absDiff,
                'remarks'          => $auditRemarks,
            ];

            if (Schema::hasColumn('inventory_transactions', 'quantity_before')) {
                $payload['quantity_before'] = $oldQuantity;
                $payload['quantity_after']  = $newQuantity;
            }

            $transaction = InventoryTransaction::create($payload);

            $hasBatches = Schema::hasTable('product_batches');
            if ($hasBatches) {
                if ($diff < 0) {
                    $prioritizeExpired = str_contains(strtolower($cleanReason . ' ' . $cleanRemarks), 'expired');
                    $this->consumeBatchesFefo($lockedProduct, $absDiff, $prioritizeExpired);
                } else {
                    $this->ensureOpeningBatchForLegacyStock($lockedProduct);
                    ProductBatch::create([
                        'product_id'               => $lockedProduct->id,
                        'supplier_id'              => $lockedProduct->supplier_id,
                        'inventory_transaction_id' => $transaction->id,
                        'batch_code'               => ProductBatch::CODE_ADJUSTMENT,
                        'quantity_received'        => $absDiff,
                        'quantity_remaining'       => $absDiff,
                        'expiration_date'          => $expirationDate ?: null,
                        'received_at'              => now(),
                    ]);
                }

                $this->syncProductFromBatches($lockedProduct);
            } else {
                $lockedProduct->stock_quantity = $newQuantity;
                $lockedProduct->save();
            }

            return $transaction;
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
        if ($actualQuantity < 0) {
            throw ValidationException::withMessages([
                'actual_received_quantity' => 'Verified received quantity cannot be negative.',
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
            $product = Product::withTrashed()->where('id', $delivery->product_id)->lockForUpdate()->firstOrFail();

            if ($product->trashed()) {
                throw ValidationException::withMessages([
                    'delivery' => "Cannot confirm delivery receipt because product \"{$product->product_name}\" is currently archived. Ask an Administrator to restore the product before receiving stock.",
                ]);
            }

            $transaction = null;

            if ($actualQuantity > 0) {
                $before = (int) $product->stock_quantity;
                $hasBatches = Schema::hasTable('product_batches');

                if ($hasBatches) {
                    $this->ensureOpeningBatchForLegacyStock($product);
                }

                if ($delivery->supplier_id && !$product->supplier_id) {
                    $product->supplier_id = $delivery->supplier_id;
                }

                $after = $before + $actualQuantity;

                $refPart = $delivery->supplier_reference ? " [Ref: {$delivery->supplier_reference}]" : '';
                $txRemark = trim((string) ($remarks ?? ''));
                if ($txRemark === '') {
                    $label = $isShortDelivery ? 'partially verified' : 'verified';
                    $txRemark = "Supplier delivery #{$delivery->id}{$refPart} {$label} (Planned: {$delivery->expected_quantity}, Received: {$actualQuantity})";
                }
                if ($cleanDiscrepancy !== '') {
                    $txRemark .= " | Discrepancy: {$cleanDiscrepancy}";
                }

                $txPayload = [
                    'product_id'       => $product->id,
                    'user_id'          => $staffUserId,
                    'supplier_id'      => $delivery->supplier_id ?: $product->supplier_id,
                    'transaction_type' => InventoryTransaction::TYPE_STOCK_IN,
                    'quantity'         => $actualQuantity,
                    'remarks'          => $txRemark,
                ];

                if (Schema::hasColumn('inventory_transactions', 'quantity_before')) {
                    $txPayload['quantity_before'] = $before;
                    $txPayload['quantity_after']  = $after;
                }

                $transaction = InventoryTransaction::create($txPayload);

                if ($hasBatches) {
                    ProductBatch::create([
                        'product_id'               => $product->id,
                        'supplier_id'              => $delivery->supplier_id ?: $product->supplier_id,
                        'supplier_delivery_id'     => $delivery->id,
                        'inventory_transaction_id' => $transaction->id,
                        'batch_code'               => $delivery->supplier_reference ?: "DEL-{$delivery->id}",
                        'quantity_received'        => $actualQuantity,
                        'quantity_remaining'       => $actualQuantity,
                        'expiration_date'          => $expirationDate ?: null,
                        'received_at'              => now(),
                    ]);

                    $this->syncProductFromBatches($product);
                } else {
                    $product->stock_quantity = $after;
                    if ($expirationDate) {
                        $product->expiration_date = $expirationDate;
                    }
                    $product->save();
                }
            }

            $updatePayload = [
                'status'                   => $isShortDelivery ? SupplierDelivery::STATUS_PARTIALLY_RECEIVED : SupplierDelivery::STATUS_RECEIVED,
                'actual_received_quantity' => $actualQuantity,
                'discrepancy_notes'        => $cleanDiscrepancy !== '' ? $cleanDiscrepancy : $delivery->discrepancy_notes,
                'received_by'              => $staffUserId,
                'received_at'              => now(),
                'inventory_transaction_id' => $transaction?->id,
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

    /**
     * Atomically record a Weekly Physical Inventory Review.
     * - Locks the product row to capture the authoritative system quantity.
     * - Zero variance => status 'verified', no stock transaction created.
     * - Nonzero variance => invokes adjustStock() inside the same transaction,
     *   links the resulting adjustment transaction, and sets status 'adjusted'.
     */
    public function recordPhysicalReview(
        int $productId,
        int $physicalQuantity,
        int $reviewerUserId,
        ?string $reviewDate = null,
        ?string $notes = null
    ): InventoryReview {
        if ($physicalQuantity < 0) {
            throw ValidationException::withMessages([
                'physical_quantity' => 'Physically counted quantity cannot be negative.',
            ]);
        }

        return DB::transaction(function () use ($productId, $physicalQuantity, $reviewerUserId, $reviewDate, $notes) {
            /** @var Product $lockedProduct */
            $lockedProduct = Product::where('id', $productId)->lockForUpdate()->firstOrFail();
            $systemQuantity = (int) $lockedProduct->stock_quantity;
            $variance = $physicalQuantity - $systemQuantity;
            $cleanNotes = trim((string) ($notes ?? ''));
            $effectiveDate = $reviewDate ?: Carbon::today()->toDateString();

            $transaction = null;
            $status = InventoryReview::STATUS_VERIFIED;

            if ($variance !== 0) {
                $remarkText = $cleanNotes !== ''
                    ? "Weekly physical inventory review: {$cleanNotes}"
                    : 'Weekly physical inventory review reconciliation';

                $transaction = $this->adjustStock(
                    product: $lockedProduct,
                    newQuantity: $physicalQuantity,
                    userId: $reviewerUserId,
                    remarks: $remarkText,
                    reason: 'Physical Count Discrepancy'
                );

                $status = InventoryReview::STATUS_ADJUSTED;
            }

            return InventoryReview::create([
                'review_date'              => $effectiveDate,
                'reviewed_by'              => $reviewerUserId,
                'product_id'               => $lockedProduct->id,
                'system_quantity'          => $systemQuantity,
                'physical_quantity'        => $physicalQuantity,
                'variance'                 => $variance,
                'inventory_transaction_id' => $transaction?->id,
                'status'                   => $status,
                'notes'                    => $cleanNotes !== '' ? $cleanNotes : null,
            ]);
        });
    }

    /**
     * Ensure any pre-existing stock_quantity on a product without batch rows is represented
     * by a single OPENING-BALANCE batch before applying batch-tracked movements.
     */
    private function ensureOpeningBatchForLegacyStock(Product $lockedProduct): void
    {
        $existingRemaining = (int) ProductBatch::where('product_id', $lockedProduct->id)
            ->lockForUpdate()
            ->sum('quantity_remaining');

        $productStock = (int) $lockedProduct->stock_quantity;

        if ($productStock > 0 && $existingRemaining === 0) {
            ProductBatch::create([
                'product_id'         => $lockedProduct->id,
                'supplier_id'        => $lockedProduct->supplier_id,
                'batch_code'         => ProductBatch::CODE_OPENING,
                'quantity_received'  => $productStock,
                'quantity_remaining' => $productStock,
                'expiration_date'    => $lockedProduct->expiration_date,
                'received_at'        => $lockedProduct->created_at ?? now(),
            ]);
        }
    }

    /**
     * Consume stock from active batches using deterministic FEFO (First-Expired, First-Out):
     * 1. When $prioritizeExpired is true, expired batches (< today) are consumed first.
     * 2. Dated batches ordered by earliest expiration_date ASC.
     * 3. Undated batches (expiration_date IS NULL) consumed after dated batches.
     * 4. Deterministic tie-breakers: received_at ASC, id ASC.
     */
    private function consumeBatchesFefo(Product $lockedProduct, int $quantity, bool $prioritizeExpired = false): void
    {
        $this->ensureOpeningBatchForLegacyStock($lockedProduct);

        $today = Carbon::today()->toDateString();

        $query = ProductBatch::where('product_id', $lockedProduct->id)
            ->where('quantity_remaining', '>', 0)
            ->lockForUpdate();

        if ($prioritizeExpired) {
            $query->orderByRaw('CASE WHEN expiration_date IS NOT NULL AND DATE(expiration_date) < ? THEN 0 WHEN expiration_date IS NOT NULL THEN 1 ELSE 2 END', [$today]);
        } else {
            $query->orderByRaw('CASE WHEN expiration_date IS NULL THEN 1 ELSE 0 END');
        }

        $batches = $query
            ->orderBy('expiration_date', 'asc')
            ->orderBy('received_at', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        $remainingToConsume = $quantity;

        foreach ($batches as $batch) {
            if ($remainingToConsume <= 0) {
                break;
            }

            $available = (int) $batch->quantity_remaining;
            if ($available <= 0) {
                continue;
            }

            $deduct = min($available, $remainingToConsume);
            $batch->quantity_remaining = $available - $deduct;
            $batch->save();

            $remainingToConsume -= $deduct;
        }

        if ($remainingToConsume > 0) {
            throw ValidationException::withMessages([
                'quantity' => "Insufficient active batch stock to deduct {$quantity} unit(s).",
            ]);
        }
    }

    /**
     * Keep products.stock_quantity synchronized with SUM(product_batches.quantity_remaining)
     * and products.expiration_date synchronized with earliest active non-null batch expiry.
     */
    private function syncProductFromBatches(Product $lockedProduct): void
    {
        $totalRemaining = (int) ProductBatch::where('product_id', $lockedProduct->id)
            ->where('quantity_remaining', '>', 0)
            ->sum('quantity_remaining');

        $nearestExpiry = ProductBatch::where('product_id', $lockedProduct->id)
            ->where('quantity_remaining', '>', 0)
            ->whereNotNull('expiration_date')
            ->orderBy('expiration_date', 'asc')
            ->value('expiration_date');

        $lockedProduct->stock_quantity  = $totalRemaining;
        $lockedProduct->expiration_date = $nearestExpiry;
        $lockedProduct->save();
    }
}
