<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Room extends Model
{
    use HasFactory;

    public const STATUSES = [
        'tersedia' => 'Tersedia',
        'booking' => 'Booking',
        'terisi' => 'Terisi',
    ];

    public const TYPES = ['Kamar Mandi Luar', 'Kamar Mandi Dalam'];

    protected $fillable = [
        'code', 'name', 'type', 'price', 'size_m2',
        'facilities', 'description', 'photo', 'status',
    ];

    protected function casts(): array
    {
        return ['price' => 'decimal:2'];
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class);
    }

    public function tenancies(): HasMany
    {
        return $this->hasMany(Tenancy::class);
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    public function statusClass(): string
    {
        return 'badge badge-'.$this->status;
    }

    public function facilityList(): array
    {
        return collect(explode(',', (string) $this->facilities))
            ->map(fn ($f) => trim($f))
            ->filter()
            ->values()
            ->all();
    }

    public function photoUrl(): string
    {
        if (! $this->photo) {
            return asset('images/room-placeholder.svg');
        }

        if (str_starts_with($this->photo, 'images/') || str_starts_with($this->photo, 'uploads/')) {
            return asset($this->photo);
        }

        if (is_file(public_path('uploads/'.$this->photo))) {
            return asset('uploads/'.$this->photo);
        }

        if (is_file(public_path('images/'.$this->photo))) {
            return asset('images/'.$this->photo);
        }

        return asset('images/room-placeholder.svg');
    }

    public function scopeFilter(Builder $query, array $filters): Builder
    {
        return $query
            ->when($filters['type'] ?? null, fn ($q, $type) => $q->where('type', $type))
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->when($filters['min'] ?? null, fn ($q, $min) => $q->where('price', '>=', $min))
            ->when($filters['max'] ?? null, fn ($q, $max) => $q->where('price', '<=', $max))
            ->when($filters['q'] ?? null, fn ($q, $term) => $q->where(
                fn ($w) => $w->where('name', 'like', "%{$term}%")
                    ->orWhere('code', 'like', "%{$term}%")
                    ->orWhere('facilities', 'like', "%{$term}%")
            ))
            ->orderBy('code');
    }
}
