<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;
use Spatie\Permission\Traits\HasRoles;

/**
 * Shop staff (Shop Admin, cashiers, inventory managers…). Each user belongs
 * to exactly one shop, and roles are per shop (Spatie teams = shops).
 *
 * Deliberately no global shop scope: login and the session guard look users
 * up before a shop context exists. Shop membership is enforced by the
 * EnsureShopMember middleware, and shop screens query through
 * $shop->users() or User::ofShop().
 */
class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, HasRoles, Notifiable;

    protected string $guard_name = 'web';

    protected $fillable = ['shop_id', 'name', 'email', 'phone', 'password', 'is_active'];

    /** Mirrors the column default, so new instances read as active before being reloaded. */
    protected $attributes = ['is_active' => true];

    protected $hidden = ['password', 'remember_token', 'pin'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
            'pin' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function shop(): BelongsTo
    {
        return $this->belongsTo(Shop::class);
    }

    public function scopeOfShop(Builder $query, Shop|int $shop): void
    {
        $query->where('shop_id', $shop instanceof Shop ? $shop->id : $shop);
    }

    /** The user's role in the current shop context (staff have one role each). */
    public function primaryRole(): ?Role
    {
        return $this->roles->first();
    }

    public function initials(): string
    {
        return collect(preg_split('/[\s\-]+/u', $this->name, -1, PREG_SPLIT_NO_EMPTY))->take(2)
            ->map(fn (string $word) => Str::upper(Str::substr($word, 0, 1)))
            ->implode('');
    }
}
