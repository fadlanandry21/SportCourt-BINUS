<?php

namespace Tests\Unit;

use App\Enums\ReservationStatus;
use App\Enums\SlotStatus;
use App\Exceptions\DomainConflictException;
use App\Exceptions\DomainValidationException;
use App\Models\Facility;
use App\Models\FacilitySlot;
use App\Models\Sport;
use App\Models\User;
use App\Services\BookingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookingServiceTest extends TestCase
{
    use RefreshDatabase;

    private function createFutureSlot(): array
    {
        $facility = Facility::create(['name' => 'University Sports Hall', 'is_active' => true]);
        $futsal = Sport::create(['name' => 'Futsal', 'is_active' => true]);
        $badminton = Sport::create(['name' => 'Badminton', 'is_active' => true]);
        $facility->sports()->attach([$futsal->id, $badminton->id]);

        $slot = FacilitySlot::create([
            'facility_id' => $facility->id,
            'slot_date' => today()->addDay()->format('Y-m-d'),
            'start_time' => '10:00:00',
            'end_time' => '11:00:00',
            'status' => SlotStatus::AVAILABLE,
        ]);

        return [$facility, $futsal, $badminton, $slot];
    }

    public function test_shared_facility_prevents_booking_same_slot_for_different_sport(): void
    {
        [$facility, $futsal, $badminton, $slot] = $this->createFutureSlot();
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();
        $service = app(BookingService::class);

        $reservation = $service->createBooking($user1, $facility->id, $futsal->id, $slot->id);

        $this->assertSame(ReservationStatus::PENDING, $reservation->status);
        $this->assertMatchesRegularExpression('/^BC-\d{4}-\d{6}$/', $reservation->booking_code);
        $this->assertSame(SlotStatus::PENDING, $slot->fresh()->status);

        $this->expectException(DomainConflictException::class);
        $service->createBooking($user2, $facility->id, $badminton->id, $slot->id);
    }

    public function test_approve_reject_and_expiration_transitions(): void
    {
        [$facility, $futsal, , $slot] = $this->createFutureSlot();
        $user = User::factory()->create();
        $facilitator = User::factory()->facilitator()->create();
        $service = app(BookingService::class);

        $res1 = $service->createBooking($user, $facility->id, $futsal->id, $slot->id);
        $rejected = $service->rejectBooking($facilitator, $res1, 'Lapangan dipakai acara rektorat');
        $this->assertSame(ReservationStatus::REJECTED, $rejected->status);
        $this->assertSame(SlotStatus::AVAILABLE, $slot->fresh()->status);

        // New booking after rejection can reuse the released slot
        $res2 = $service->createBooking($user, $facility->id, $futsal->id, $slot->id);
        $confirmed = $service->approveBooking($facilitator, $res2);
        $this->assertSame(ReservationStatus::CONFIRMED, $confirmed->status);
        $this->assertSame(SlotStatus::BOOKED, $slot->fresh()->status);

        // Cancel before start releases slot
        $cancelled = $service->cancelBooking($user, $confirmed);
        $this->assertSame(ReservationStatus::CANCELLED, $cancelled->status);
        $this->assertSame(SlotStatus::AVAILABLE, $slot->fresh()->status);

        // Expiration after 30 minutes releases slot
        $res3 = $service->createBooking($user, $facility->id, $futsal->id, $slot->id);
        $res3->update(['expires_at' => now()->subMinute()]);
        $expiredCount = $service->expirePendingReservations();

        $this->assertSame(1, $expiredCount);
        $this->assertSame(ReservationStatus::EXPIRED, $res3->fresh()->status);
        $this->assertSame(SlotStatus::AVAILABLE, $slot->fresh()->status);
    }

    public function test_cannot_cancel_booking_after_slot_start_time(): void
    {
        [$facility, $futsal, , $slot] = $this->createFutureSlot();
        $user = User::factory()->create();
        $service = app(BookingService::class);

        $res = $service->createBooking($user, $facility->id, $futsal->id, $slot->id);

        // Move slot into past
        $slot->update([
            'slot_date' => today()->subDay()->format('Y-m-d'),
            'start_time' => '08:00:00',
            'end_time' => '09:00:00',
        ]);

        $this->expectException(DomainValidationException::class);
        $service->cancelBooking($user, $res->fresh());
    }
}
