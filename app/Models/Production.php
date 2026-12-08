<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Production extends Model
{
    use HasFactory;

    protected $fillable = [
        'sppg_id',
        'menu_id',
        'production_date',
        'planned_portions',
        'actual_portions',
        'created_by',
    ];

    protected $casts = [
        'production_date' => 'date',
    ];

    public function sppg(): BelongsTo
    {
        return $this->belongsTo(Sppg::class);
    }

    public function menu(): BelongsTo
    {
        return $this->belongsTo(Menu::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function distributions(): HasMany
    {
        return $this->hasMany(Distribution::class);
    }

    public function foodWastes(): HasMany
    {
        return $this->hasMany(FoodWaste::class);
    }

    public function getDistributedPortionsAttribute(): int
    {
        if (array_key_exists('distributions_sum_sent_portions', $this->attributes)) {
            return (int) ($this->attributes['distributions_sum_sent_portions'] ?? 0);
        }

        if ($this->relationLoaded('distributions')) {
            return (int) $this->distributions->sum('sent_portions');
        }

        return (int) $this->distributions()->sum('sent_portions');
    }

    public function getRemainingPortionsAttribute(): int
    {
        return max(0, $this->actual_portions - $this->distributed_portions);
    }
}
