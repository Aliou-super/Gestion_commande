<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Enums\PaymentRecordStatus;
use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    /** @use HasFactory<\Database\Factories\OrderFactory> */
    use HasFactory;

    protected $fillable = [
        'reference',
        'client_id',
        'user_id',
        'status',
        'payment_status',
        'subtotal',
        'discount',
        'tax',
        'total',
        'paid_amount',
        'order_date',
        'expected_delivery_date',
        'stock_reserved_at',
        'delivered_at',
        'cancelled_at',
        'cancellation_reason',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'payment_status' => PaymentStatus::class,
            'subtotal' => 'decimal:2',
            'discount' => 'decimal:2',
            'tax' => 'decimal:2',
            'total' => 'decimal:2',
            'paid_amount' => 'decimal:2',
            'order_date' => 'date',
            'expected_delivery_date' => 'date',
            'stock_reserved_at' => 'datetime',
            'delivered_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class)->latest('paid_at');
    }

    public function completedPayments(): HasMany
    {
        return $this->payments()->where('status', 'completed');
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class)->latest();
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class)->latest();
    }

    public function getRemainingAmountAttribute(): float
    {
        return max(0, round((float) $this->total - (float) $this->paid_amount, 2));
    }

    public function getRefundedAmountAttribute(): float
    {
        $refunds = $this->payments
            ->where('type', \App\Enums\PaymentType::Refund)
            ->where('status', PaymentRecordStatus::Completed)
            ->sum('amount');

        return (float) $refunds;
    }

    public function isFullyPaid(): bool
    {
        return (float) $this->paid_amount >= (float) $this->total;
    }

    public function isOwnedBy(User $user): bool
    {
        return $this->user_id === $user->id
            || ($this->client !== null && $this->client->user_id === $user->id);
    }

    public function scopeForUser(Builder $query, User $user): Builder
    {
        return $query->where(function (Builder $query) use ($user) {
            $query->where('user_id', $user->id)
                ->orWhereHas('client', fn (Builder $client) => $client->where('user_id', $user->id));
        });
    }

    public function canBeCancelled(): bool
    {
        return $this->status->canBeCancelled();
    }

    public function hasReservedStock(): bool
    {
        return $this->stock_reserved_at !== null && $this->status->consumesStock();
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNotIn('status', ['cancelled', 'refunded']);
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (blank($term)) {
            return $query;
        }

        return $query->where(function (Builder $query) use ($term) {
            $query->where('reference', 'like', "%{$term}%")
                ->orWhereHas('client', function (Builder $query) use ($term) {
                    $query->where('first_name', 'like', "%{$term}%")
                        ->orWhere('last_name', 'like', "%{$term}%")
                        ->orWhere('company', 'like', "%{$term}%");
                });
        });
    }
}
