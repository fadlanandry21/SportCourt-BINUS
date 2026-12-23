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

class BookingLifecycleTest extends TestCase
{
    use RefreshDatabase;

    private function seedCourt(): array
    {
        $facility = Facility::create(['name' => 'University Sports Hall', 'is_active' => true]);
        $futsal = Sport::create(['name' => 'Futsal', 'is_active' => true]);
        $basket = Sport::create(['name' => 'Basket', 'is_active' => true]);
        $facility->sports()->attach([$futsal->id, $basket->id]);

        for ($d = 0; $d <= 6; $d++) {
            OperatingHour::create([
                'facility_id' => $facility->id,
                'day_of_week' => $d,
                'open_time' => '06:00:00',
                'close_time' => '19:00:00',
                'is_open' => true,
            ]);
        }

        $slot = FacilitySlot::create([
            'facility_id' => $facility->id,
            'slot_date' => today()->addDays(2)->format('Y-m-d'),
            'start_time' => '14:00:00',
            'end_time' => '15:00:00',
            'status' => SlotStatus::AVAILABLE,
        ]);

        return [$facility, $futsal, $basket, $slot];
    }

    public function test_booking_conflict_and_approval_flow(): void
    {
        [$facility, $futsal, $basket, $slot] = $this->seedCourt();
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();
        $facilitator = User::factory()->facilitator()->create();

        // User 1 checks availability and creates booking
        $this->actingAs($user1)
            ->getJson('/api/availability?date=' . $slot->slot_date->format('Y-m-d') . "&sport_id={$futsal->id}")
            ->assertOk();

        $createRes = $this->actingAs($user1)->postJson('/api/reservations', [
            'facility_id' => $facility->id,
            'sport_id' => $futsal->id,
            'facility_slot_id' => $slot->id,
        ]);

        $createRes->assertStatus(201)
            ->assertJsonPath('data.status', 'pending');

        $reservationId = $createRes->json('data.id');

        // User 1 checks user dashboard while booking is pending -> ensures no ambiguous column error
        $this->actingAs($user1)
            ->getJson('/api/user/dashboard')
            ->assertOk()
            ->assertJsonPath('data.summary.pending_count', 1)
            ->assertJsonPath('data.next_booking.id', $reservationId);

        // Facilitator checks facilitator dashboard
        $this->actingAs($facilitator)
            ->getJson('/api/facilitator/dashboard')
            ->assertOk()
            ->assertJsonPath('data.summary.pending_bookings', 1);

        // User 2 attempts to book the same slot for Basket -> 409 Conflict
        $this->actingAs($user2)->postJson('/api/reservations', [
            'facility_id' => $facility->id,
            'sport_id' => $basket->id,
            'facility_slot_id' => $slot->id,
        ])->assertStatus(409);

        // Facilitator cannot block an occupied slot
        $this->actingAs($facilitator)->postJson("/api/slots/{$slot->id}/block", [
            'reason' => 'Maintenance mendadak',
        ])->assertStatus(409);

        // Reject without reason fails 422
        $this->actingAs($facilitator)->postJson("/api/reservations/{$reservationId}/reject", [
            'rejection_reason' => '',
        ])->assertStatus(422);

        // Approve succeeds
        $this->actingAs($facilitator)->postJson("/api/reservations/{$reservationId}/approve")
            ->assertOk()
            ->assertJsonPath('data.status', 'confirmed');

        $this->assertSame(SlotStatus::BOOKED, $slot->fresh()->status);

        // User 2 cannot cancel User 1's booking
        $this->actingAs($user2)->postJson("/api/reservations/{$reservationId}/cancel")
            ->assertStatus(403);

        // User 1 cancels before start time -> slot released
        $this->actingAs($user1)->postJson("/api/reservations/{$reservationId}/cancel")
            ->assertOk()
            ->assertJsonPath('data.status', 'cancelled');

        $this->assertSame(SlotStatus::AVAILABLE, $slot->fresh()->status);
    }

    public function test_expiration_command_releases_pending_slot(): void
    {
        [$facility, $futsal, , $slot] = $this->seedCourt();
        $user = User::factory()->create();
        $facilitator = User::factory()->facilitator()->create();

        $res = $this->actingAs($user)->postJson('/api/reservations', [
            'facility_id' => $facility->id,
            'sport_id' => $futsal->id,
            'facility_slot_id' => $slot->id,
        ])->assertStatus(201);

        $id = $res->json('data.id');
        Reservation::where('id', $id)->update(['expires_at' => now()->subMinutes(5)]);

        $this->artisan('reservations:expire-pending')->assertSuccessful();

        $this->assertDatabaseHas('reservations', [
            'id' => $id,
            'status' => ReservationStatus::EXPIRED->value,
        ]);
        $this->assertSame(SlotStatus::AVAILABLE, $slot->fresh()->status);

        // Attempting to approve already expired booking returns 409
        $this->actingAs($facilitator)->postJson("/api/reservations/{$id}/approve")
            ->assertStatus(409);
    }

    public function test_past_confirmed_booking_automatically_becomes_booking_finished(): void
    {
        [$facility, $futsal] = $this->seedCourt();
        $user = User::factory()->create();

        $pastSlot = FacilitySlot::create([
            'facility_id' => $facility->id,
            'slot_date' => today()->subDays(2)->format('Y-m-d'),
            'start_time' => '09:00:00',
            'end_time' => '10:00:00',
            'status' => SlotStatus::BOOKED,
        ]);

        $reservation = Reservation::create([
            'booking_code' => 'BC-2026-000555',
            'user_id' => $user->id,
            'facility_id' => $facility->id,
            'sport_id' => $futsal->id,
            'facility_slot_id' => $pastSlot->id,
            'status' => ReservationStatus::CONFIRMED,
        ]);

        $this->actingAs($user)
            ->getJson('/api/reservations')
            ->assertOk()
            ->assertJsonPath('data.0.status', ReservationStatus::COMPLETED->value)
            ->assertJsonPath('data.0.status_label', 'Booking Finished');

        $this->assertDatabaseHas('reservations', [
            'id' => $reservation->id,
            'status' => ReservationStatus::COMPLETED->value,
        ]);
    }
}
