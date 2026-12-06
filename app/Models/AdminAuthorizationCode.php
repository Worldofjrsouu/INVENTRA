<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AdminAuthorizationCode extends Model
{
    protected $fillable = [
        'code_hash',
        'code_prefix',
        'created_by',
        'used_by',
        'expires_at',
        'used_at',
        'revoked_at',
    ];

    protected $hidden = [
        'code_hash',
    ];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'used_at'    => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function usedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'used_by');
    }

    public function isActive(): bool
    {
        return $this->used_at === null
            && $this->revoked_at === null
            && $this->expires_at !== null
            && $this->expires_at->isFuture();
    }

    public function statusLabel(): string
    {
        if ($this->used_at !== null) {
            return 'Used';
        }
        if ($this->revoked_at !== null) {
            return 'Revoked';
        }
        if ($this->expires_at === null || $this->expires_at->isPast()) {
            return 'Expired';
        }

        return 'Active';
    }

    public static function hashCode(string $plainCode): string
    {
        return hash('sha256', strtoupper(trim($plainCode)));
    }
}
