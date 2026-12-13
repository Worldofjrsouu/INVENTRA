<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InventoryReview extends Model
{
    public const STATUS_VERIFIED = 'verified';
    public const STATUS_ADJUSTED = 'adjusted';

    protected $fillable = [
        'review_date',
        'reviewed_by',
        'product_id',
        'system_quantity',
        'physical_quantity',
        'variance',
        'inventory_transaction_id',
        'status',
        'notes',
    ];

    protected $casts = [
        'review_date'       => 'date',
        'system_quantity'   => 'integer',
        'physical_quantity' => 'integer',
        'variance'          => 'integer',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id')->withTrashed();
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function inventoryTransaction(): BelongsTo
    {
        return $this->belongsTo(InventoryTransaction::class, 'inventory_transaction_id');
    }
}
