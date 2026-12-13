<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SupplierRecommendation extends Model
{
    public const STATUS_PENDING  = 'pending';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';

    protected $fillable = [
        'supplier_name',
        'contact_person',
        'phone_number',
        'email',
        'address',
        'reason',
        'status',
        'recommended_by',
        'reviewed_by',
        'reviewed_at',
        'review_notes',
        'approved_supplier_id',
    ];

    protected $casts = [
        'reviewed_at' => 'datetime',
    ];

    public function recommender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recommended_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function approvedSupplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class, 'approved_supplier_id')->withTrashed();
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

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_APPROVED => 'Approved',
            self::STATUS_REJECTED => 'Rejected',
            default               => 'Pending Admin Review',
        };
    }

    /**
     * Check whether an official supplier (active or archived) with this name already exists.
     */
    public static function findExistingSupplierByName(string $name): ?Supplier
    {
        $normalized = mb_strtolower(trim($name));

        return Supplier::withTrashed()
            ->whereRaw('LOWER(TRIM(supplier_name)) = ?', [$normalized])
            ->first();
    }
}
