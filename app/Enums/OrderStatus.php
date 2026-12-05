<?php

namespace App\Enums;

enum OrderStatus: string
{
    case Pending = 'pending';
    case Confirmed = 'confirmed';
    case Preparing = 'preparing';
    case Shipped = 'shipped';
    case Delivered = 'delivered';
    case Cancelled = 'cancelled';
    case Refunded = 'refunded';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'En attente',
            self::Confirmed => 'Confirmée',
            self::Preparing => 'En préparation',
            self::Shipped => 'Expédiée',
            self::Delivered => 'Livrée',
            self::Cancelled => 'Annulée',
            self::Refunded => 'Remboursée',
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::Pending => 'warning',
            self::Confirmed => 'info',
            self::Preparing => 'primary',
            self::Shipped => 'dark',
            self::Delivered => 'success',
            self::Cancelled => 'danger',
            self::Refunded => 'secondary',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Pending => 'bi-hourglass-split',
            self::Confirmed => 'bi-check2-circle',
            self::Preparing => 'bi-box-seam',
            self::Shipped => 'bi-truck',
            self::Delivered => 'bi-house-check',
            self::Cancelled => 'bi-x-circle',
            self::Refunded => 'bi-arrow-counterclockwise',
        };
    }

    /**
     * Statuts actifs (commande non annulée / non remboursée).
     */
    public function isActive(): bool
    {
        return ! in_array($this, [self::Cancelled, self::Refunded], true);
    }

    public function canBeCancelled(): bool
    {
        return in_array($this, [self::Pending, self::Confirmed, self::Preparing, self::Shipped], true);
    }

    /**
     * Indique si le stock a été réservé / sorti pour cette commande.
     */
    public function consumesStock(): bool
    {
        return in_array($this, [self::Confirmed, self::Preparing, self::Shipped, self::Delivered], true);
    }

    /**
     * Transitions autorisées du cycle de vie.
     *
     * @return list<self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Pending => [self::Confirmed, self::Cancelled],
            self::Confirmed => [self::Preparing, self::Cancelled],
            self::Preparing => [self::Shipped, self::Cancelled],
            self::Shipped => [self::Delivered, self::Cancelled],
            self::Delivered => [self::Refunded],
            self::Cancelled, self::Refunded => [],
        };
    }

    public function canTransitionTo(self $target): bool
    {
        return in_array($target, $this->allowedTransitions(), true);
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        $options = [];

        foreach (self::cases() as $case) {
            $options[$case->value] = $case->label();
        }

        return $options;
    }
}
