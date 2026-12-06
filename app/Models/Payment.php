<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Schema;

class Payment extends Model
{
    use HasFactory;

    public const STATUSES = [
        'belum_bayar' => 'Belum Bayar',
        'menunggu_verifikasi' => 'Menunggu Verifikasi',
        'lunas' => 'Lunas',
        'ditolak' => 'Ditolak',
    ];

    protected $fillable = [
        'tenancy_id', 'user_id', 'period', 'amount', 'due_date', 'status',
        'method', 'proof', 'paid_at', 'verified_at', 'verified_by', 'admin_note',
        'gateway_invoice', 'gateway_url', 'gateway_expired_at',
    ];

    protected function casts(): array
    {
        return [
            'due_date' => 'date',
            'paid_at' => 'datetime',
            'verified_at' => 'datetime',
            'gateway_expired_at' => 'datetime',
            'amount' => 'decimal:2',
        ];
    }

    public function tenancy(): BelongsTo
    {
        return $this->belongsTo(Tenancy::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    public function periodLabel(): string
    {
        $bulan = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
            'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
        [$y, $m] = array_pad(explode('-', $this->period), 2, null);

        return ($bulan[(int) $m] ?? $this->period).' '.$y;
    }

    public function isPaid(): bool
    {
        return $this->status === 'lunas';
    }

    public function isGatewayPaid(): bool
    {
        return $this->isPaid() && str_starts_with((string) $this->method, 'doku');
    }

    public function hasActiveGatewayLink(): bool
    {
        return filled($this->gateway_url)
            && (! $this->gateway_expired_at || $this->gateway_expired_at->isFuture());
    }

    public static function hasGatewayColumns(): bool
    {
        return Schema::hasColumn('payments', 'gateway_invoice');
    }

    public function isOverdue(): bool
    {
        return ! $this->isPaid() && $this->due_date->isPast();
    }
}
