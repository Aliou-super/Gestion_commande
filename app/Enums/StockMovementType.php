<?php

namespace App\Enums;

enum StockMovementType: string
{
    case In = 'in';
    case Out = 'out';
    case Adjustment = 'adjustment';
    case Return = 'return';

    public function label(): string
    {
        return match ($this) {
            self::In => 'Entrée',
            self::Out => 'Sortie',
            self::Adjustment => 'Ajustement',
            self::Return => 'Retour / restitution',
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::In => 'success',
            self::Out => 'danger',
            self::Adjustment => 'warning',
            self::Return => 'info',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::In => 'bi-box-arrow-in-down',
            self::Out => 'bi-box-arrow-up',
            self::Adjustment => 'bi-sliders',
            self::Return => 'bi-arrow-counterclockwise',
        };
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
