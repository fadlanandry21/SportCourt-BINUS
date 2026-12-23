<?php

namespace App\Console\Commands;

use App\Services\BookingService;
use Illuminate\Console\Command;

class ExpirePendingReservationsCommand extends Command
{
    protected $signature = 'reservations:expire-pending';

    protected $description = 'Expire overdue pending reservations and mark past confirmed bookings as Booking Finished.';

    public function handle(BookingService $bookingService): int
    {
        $expired = $bookingService->expirePendingReservations();
        $finished = $bookingService->finishPastConfirmedReservations();

        $this->info("Expired {$expired} pending reservation(s); finished {$finished} past booking(s).");

        return self::SUCCESS;
    }
}
