<?php

namespace Tests\Feature;

use App\Enums\ReservationStatus;
use App\Enums\SlotStatus;
use App\Models\Facility;
use App\Models\FacilitySlot;
use App\Models\OperatingHour;
use App\Models\Reservation;
use App\Models\Sport;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OperatingHoursAndReportsTest extends TestCase
{
    use RefreshDatabase;

    public function test_operating_hours_validation_and_slot_generation(): void
    {
        $facilitator = User::factory()->facilitator()->create();
        $facility = Facility::create(['name' => 'University Sports Hall', 'is_active' => true]);

        // Invalid close_time <= open_time returns 422
        $this->actingAs($facilitator)->putJson("/api/facilities/{$facility->id}/operating-hours", [
            'hours' => [
                [
                    'day_of_week' => 1,
                    'is_open' => true,
                    'open_time' => '18:00',
                    'close_time' => '08:00',
                ],
            ],
        ])->assertStatus(422);

        // Valid schedule + closed Sunday
        $this->actingAs($facilitator)->putJson("/api/facilities/{$facility->id}/operating-hours", [
            'hours' => [
                [
                    'day_of_week' => 0,
                    'is_open' => false,
                    'open_time' => '06:00',
                    'close_time' => '19:00',
                ],
                [
                    'day_of_week' => 1,
                    'is_open' => true,
                    'open_time' => '08:00',
                    'close_time' => '12:00',
                ],
            ],
        ])->assertOk();

        $nextMonday = today()->next(1)->format('Y-m-d');
        $this->actingAs($facilitator)->postJson("/api/facilities/{$facility->id}/slots/generate", [
            'start_date' => $nextMonday,
            'end_date' => $nextMonday,
        ])->assertOk()->assertJsonPath('data.created', 4);
    }

    public function test_reports_aggregate_by_slot_date_and_compute_utilization(): void
    {
        $facilitator = User::factory()->facilitator()->create();
        $user = User::factory()->create();
        $facility = Facility::create(['name' => 'University Sports Hall', 'is_active' => true]);
        $sport = Sport::create(['name' => 'Badminton', 'is_active' => true]);
        $facility->sports()->attach($sport->id);

        $targetDate = today()->addMonth()->startOfMonth()->addDays(4)->format('Y-m-d');

        $slot1 = FacilitySlot::create([
            'facility_id' => $facility->id,
            'slot_date' => $targetDate,
            'start_time' => '08:00:00',
            'end_time' => '09:00:00',
            'status' => SlotStatus::BOOKED,
        ]);
        FacilitySlot::create([
            'facility_id' => $facility->id,
            'slot_date' => $targetDate,
            'start_time' => '09:00:00',
            'end_time' => '10:00:00',
            'status' => SlotStatus::AVAILABLE,
        ]);
        FacilitySlot::create([
            'facility_id' => $facility->id,
            'slot_date' => $targetDate,
            'start_time' => '10:00:00',
            'end_time' => '11:00:00',
            'status' => SlotStatus::BLOCKED,
            'block_reason' => 'Maintenance',
        ]);

        // Reservation created today, but slot_date is next month
        Reservation::create([
            'booking_code' => 'BC-2026-000777',
            'user_id' => $user->id,
            'facility_id' => $facility->id,
            'sport_id' => $sport->id,
            'facility_slot_id' => $slot1->id,
            'status' => ReservationStatus::CONFIRMED,
        ]);

        // 1 occupied out of 2 operational slots (1 blocked excluded) => 50%
        $this->actingAs($facilitator)
            ->getJson("/api/reports/utilization?start_date={$targetDate}&end_date={$targetDate}")
            ->assertOk()
            ->assertJsonPath('data.summary.total_slots', 3)
            ->assertJsonPath('data.summary.blocked_slots', 1)
            ->assertJsonPath('data.summary.operational_slots', 2)
            ->assertJsonPath('data.summary.occupied_slots', 1)
            ->assertJsonPath('data.summary.utilization_percent', 50);

        $this->actingAs($facilitator)
            ->getJson("/api/reports/summary?start_date={$targetDate}&end_date={$targetDate}")
            ->assertOk()
            ->assertJsonPath('data.total_bookings', 1);
    }
}
