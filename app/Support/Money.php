<?php

namespace App\Support;

class Money
{
    public static function format(float|int|string|null $amount, bool $withSymbol = true): string
    {
        $decimals = (int) config('app.currency_decimals', 0);
        $formatted = number_format((float) $amount, $decimals, ',', ' ');

        return $withSymbol ? $formatted.' '.config('app.currency_symbol', 'FCFA') : $formatted;
    }

    public static function symbol(): string
    {
        return (string) config('app.currency_symbol', 'FCFA');
    }

    public static function decimals(): int
    {
        return (int) config('app.currency_decimals', 0);
    }
}
