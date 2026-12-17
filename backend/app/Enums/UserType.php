<?php

namespace App\Enums;

enum UserType: string
{
    case STUDENT = 'student';
    case LECTURER = 'lecturer';
    case STAFF = 'staff';

    public function label(): string
    {
        return match ($this) {
            self::STUDENT => 'Mahasiswa',
            self::LECTURER => 'Dosen',
            self::STAFF => 'Staf',
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
