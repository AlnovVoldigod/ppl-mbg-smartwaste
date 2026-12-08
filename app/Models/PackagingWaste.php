<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PackagingWaste extends Model
{
    use HasFactory;

    protected $fillable = [
        'distribution_id',
        'recorded_date',
        'single_use_waste_count',
        'single_use_waste_kg',
        'reusable_containers_sent',
        'reusable_containers_returned',
        'return_status',
        'verified_by_sppg',
    ];

    protected $casts = [
        'recorded_date' => 'date',
        'single_use_waste_kg' => 'decimal:2',
        'verified_by_sppg' => 'boolean',
    ];

    public function distribution(): BelongsTo
    {
        return $this->belongsTo(Distribution::class);
    }
}
