<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Schema;

class Tenancy extends Model
{
    use HasFactory;

    protected $table = 'tenancies';

    public const STATUS_AKTIF = 'aktif';
    public const STATUS_SELESAI = 'selesai';
    public const STATUS_DIBATALKAN = 'dibatalkan';

    protected $fillable = [
        'user_id', 'room_id', 'reservation_id', 'start_date',
        'end_date', 'monthly_price', 'status',
        'cancel_requested_at', 'cancel_reason', 'cancel_note', 'cancelled_at', 'cancelled_by',
        'last_reminder_key', 'last_reminded_at',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'monthly_price' => 'decimal:2',
            'cancel_requested_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'last_reminded_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_AKTIF;
    }

    public function hasCancelRequest(): bool
    {
        return $this->cancel_requested_at !== null;
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_AKTIF => 'Aktif',
            self::STATUS_SELESAI => 'Selesai',
            self::STATUS_DIBATALKAN => 'Dibatalkan',
            default => ucfirst((string) $this->status),
        };
    }

    public function daysLeft(): int
    {
        return (int) now()->startOfDay()->diffInDays($this->end_date->copy()->startOfDay(), false);
    }

    public static function hasReminderColumns(): bool
    {
        return Schema::hasColumn('tenancies', 'last_reminder_key');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_AKTIF);
    }

    public function scopeEndingSoon(Builder $query, int $days = 7): Builder
    {
        return $query->where('status', 'aktif')
            ->whereDate('end_date', '>=', now()->toDateString())
            ->whereDate('end_date', '<=', now()->addDays($days)->toDateString());
    }
}
