<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FoodWaste extends Model
{
    use HasFactory;

    protected $fillable = [
        'source_type',
        'production_id',
        'distribution_id',
        'waste_date',
        'wasted_portions',
        'wasted_weight_kg',
        'cause_category',
        'notes',
        'evidence_photo',
        'recorded_by',
    ];

    protected $casts = [
        'waste_date' => 'date',
        'wasted_weight_kg' => 'decimal:2',
    ];

    public function recordedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function production(): BelongsTo
    {
        return $this->belongsTo(Production::class);
    }

    public function distribution(): BelongsTo
    {
        return $this->belongsTo(Distribution::class);
    }
}
