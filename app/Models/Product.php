<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Schema;

class Product extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'product_name',
        'brand',
        'category_id',
        'supplier_id',
        'active_identity_key',
        'purchase_price',
        'stock_quantity',
        'low_stock_threshold',
        'expiration_date',
    ];

    protected $casts = [
        'purchase_price' => 'decimal:2',
        'stock_quantity' => 'integer',
        'low_stock_threshold' => 'integer',
        'expiration_date' => 'date',
    ];

    /**
     * Deterministic normalized uniqueness key for active products.
     * Distinct brands, categories, suppliers, or variant names (size/flavor/formulation) produce distinct keys.
     */
    public static function computeIdentityKey(string $productName, ?string $brand, int $categoryId, ?int $supplierId): string
    {
        return hash('sha256', json_encode([
            mb_strtolower(trim($productName)),
            mb_strtolower(trim((string) ($brand ?? ''))),
            $categoryId,
            $supplierId !== null && $supplierId !== 0 ? $supplierId : null,
        ]));
    }

    protected static function booted(): void
    {
        static::saving(function (Product $product): void {
            if (!Schema::hasColumn($product->getTable(), 'active_identity_key')) {
                return;
            }

            if ($product->deleted_at !== null) {
                $product->active_identity_key = null;
                return;
            }

            $product->active_identity_key = self::computeIdentityKey(
                (string) $product->product_name,
                $product->brand,
                (int) $product->category_id,
                $product->supplier_id !== null && $product->supplier_id !== '' ? (int) $product->supplier_id : null
            );
        });

        static::deleting(function (Product $product): void {
            if (!$product->isForceDeleting() && Schema::hasColumn($product->getTable(), 'active_identity_key')) {
                $product->newQueryWithoutScopes()
                    ->whereKey($product->getKey())
                    ->update(['active_identity_key' => null]);
                $product->active_identity_key = null;
            }
        });

        static::restoring(function (Product $product): void {
            if (Schema::hasColumn($product->getTable(), 'active_identity_key')) {
                $product->active_identity_key = self::computeIdentityKey(
                    (string) $product->product_name,
                    $product->brand,
                    (int) $product->category_id,
                    $product->supplier_id !== null && $product->supplier_id !== '' ? (int) $product->supplier_id : null
                );
            }
        });
    }

    /**
     * Relationship: The normalized supplement category for this product.
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    /**
     * Relationship: The registered supplier supplying this product (includes archived suppliers to match DB foreign key).
     */
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class, 'supplier_id')->withTrashed();
    }


    /**
     * Relationship: Stock movement transactions for this product.
     */
    public function inventoryTransactions(): HasMany
    {
        return $this->hasMany(InventoryTransaction::class);
    }

    /**
     * Relationship: Supplier delivery monitoring records referencing this product.
     */
    public function supplierDeliveries(): HasMany
    {
        return $this->hasMany(SupplierDelivery::class, 'product_id');
    }

    /**
     * Relationship: Internal replenishment requests referencing this product.
     */
    public function replenishmentRequests(): HasMany
    {
        return $this->hasMany(ReplenishmentRequest::class, 'product_id');
    }

    /**
     * Relationship: Lot/batch-level stock records with independent expiration dates.
     */
    public function batches(): HasMany
    {
        return $this->hasMany(ProductBatch::class, 'product_id');
    }
}
