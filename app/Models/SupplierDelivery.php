<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SupplierDelivery extends Model
{
    public const STATUS_PENDING            = 'pending';
    public const STATUS_IN_TRANSIT         = 'in_transit';
    public const STATUS_DELAYED            = 'delayed';
    public const STATUS_PARTIALLY_RECEIVED = 'partially_received';
    public const STATUS_RECEIVED           = 'received';

    public const DISCREPANCY_NONE     = 'none';
    public const DISCREPANCY_OPEN     = 'open';
    public const DISCREPANCY_RESOLVED = 'resolved';

    /** @var list<string> */
    public const COMPLETED_STATUSES = [
        self::STATUS_RECEIVED,
        self::STATUS_PARTIALLY_RECEIVED,
    ];

    /**
     * Statuses that Procurement Officers are permitted to set.
     * 'received' is strictly reserved for Staff physical stock-in confirmation.
     *
     * @var list<string>
     */
    public const PROCUREMENT_MUTABLE_STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_IN_TRANSIT,
        self::STATUS_DELAYED,
    ];

    protected $fillable = [
        'supplier_id',
        'product_id',
        'replenishment_request_id',
        'expected_quantity',
        'expected_delivery_date',
        'supplier_reference',
        'status',
        'notes',
        'actual_received_quantity',
        'discrepancy_notes',
        'discrepancy_status',
        'discrepancy_resolved_by',
        'discrepancy_resolved_at',
        'discrepancy_resolution_notes',
        'created_by',
        'received_by',
        'received_at',
        'inventory_transaction_id',
    ];

    protected function casts(): array
    {
        return [
            'expected_delivery_date'   => 'date',
            'received_at'              => 'datetime',
            'discrepancy_resolved_at'  => 'datetime',
            'expected_quantity'        => 'integer',
            'actual_received_quantity' => 'integer',
        ];
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class)->withTrashed();
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    public function replenishmentRequest(): BelongsTo
    {
        return $this->belongsTo(ReplenishmentRequest::class, 'replenishment_request_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function inventoryTransaction(): BelongsTo
    {
        return $this->belongsTo(InventoryTransaction::class, 'inventory_transaction_id');
    }

    /**
     * Overdue = expected date is before today (app timezone) AND delivery is still open
     * (pending / in_transit / delayed). Received and partially received deliveries are never overdue.
     */
    public function scopeOverdue($query)
    {
        return $query->whereIn('status', self::PROCUREMENT_MUTABLE_STATUSES)
            ->whereDate('expected_delivery_date', '<', \Illuminate\Support\Carbon::today()->toDateString());
    }

    public function isOverdue(): bool
    {
        return in_array($this->status, self::PROCUREMENT_MUTABLE_STATUSES, true)
            && $this->expected_delivery_date !== null
            && $this->expected_delivery_date->copy()->startOfDay()->lt(\Illuminate\Support\Carbon::today());
    }

    public function daysOverdue(): int
    {
        if (!$this->isOverdue()) {
            return 0;
        }

        return (int) abs($this->expected_delivery_date->copy()->startOfDay()->diffInDays(\Illuminate\Support\Carbon::today()));
    }

    public function discrepancyResolver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'discrepancy_resolved_by');
    }

    public function isReceived(): bool
    {
        return in_array($this->status, self::COMPLETED_STATUSES, true)
            || $this->received_at !== null
            || $this->inventory_transaction_id !== null;
    }

    public function isPartiallyReceived(): bool
    {
        return $this->status === self::STATUS_PARTIALLY_RECEIVED;
    }

    public function hasDiscrepancy(): bool
    {
        $diff = $this->discrepancyQuantity();

        return ($diff !== null && $diff !== 0)
            || in_array($this->discrepancy_status, [self::DISCREPANCY_OPEN, self::DISCREPANCY_RESOLVED], true);
    }

    public function hasOpenDiscrepancy(): bool
    {
        return ($this->discrepancy_status ?? self::DISCREPANCY_NONE) === self::DISCREPANCY_OPEN;
    }

    public function discrepancyStatusLabel(): string
    {
        return match ($this->discrepancy_status ?? self::DISCREPANCY_NONE) {
            self::DISCREPANCY_OPEN     => 'Escalated (Open)',
            self::DISCREPANCY_RESOLVED => 'Resolved',
            default                    => 'None',
        };
    }

    public function discrepancyQuantity(): ?int
    {
        if ($this->actual_received_quantity === null) {
            return null;
        }

        return $this->actual_received_quantity - $this->expected_quantity;
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_PENDING            => 'Pending',
            self::STATUS_IN_TRANSIT         => 'In Transit',
            self::STATUS_DELAYED            => 'Delayed',
            self::STATUS_PARTIALLY_RECEIVED => 'Partially Received',
            self::STATUS_RECEIVED           => 'Received',
            default                         => ucfirst((string) $this->status),
        };
    }
}
