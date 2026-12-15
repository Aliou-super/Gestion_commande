<?php

namespace App\Models;

use App\Enums\UserRole;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'is_active',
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
            'role' => UserRole::class,
            'is_active' => 'boolean',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    public function isClient(): bool
    {
        return $this->role === UserRole::User;
    }

    public function client(): HasOne
    {
        return $this->hasOne(Client::class);
    }

    /**
     * Retourne le profil client lié au compte, en le créant au besoin.
     */
    public function ensureClient(): Client
    {
        if ($client = $this->client()->first()) {
            return $client;
        }

        $existing = Client::withTrashed()
            ->where('email', $this->email)
            ->where(function ($query) {
                $query->whereNull('user_id')->orWhere('user_id', $this->id);
            })
            ->first();

        if ($existing) {
            if ($existing->trashed()) {
                $existing->restore();
            }

            $existing->update([
                'user_id' => $this->id,
                'is_active' => true,
            ]);

            return $existing->fresh();
        }

        [$firstName, $lastName] = $this->nameParts();

        return Client::create([
            'user_id' => $this->id,
            'code' => Client::nextCode(),
            'first_name' => $firstName,
            'last_name' => $lastName,
            'email' => $this->email,
            'phone' => '',
            'is_active' => true,
        ]);
    }

    /**
     * @return array{0: string, 1: string}
     */
    public function nameParts(): array
    {
        $parts = preg_split('/\s+/', trim($this->name), 2) ?: [];
        $firstName = $parts[0] !== '' ? $parts[0] : 'Client';
        $lastName = $parts[1] ?? $firstName;

        return [$firstName, $lastName];
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class);
    }

    public function avatarUrl(): string
    {
        if ($this->avatar) {
            return asset($this->avatar);
        }

        return asset('images/defaults/avatar.png');
    }
}
