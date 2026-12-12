<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Schema;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    public const ROLE_ADMIN = 'admin';
    public const ROLE_PENGHUNI = 'penghuni';
    public const ROLE_TAMU = 'tamu';

    public const ROLES = [
        self::ROLE_ADMIN => 'Admin / Pemilik Kos',
        self::ROLE_PENGHUNI => 'Penghuni',
        self::ROLE_TAMU => 'Calon Penyewa',
    ];

    protected $fillable = [
        'name', 'email', 'phone', 'password', 'role', 'is_active',
        'email_verified_at', 'email_otp_code', 'email_otp_expires_at', 'email_otp_attempts', 'email_otp_sent_at',
    ];

    protected $hidden = ['password', 'remember_token', 'email_otp_code'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'email_otp_expires_at' => 'datetime',
            'email_otp_sent_at' => 'datetime',
            'email_otp_attempts' => 'integer',
            'is_active' => 'boolean',
            'password' => 'hashed',
        ];
    }

    public function isActive(): bool
    {
        return $this->is_active !== false;
    }

    public function hasVerifiedEmailOtp(): bool
    {
        return $this->isAdmin() || $this->email_verified_at !== null;
    }

    public static function hasOtpColumns(): bool
    {
        return Schema::hasColumn('users', 'email_otp_code');
    }

    public static function hasActiveColumn(): bool
    {
        return Schema::hasColumn('users', 'is_active');
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isPenghuni(): bool
    {
        return $this->role === self::ROLE_PENGHUNI;
    }

    public function roleLabel(): string
    {
        return self::ROLES[$this->role] ?? 'Calon Penyewa';
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class);
    }

    public function tenancies(): HasMany
    {
        return $this->hasMany(Tenancy::class);
    }

    public function activeTenancy(): ?Tenancy
    {
        return $this->tenancies()->with('room')->where('status', 'aktif')->latest('start_date')->first();
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(MaintenanceTicket::class);
    }
}
