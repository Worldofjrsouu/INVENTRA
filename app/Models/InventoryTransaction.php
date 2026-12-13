<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InventoryTransaction extends Model
{
    use HasFactory;

    public const TYPE_STOCK_IN   = 'stock_in';
    public const TYPE_STOCK_OUT  = 'stock_out';
    public const TYPE_ADJUSTMENT = 'adjustment';

    protected $fillable = [
        'product_id',
        'user_id',
        'supplier_id',
        'transaction_type',
        'quantity',
        'quantity_before',
        'quantity_after',
        'remarks',
    ];

    protected $casts = [
        'quantity'        => 'integer',
        'quantity_before' => 'integer',
        'quantity_after'  => 'integer',
    ];

    /**
     * Signed quantity delta (+ for increase, - for decrease).
     */
    public function signedDelta(): int
    {
        if ($this->quantity_before !== null && $this->quantity_after !== null) {
            return (int) $this->quantity_after - (int) $this->quantity_before;
        }

        return $this->transaction_type === self::TYPE_STOCK_OUT
            ? -(int) $this->quantity
            : (int) $this->quantity;
    }

    /**
     * Relationship: The product moved or adjusted (includes archived products for audit history).
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    /**
     * Relationship: The user who performed or authorized this transaction.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Relationship: The supplier from which stock was received (includes archived suppliers for audit history).
     */
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class)->withTrashed();
    }
}
