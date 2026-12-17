<?php

namespace App\Enums;

enum SlotStatus: string
{
    case AVAILABLE = 'available';
    case PENDING = 'pending';
    case BOOKED = 'booked';
    case BLOCKED = 'blocked';

    public function label(): string
    {
        return match ($this) {
            self::AVAILABLE => 'Tersedia',
            self::PENDING => 'Menunggu Persetujuan',
            self::BOOKED => 'Terpesan',
            self::BLOCKED => 'Ditutup',
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
