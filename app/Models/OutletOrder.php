<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OutletOrder extends Model
{
    use HasFactory;

    public const STATUS_MENUNGGU_ACC = 'menunggu_acc';
    public const STATUS_DALAM_PROSES_PENGAMBILAN = 'dalam_proses_pengambilan';
    public const STATUS_SELESAI = 'selesai';
    public const STATUS_DITOLAK = 'ditolak';

    protected $fillable = [
        'order_number',
        'user_id',
        'outlet_name',
        'status',
        'notes',
        'decision_notes',
        'processed_by',
        'approved_at',
        'picked_up_at',
        'declined_at',
    ];

    protected function casts(): array
    {
        return [
            'approved_at' => 'datetime',
            'picked_up_at' => 'datetime',
            'declined_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function processor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(OutletOrderItem::class);
    }

    /**
     * @return array<string, string>
     */
    public static function statuses(): array
    {
        return [
            self::STATUS_MENUNGGU_ACC => 'Menunggu ACC',
            self::STATUS_DALAM_PROSES_PENGAMBILAN => 'Dalam Proses Pengambilan',
            self::STATUS_SELESAI => 'Sudah Diambil',
            self::STATUS_DITOLAK => 'Ditolak',
        ];
    }

    public function getStatusLabelAttribute(): string
    {
        return self::statuses()[$this->status] ?? $this->status;
    }

    public function getStatusBadgeClassAttribute(): string
    {
        return match ($this->status) {
            self::STATUS_DALAM_PROSES_PENGAMBILAN => 'status-badge-process',
            self::STATUS_SELESAI => 'status-badge-safe',
            self::STATUS_DITOLAK => 'status-badge-out',
            default => 'status-badge-low',
        };
    }

    public static function generateOrderNumber(): string
    {
        $prefix = 'REQ-' . now()->format('Ymd') . '-';

        $latestNumber = static::query()
            ->where('order_number', 'like', $prefix . '%')
            ->orderByDesc('order_number')
            ->value('order_number');

        $nextSequence = $latestNumber
            ? ((int) substr($latestNumber, strlen($prefix))) + 1
            : 1;

        return $prefix . str_pad((string) $nextSequence, 4, '0', STR_PAD_LEFT);
    }
}
