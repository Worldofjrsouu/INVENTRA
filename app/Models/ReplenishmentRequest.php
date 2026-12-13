<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ReplenishmentRequest extends Model
{
    public const STATUS_PENDING_PROCUREMENT = 'pending_procurement';
    public const STATUS_PENDING_ADMIN       = 'pending_admin';
    public const STATUS_PENDING             = 'pending'; // Legacy compatibility alias
    public const STATUS_APPROVED            = 'approved';
    public const STATUS_REJECTED            = 'rejected';

    public const PRIORITY_LOW    = 'low';
    public const PRIORITY_NORMAL = 'normal';
    public const PRIORITY_HIGH   = 'high';
    public const PRIORITY_URGENT = 'urgent';

    /** @var list<string> */
    public const STATUSES = [
        self::STATUS_PENDING_PROCUREMENT,
        self::STATUS_PENDING_ADMIN,
        self::STATUS_PENDING,
        self::STATUS_APPROVED,
        self::STATUS_REJECTED,
    ];

    /** @var list<string> */
    public const ADMIN_REVIEWABLE_STATUSES = [
        self::STATUS_PENDING_ADMIN,
        self::STATUS_PENDING,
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
        'proposed_supplier_id',
        'proposed_quantity',
        'proposed_delivery_date',
        'procurement_notes',
        'prepared_by',
        'prepared_at',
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
            'quantity'               => 'integer',
            'proposed_quantity'      => 'integer',
            'proposed_delivery_date' => 'date',
            'prepared_at'            => 'datetime',
            'reviewed_at'            => 'datetime',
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

    public function proposedSupplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class, 'proposed_supplier_id')->withTrashed();
    }

    public function preparer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'prepared_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function deliveries(): HasMany
    {
        return $this->hasMany(SupplierDelivery::class, 'replenishment_request_id');
    }

    public function isPendingProcurement(): bool
    {
        return $this->status === self::STATUS_PENDING_PROCUREMENT;
    }

    public function isPendingAdmin(): bool
    {
        return in_array($this->status, self::ADMIN_REVIEWABLE_STATUSES, true);
    }

    public function isPending(): bool
    {
        return $this->isPendingProcurement() || $this->isPendingAdmin();
    }

    public function isApproved(): bool
    {
        return $this->status === self::STATUS_APPROVED;
    }

    public function isRejected(): bool
    {
        return $this->status === self::STATUS_REJECTED;
    }

    /**
     * Authoritative quantity used for delivery scheduling and receipt validation:
     * uses Procurement's proposed (and Admin-approved) quantity when present, falling back to Staff's requested quantity.
     */
    public function approvedQuantity(): int
    {
        return (int) ($this->proposed_quantity ?? $this->quantity);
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
        return max(0, $this->approvedQuantity() - $this->plannedDeliveryQuantity());
    }

    public function remainingToReceiveQuantity(): int
    {
        return max(0, $this->approvedQuantity() - $this->receivedDeliveryQuantity());
    }

    public function isFullyScheduled(): bool
    {
        return $this->remainingPlannedQuantity() <= 0;
    }

    public function isCompletedByDeliveries(): bool
    {
        return $this->isApproved() && $this->receivedDeliveryQuantity() >= $this->approvedQuantity();
    }

    public function fulfillmentStatusLabel(): string
    {
        if (!$this->isApproved()) {
            return $this->statusLabel();
        }

        $target = $this->approvedQuantity();
        $received = $this->receivedDeliveryQuantity();
        if ($received >= $target) {
            return 'Completed';
        }
        if ($received > 0) {
            return 'Partially Received';
        }
        if ($this->openPlannedDeliveryQuantity() > 0) {
            return 'Delivery Scheduled';
        }

        return 'Approved';
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_PENDING_PROCUREMENT => 'Pending Procurement Review',
            self::STATUS_PENDING_ADMIN,
            self::STATUS_PENDING             => 'Pending Admin Approval',
            self::STATUS_APPROVED            => $this->fulfillmentStatusLabel(),
            self::STATUS_REJECTED            => 'Rejected',
            default                          => ucfirst((string) $this->status),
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
