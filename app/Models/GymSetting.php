<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Schema;

class GymSetting extends Model
{
    public const DEFAULT_EXPIRATION_ALERT_DAYS = 60;
    public const MIN_EXPIRATION_ALERT_DAYS     = 1;
    public const MAX_EXPIRATION_ALERT_DAYS     = 365;

    protected $fillable = [
        'gym_name',
        'contact_email',
        'contact_number',
        'address',
        'expiration_alert_days',
        'updated_by',
    ];

    protected $casts = [
        'expiration_alert_days' => 'integer',
    ];

    /**
     * Centralized, fault-tolerant lookup for the configured expiration alert window (in days).
     */
    public static function expirationAlertDays(): int
    {
        $fallback = (int) config('inventra.expiration_alert_days', self::DEFAULT_EXPIRATION_ALERT_DAYS);
        if ($fallback < self::MIN_EXPIRATION_ALERT_DAYS || $fallback > self::MAX_EXPIRATION_ALERT_DAYS) {
            $fallback = self::DEFAULT_EXPIRATION_ALERT_DAYS;
        }

        if (!Schema::hasTable('gym_settings') || !Schema::hasColumn('gym_settings', 'expiration_alert_days')) {
            return $fallback;
        }

        $configured = static::query()->value('expiration_alert_days');
        if ($configured === null) {
            return $fallback;
        }

        $days = (int) $configured;

        return ($days >= self::MIN_EXPIRATION_ALERT_DAYS && $days <= self::MAX_EXPIRATION_ALERT_DAYS)
            ? $days
            : $fallback;
    }

    /**
     * Relationship: The user who last updated the gym profile settings.
     */
    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
