<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class ProductBatch extends Model
{
    public const CODE_OPENING    = 'OPENING-BALANCE';
    public const CODE_INITIAL    = 'INITIAL-STOCK';
    public const CODE_ADJUSTMENT = 'ADJUSTMENT';

    protected $fillable = [
        'product_id',
        'supplier_id',
        'supplier_delivery_id',
        'inventory_transaction_id',
        'batch_code',
        'quantity_received',
        'quantity_remaining',
        'expiration_date',
        'received_at',
    ];

    protected $casts = [
        'quantity_received'  => 'integer',
        'quantity_remaining' => 'integer',
        'expiration_date'    => 'date',
        'received_at'        => 'datetime',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id')->withTrashed();
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class, 'supplier_id')->withTrashed();
    }

    public function supplierDelivery(): BelongsTo
    {
        return $this->belongsTo(SupplierDelivery::class, 'supplier_delivery_id');
    }

    public function inventoryTransaction(): BelongsTo
    {
        return $this->belongsTo(InventoryTransaction::class, 'inventory_transaction_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('quantity_remaining', '>', 0);
    }

    public function scopeExpired(Builder $query): Builder
    {
        return $query->where('quantity_remaining', '>', 0)
            ->whereNotNull('expiration_date')
            ->whereDate('expiration_date', '<', Carbon::today()->toDateString());
    }

    public function scopeExpiringSoon(Builder $query, ?int $alertDays = null): Builder
    {
        $days   = $alertDays ?? GymSetting::expirationAlertDays();
        $today  = Carbon::today()->toDateString();
        $cutoff = Carbon::today()->addDays($days)->toDateString();

        return $query->where('quantity_remaining', '>', 0)
            ->whereNotNull('expiration_date')
            ->whereDate('expiration_date', '>=', $today)
            ->whereDate('expiration_date', '<=', $cutoff);
    }
}
