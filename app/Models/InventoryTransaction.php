<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InventoryTransaction extends Model
{
    use HasFactory;

    protected $fillable = [
        'product_id',
        'user_id',
        'supplier_id',
        'transaction_type',
        'quantity',
        'remarks',
    ];

    protected $casts = [
        'quantity' => 'integer',
    ];

    /**
     * Relationship: The product moved or adjusted.
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Relationship: The user who performed or authorized this transaction.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Relationship: The supplier from which stock was received (for stock_in).
     */
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }


}
