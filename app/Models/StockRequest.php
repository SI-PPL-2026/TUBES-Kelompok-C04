<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StockRequest extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 'pending';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_REJECTED = 'rejected';

    /**
     * @return list<string>
     */
    public static function statuses(): array
    {
        return [
            self::STATUS_PENDING,
            self::STATUS_APPROVED,
            self::STATUS_COMPLETED,
            self::STATUS_REJECTED,
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function statusLabels(): array
    {
        return [
            self::STATUS_PENDING => 'Menunggu ACC',
            self::STATUS_APPROVED => 'Disetujui / Siap Diambil',
            self::STATUS_COMPLETED => 'Sudah Diambil / Selesai',
            self::STATUS_REJECTED => 'Ditolak',
        ];
    }

    protected $fillable = [
        'request_number',
        'user_id',
        'outlet_name',
        'request_date',
        'status',
        'notes',
        'reviewed_by',
        'reviewed_at',
        'review_notes',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'request_date' => 'date',
            'reviewed_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(StockRequestItem::class);
    }

    public function scopeForOutlet(Builder $query, User $user): Builder
    {
        return $query->where(function (Builder $subQuery) use ($user) {
            $subQuery->where('user_id', $user->id);

            if (filled($user->outlet_name)) {
                $subQuery->orWhere('outlet_name', $user->outlet_name);
            }
        });
    }

    public function statusLabel(): string
    {
        return self::statusLabels()[$this->status] ?? 'Menunggu ACC';
    }
}
