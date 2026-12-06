<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GymSetting extends Model
{
    protected $fillable = [
        'gym_name',
        'contact_email',
        'contact_number',
        'address',
        'updated_by',
    ];

    /**
     * Relationship: The user who last updated the gym profile settings.
     */
    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
