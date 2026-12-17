<?php

namespace App\Console\Commands;

use App\Services\BookingService;
use Illuminate\Console\Command;

class ExpirePendingReservationsCommand extends Command
{
    protected $signature = 'reservations:expire-pending';

    protected $description = 'Expire pending reservations that exceeded the 30-minute approval window and release their slots.';

    public function handle(BookingService $bookingService): int
    {
        $count = $bookingService->expirePendingReservations();

        $this->info("Expired {$count} pending reservation(s).");

        return self::SUCCESS;
    }
}
