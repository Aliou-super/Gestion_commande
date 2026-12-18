<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case Cash = 'cash';
    case Card = 'card';
    case Transfer = 'transfer';
    case MobileMoney = 'mobile_money';
    case OrangeMoney = 'orange_money';
    case MtnMomo = 'mtn_momo';
    case Wave = 'wave';
    case MoovMoney = 'moov_money';
    case Check = 'check';

    public function label(): string
    {
        return match ($this) {
            self::Cash => 'Espèces',
            self::Card => 'Carte bancaire',
            self::Transfer => 'Virement bancaire',
            self::MobileMoney => 'Mobile Money (autre)',
            self::OrangeMoney => 'Orange Money',
            self::MtnMomo => 'MTN Mobile Money',
            self::Wave => 'Wave',
            self::MoovMoney => 'Moov Money',
            self::Check => 'Chèque',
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
