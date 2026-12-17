<?php

namespace Tests\Unit;

use App\Enums\ReservationStatus;
use App\Enums\SlotStatus;
use App\Models\Facility;
use App\Models\FacilitySlot;
use App\Models\OperatingHour;
use App\Models\Reservation;
use App\Models\Sport;
use App\Models\User;
use App\Services\SlotGenerationService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SlotGenerationServiceTest extends TestCase
{
    use RefreshDatabase;

    private function makeFacilityWithHours(bool $isOpen = true): array
    {
        $facility = Facility::create([
            'name' => 'University Sports Hall',
            'is_active' => true,
        ]);

        $sport = Sport::create(['name' => 'Futsal', 'is_active' => true]);
        $facility->sports()->attach($sport->id);

        for ($day = 0; $day <= 6; $day++) {
            OperatingHour::create([
                'facility_id' => $facility->id,
                'day_of_week' => $day,
                'open_time' => '06:00:00',
                'close_time' => '19:00:00',
                'is_open' => $day === 0 ? $isOpen : true,
            ]);
        }

        return [$facility, $sport];
    }

    public function test_generates_13_hourly_slots_and_prevents_duplicates(): void
    {
        [$facility] = $this->makeFacilityWithHours();
        $service = app(SlotGenerationService::class);
        $monday = Carbon::today()->next(Carbon::MONDAY);

        $first = $service->generateForDate($facility, $monday);
        $second = $service->generateForDate($facility, $monday);

        $this->assertSame(13, $first['created']);
        $this->assertSame(0, $second['created']);
        $this->assertSame(13, $second['skipped']);
        $this->assertDatabaseCount('facility_slots', 13);
    }

    public function test_closed_day_generates_zero_slots(): void
    {
        [$facility] = $this->makeFacilityWithHours(isOpen: false);
        $service = app(SlotGenerationService::class);
        $sunday = Carbon::today()->next(Carbon::SUNDAY);

        $result = $service->generateForDate($facility, $sunday);

        $this->assertSame(0, $result['created']);
        $this->assertDatabaseCount('facility_slots', 0);
    }

    public function test_updating_operating_hours_preserves_booked_slots(): void
    {
        [$facility, $sport] = $this->makeFacilityWithHours();
        $facilitator = User::factory()->facilitator()->create();
        $user = User::factory()->create();
        $service = app(SlotGenerationService::class);

        $monday = Carbon::today()->next(Carbon::MONDAY);
        $service->generateForDate($facility, $monday);

        $earlySlot = FacilitySlot::where('facility_id', $facility->id)
            ->whereDate('slot_date', $monday->format('Y-m-d'))
            ->where('start_time', '06:00:00')
            ->firstOrFail();

        $earlySlot->update(['status' => SlotStatus::BOOKED]);
        Reservation::create([
            'booking_code' => 'BC-2026-000999',
            'user_id' => $user->id,
            'facility_id' => $facility->id,
            'sport_id' => $sport->id,
            'facility_slot_id' => $earlySlot->id,
            'status' => ReservationStatus::CONFIRMED,
        ]);

        // Change Monday to open at 09:00 instead of 06:00
        $service->updateOperatingHours($facilitator, $facility, [
            [
                'day_of_week' => Carbon::MONDAY,
                'is_open' => true,
                'open_time' => '09:00',
                'close_time' => '18:00',
            ],
        ]);

        // Booked 06:00 slot MUST remain intact; untouched 07:00 and 08:00 available slots are pruned
        $this->assertDatabaseHas('facility_slots', [
            'id' => $earlySlot->id,
            'status' => SlotStatus::BOOKED->value,
        ]);
        $this->assertDatabaseMissing('facility_slots', [
            'facility_id' => $facility->id,
            'slot_date' => $monday->format('Y-m-d'),
            'start_time' => '07:00:00',
        ]);
    }
}
