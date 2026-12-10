<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ReplenishmentRequest extends Model
{
    public const STATUS_PENDING  = 'pending';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';

    public const PRIORITY_LOW    = 'low';
    public const PRIORITY_NORMAL = 'normal';
    public const PRIORITY_HIGH   = 'high';
    public const PRIORITY_URGENT = 'urgent';

    /** @var list<string> */
    public const STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_APPROVED,
        self::STATUS_REJECTED,
    ];

    /** @var list<string> */
    public const PRIORITIES = [
        self::PRIORITY_LOW,
        self::PRIORITY_NORMAL,
        self::PRIORITY_HIGH,
        self::PRIORITY_URGENT,
    ];

    protected $fillable = [
        'product_id',
        'requested_by',
        'quantity',
        'priority',
        'reason',
        'status',
        'reviewed_by',
        'reviewed_at',
        'decision_notes',
    ];

    protected function casts(): array
    {
        return [
            'quantity'    => 'integer',
            'reviewed_at' => 'datetime',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function deliveries(): HasMany
    {
        return $this->hasMany(SupplierDelivery::class, 'replenishment_request_id');
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function isApproved(): bool
    {
        return $this->status === self::STATUS_APPROVED;
    }

    public function isRejected(): bool
    {
        return $this->status === self::STATUS_REJECTED;
    }

    public function receivedDeliveryQuantity(): int
    {
        if ($this->relationLoaded('deliveries')) {
            return (int) $this->deliveries
                ->filter(fn (SupplierDelivery $d) => $d->isReceived())
                ->sum('actual_received_quantity');
        }

        return (int) $this->deliveries()
            ->whereIn('status', SupplierDelivery::COMPLETED_STATUSES)
            ->sum('actual_received_quantity');
    }

    public function openPlannedDeliveryQuantity(): int
    {
        if ($this->relationLoaded('deliveries')) {
            return (int) $this->deliveries
                ->filter(fn (SupplierDelivery $d) => !$d->isReceived())
                ->sum('expected_quantity');
        }

        return (int) $this->deliveries()
            ->whereNotIn('status', SupplierDelivery::COMPLETED_STATUSES)
            ->sum('expected_quantity');
    }

    /**
     * Total committed quantity = accepted units from verified deliveries + expected units from open deliveries.
     * Shortfalls on closed partial deliveries release their unreceived balance so Procurement can schedule follow-ups.
     */
    public function plannedDeliveryQuantity(): int
    {
        return $this->receivedDeliveryQuantity() + $this->openPlannedDeliveryQuantity();
    }

    public function remainingPlannedQuantity(): int
    {
        return max(0, (int) $this->quantity - $this->plannedDeliveryQuantity());
    }

    public function remainingToReceiveQuantity(): int
    {
        return max(0, (int) $this->quantity - $this->receivedDeliveryQuantity());
    }

    public function isFullyScheduled(): bool
    {
        return $this->remainingPlannedQuantity() <= 0;
    }

    public function isCompletedByDeliveries(): bool
    {
        return $this->isApproved() && $this->receivedDeliveryQuantity() >= (int) $this->quantity;
    }

    public function fulfillmentStatusLabel(): string
    {
        if (!$this->isApproved()) {
            return $this->statusLabel();
        }

        $received = $this->receivedDeliveryQuantity();
        if ($received >= (int) $this->quantity) {
            return 'Fulfilled';
        }
        if ($received > 0) {
            return 'Partially Fulfilled';
        }
        if ($this->openPlannedDeliveryQuantity() > 0) {
            return 'In Progress';
        }

        return 'Awaiting Coordination';
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_PENDING  => 'Pending Approval',
            self::STATUS_APPROVED => 'Approved',
            self::STATUS_REJECTED => 'Rejected',
            default               => ucfirst((string) $this->status),
        };
    }

    public function priorityLabel(): string
    {
        return match ($this->priority) {
            self::PRIORITY_LOW    => 'Low',
            self::PRIORITY_NORMAL => 'Normal',
            self::PRIORITY_HIGH   => 'High',
            self::PRIORITY_URGENT => 'Urgent',
            default               => ucfirst((string) $this->priority),
        };
    }
}
