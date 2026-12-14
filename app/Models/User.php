<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLE_PURCHASING = 'purchasing';
    public const ROLE_OUTLET = 'outlet';

    /**
     * @return list<string>
     */
    public static function roles(): array
    {
        return [
            self::ROLE_PURCHASING,
            self::ROLE_OUTLET,
        ];
    }

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'role',
        'outlet_name',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function isPurchasing(): bool
    {
        return ($this->role ?? self::ROLE_PURCHASING) === self::ROLE_PURCHASING;
    }

    public function isOutlet(): bool
    {
        return $this->role === self::ROLE_OUTLET;
    }

    public function roleLabel(): string
    {
        return $this->isOutlet() ? 'Outlet' : 'Purchasing';
    }

    public function dashboardRouteName(): string
    {
        return $this->isOutlet() ? 'outlet.dashboard' : 'dashboard';
    }

    public function stockRequests(): HasMany
    {
        return $this->hasMany(StockRequest::class);
    }
}
