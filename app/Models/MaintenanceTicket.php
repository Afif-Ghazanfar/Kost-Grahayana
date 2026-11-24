<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MaintenanceTicket extends Model
{
    use HasFactory;

    public const STATUSES = [
        'pending' => 'Pending',
        'diproses' => 'Diproses',
        'selesai' => 'Selesai',
    ];

    public const CATEGORIES = ['Listrik', 'Air', 'WiFi', 'Furnitur', 'Kebersihan', 'Lain-lain'];

    protected $fillable = [
        'code', 'user_id', 'room_id', 'category', 'title',
        'description', 'photo', 'status', 'admin_note', 'resolved_at',
    ];

    protected function casts(): array
    {
        return ['resolved_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    public static function generateCode(): string
    {
        do {
            $code = 'TKT-'.strtoupper(substr(str_shuffle('ABCDEFGHJKLMNPQRSTUVWXYZ23456789'), 0, 6));
        } while (self::where('code', $code)->exists());

        return $code;
    }
}
