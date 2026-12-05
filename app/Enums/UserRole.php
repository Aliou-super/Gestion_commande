<?php

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case User = 'user';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Administrateur',
            self::User => 'Utilisateur',
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::Admin => 'danger',
            self::User => 'secondary',
        };
    }
}
