<?php

namespace App\Enums;

enum PaymentType: string
{
    case Payment = 'payment';
    case Refund = 'refund';

    public function label(): string
    {
        return match ($this) {
            self::Payment => 'Encaissement',
            self::Refund => 'Remboursement',
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::Payment => 'success',
            self::Refund => 'warning',
        };
    }

    public function sign(): int
    {
        return $this === self::Payment ? 1 : -1;
    }
}
