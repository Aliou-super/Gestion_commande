<?php

namespace App\Enums;

enum PaymentRecordStatus: string
{
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Completed => 'Validé',
            self::Cancelled => 'Annulé',
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::Completed => 'success',
            self::Cancelled => 'secondary',
        };
    }
}
