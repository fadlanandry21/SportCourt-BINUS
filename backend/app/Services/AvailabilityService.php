<?php

namespace App\Services;

use App\Enums\SlotStatus;
use App\Exceptions\DomainValidationException;
use App\Models\Facility;
use App\Models\FacilitySlot;
use App\Models\OperatingHour;
use App\Models\User;
use Carbon\Carbon;

class AvailabilityService
{
    public function __construct(
        private readonly SlotGenerationService $slotGenerationService
    ) {
    }

    public function getAvailability(
        Carbon $date,
        ?int $facilityId = null,
        ?int $sportId = null,
        ?User $viewer = null
    ): array {
        $facility = $facilityId
            ? Facility::with('sports')->findOrFail($facilityId)
            : Facility::with('sports')->where('is_active', true)->orderBy('id')->firstOrFail();

        $selectedSport = null;
        if ($sportId !== null) {
            $selectedSport = $facility->sports()
                ->where('sports.id', $sportId)
                ->where('sports.is_active', true)
                ->first();

            if (! $selectedSport) {
                throw new DomainValidationException('Olahraga tidak tersedia pada fasilitas ini.');
            }
        }

        $operatingHour = OperatingHour::where('facility_id', $facility->id)
            ->where('day_of_week', $date->dayOfWeek)
            ->first();

        $hasAnySlot = FacilitySlot::where('facility_id', $facility->id)
            ->whereDate('slot_date', $date->format('Y-m-d'))
            ->exists();

        // Ensure open dates up to 60 days ahead automatically have generated slots ready
        if (
            ! $hasAnySlot
            && $facility->is_active
            && $operatingHour?->is_open
            && $date->gte(today())
            && $date->lte(today()->addDays(60))
        ) {
            $this->slotGenerationService->generateForDate($facility, $date);
        }

        $slots = FacilitySlot::where('facility_id', $facility->id)
            ->whereDate('slot_date', $date->format('Y-m-d'))
            ->with(['activeReservation.sport', 'activeReservation.user', 'blocker'])
            ->orderBy('start_time')
            ->get();

        $isFacilitator = $viewer?->isFacilitator() ?? false;
        $now = now();

        $mappedSlots = $slots->map(function (FacilitySlot $slot) use ($facility, $isFacilitator, $now) {
            $startDt = $slot->startDateTime();
            $isPast = $startDt->lte($now);
            $activeRes = $slot->activeReservation;

            // Keep slot status synchronized with authoritative backend state
            $status = $slot->status;
            if ($activeRes) {
                $status = $activeRes->status->value === 'pending'
                    ? SlotStatus::PENDING
                    : SlotStatus::BOOKED;
            }

            $isBookable = $facility->is_active
                && $status === SlotStatus::AVAILABLE
                && ! $isPast;

            $item = [
                'id' => $slot->id,
                'facility_id' => $slot->facility_id,
                'slot_date' => $slot->slot_date->format('Y-m-d'),
                'start_time' => substr((string) $slot->start_time, 0, 5),
                'end_time' => substr((string) $slot->end_time, 0, 5),
                'status' => $status->value,
                'status_label' => $status->label(),
                'is_past' => $isPast,
                'is_bookable' => $isBookable,
                'block_reason' => $status === SlotStatus::BLOCKED ? $slot->block_reason : null,
            ];

            if ($isFacilitator && $activeRes) {
                $item['active_reservation'] = [
                    'id' => $activeRes->id,
                    'booking_code' => $activeRes->booking_code,
                    'status' => $activeRes->status->value,
                    'sport_name' => $activeRes->sport?->name,
                    'user_name' => $activeRes->user?->name,
                    'university_id' => $activeRes->user?->university_id,
                    'expires_at' => $activeRes->expires_at?->toIso8601String(),
                ];
            }

            return $item;
        })->values();

        return [
            'date' => $date->format('Y-m-d'),
            'timezone' => config('app.timezone'),
            'facility' => [
                'id' => $facility->id,
                'name' => $facility->name,
                'location' => $facility->location,
                'description' => $facility->description,
                'is_active' => $facility->is_active,
                'sports' => $facility->sports
                    ->where('is_active', true)
                    ->values()
                    ->map(fn ($s) => [
                        'id' => $s->id,
                        'name' => $s->name,
                        'description' => $s->description,
                    ]),
            ],
            'selected_sport' => $selectedSport ? [
                'id' => $selectedSport->id,
                'name' => $selectedSport->name,
            ] : null,
            'operating_hour' => $operatingHour ? [
                'day_of_week' => $operatingHour->day_of_week,
                'is_open' => $operatingHour->is_open,
                'open_time' => substr((string) $operatingHour->open_time, 0, 5),
                'close_time' => substr((string) $operatingHour->close_time, 0, 5),
            ] : null,
            'slots' => $mappedSlots,
        ];
    }
}
