<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'sppg_id',
        'school_id',
        'avatar',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function sppg(): BelongsTo
    {
        return $this->belongsTo(Sppg::class);
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function productions(): HasMany
    {
        return $this->hasMany(Production::class, 'created_by');
    }

    public function confirmedDistributions(): HasMany
    {
        return $this->hasMany(Distribution::class, 'confirmed_by');
    }

    public function foodWastes(): HasMany
    {
        return $this->hasMany(FoodWaste::class, 'recorded_by');
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isSppg(): bool
    {
        return $this->role === 'petugas_sppg';
    }

    public function isSekolah(): bool
    {
        return $this->role === 'petugas_sekolah';
    }

    public function getRoleLabelAttribute(): string
    {
        return match ($this->role) {
            'admin' => 'Admin Sistem',
            'petugas_sppg' => 'Petugas SPPG',
            'petugas_sekolah' => 'Petugas Sekolah',
            default => ucfirst($this->role),
        };
    }
}
