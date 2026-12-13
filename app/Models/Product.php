<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'product_name',
        'brand',
        'category_id',
        'supplier_id',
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
}
