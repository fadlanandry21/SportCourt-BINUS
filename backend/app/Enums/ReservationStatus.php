<?php

namespace App\Enums;

enum ReservationStatus: string
{
    case PENDING = 'pending';
    case CONFIRMED = 'confirmed';
    case REJECTED = 'rejected';
    case CANCELLED = 'cancelled';
    case EXPIRED = 'expired';
    case COMPLETED = 'completed';
    case NO_SHOW = 'no_show';

    public function label(): string
    {
        return match ($this) {
            self::PENDING => 'Menunggu Persetujuan',
            self::CONFIRMED => 'Disetujui',
            self::REJECTED => 'Ditolak',
            self::CANCELLED => 'Dibatalkan',
            self::EXPIRED => 'Kedaluwarsa',
            self::COMPLETED => 'Booking Finished',
            self::NO_SHOW => 'Tidak Hadir',
        };
    }

    public function isActive(): bool
    {
        return in_array($this, [self::PENDING, self::CONFIRMED], true);
    }

    public function isHistorical(): bool
    {
        return in_array($this, [self::COMPLETED, self::NO_SHOW], true);
    }

    public function releasesSlot(): bool
    {
        return in_array($this, [self::REJECTED, self::CANCELLED, self::EXPIRED], true);
    }

    public static function activeValues(): array
    {
        return [self::PENDING->value, self::CONFIRMED->value];
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
