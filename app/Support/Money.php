<?php

namespace App\Support;

class Money
{
    public static function format(float|int|string|null $amount, bool $withSymbol = true): string
    {
        $formatted = number_format((float) $amount, 2, ',', ' ');

        return $withSymbol ? $formatted.' '.config('app.currency_symbol', '€') : $formatted;
    }

    public static function symbol(): string
    {
        return (string) config('app.currency_symbol', '€');
    }
}
