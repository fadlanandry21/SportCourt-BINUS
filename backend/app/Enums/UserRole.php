<?php

namespace App\Enums;

enum UserRole: string
{
    case USER = 'user';
    case FACILITATOR = 'facilitator';
    case ADMIN = 'admin';

    public function label(): string
    {
        return match ($this) {
            self::USER => 'User',
            self::FACILITATOR => 'Facilitator',
            self::ADMIN => 'Admin',
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
