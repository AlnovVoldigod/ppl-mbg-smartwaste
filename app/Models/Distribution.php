<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Distribution extends Model
{
    use HasFactory;

    protected $fillable = [
        'production_id',
        'school_id',
        'sent_portions',
        'received_portions',
        'status',
        'discrepancy_notes',
        'confirmed_by',
        'confirmed_at',
        'distance_km',
        'eta_minutes',
    ];

    protected $casts = [
        'confirmed_at' => 'datetime',
        'distance_km' => 'float',
        'eta_minutes' => 'integer',
    ];

    public function production(): BelongsTo
    {
        return $this->belongsTo(Production::class);
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function confirmedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by');
    }

    public function foodWaste(): HasOne
    {
        return $this->hasOne(FoodWaste::class);
    }

    public function packagingWaste(): HasOne
    {
        return $this->hasOne(PackagingWaste::class);
    }

    public function locations(): HasMany
    {
        return $this->hasMany(DistributionLocation::class);
    }

    public function latestLocation(): HasOne
    {
        return $this->hasOne(DistributionLocation::class)->latestOfMany('recorded_at');
    }

    public function getDiscrepancyAttribute(): int
    {
        if ($this->received_portions === null) {
            return 0;
        }
        return $this->received_portions - $this->sent_portions;
    }
}
