<?php

namespace App\Services;

use App\Enums\SlotStatus;
use App\Exceptions\DomainValidationException;
use App\Models\Facility;
use App\Models\FacilitySlot;
use App\Models\OperatingHour;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class SlotGenerationService
{
    public function __construct(
        private readonly AuditLogService $auditLogService
    ) {
    }

    public function generateForDateRange(Facility $facility, Carbon $startDate, Carbon $endDate, ?User $actor = null): array
    {
        if ($endDate->lt($startDate)) {
            throw new DomainValidationException('Tanggal akhir harus sama atau setelah tanggal awal.');
        }

        if ($startDate->diffInDays($endDate) > 90) {
            throw new DomainValidationException('Rentang generate slot maksimal 90 hari dalam satu permintaan.');
        }

        $created = 0;
        $skipped = 0;
        $cursor = $startDate->copy()->startOfDay();
        $end = $endDate->copy()->startOfDay();

        while ($cursor->lte($end)) {
            $result = $this->generateForDate($facility, $cursor);
            $created += $result['created'];
            $skipped += $result['skipped'];
            $cursor->addDay();
        }

        if ($actor) {
            $this->auditLogService->log($actor, 'slots.generated', 'Facility', $facility->id, [
                'start_date' => $startDate->format('Y-m-d'),
                'end_date' => $endDate->format('Y-m-d'),
                'created' => $created,
                'skipped' => $skipped,
            ]);
        }

        return [
            'created' => $created,
            'skipped' => $skipped,
        ];
    }

    public function generateForDate(Facility $facility, Carbon $date): array
    {
        if (! $facility->is_active) {
            return ['created' => 0, 'skipped' => 0];
        }

        $operatingHour = OperatingHour::where('facility_id', $facility->id)
            ->where('day_of_week', $date->dayOfWeek)
            ->first();

        if (! $operatingHour || ! $operatingHour->is_open) {
            return ['created' => 0, 'skipped' => 0];
        }

        $dateStr = $date->format('Y-m-d');
        $slots = $this->buildHourlyWindows($operatingHour->open_time, $operatingHour->close_time);
        $created = 0;
        $skipped = 0;

        foreach ($slots as $window) {
            $exists = FacilitySlot::where('facility_id', $facility->id)
                ->whereDate('slot_date', $dateStr)
                ->where('start_time', $window['start_time_full'])
                ->exists();

            if ($exists) {
                $skipped++;
                continue;
            }

            try {
                FacilitySlot::create([
                    'facility_id' => $facility->id,
                    'slot_date' => $dateStr,
                    'start_time' => $window['start_time_full'],
                    'end_time' => $window['end_time_full'],
                    'status' => SlotStatus::AVAILABLE,
                ]);
                $created++;
            } catch (QueryException $e) {
                // Concurrent generation hit the unique index; treat as safely skipped.
                $skipped++;
            }
        }

        return ['created' => $created, 'skipped' => $skipped];
    }

    public function updateOperatingHours(User $actor, Facility $facility, array $hoursPayload): Collection
    {
        return DB::transaction(function () use ($actor, $facility, $hoursPayload) {
            $updated = collect();

            foreach ($hoursPayload as $entry) {
                $day = (int) $entry['day_of_week'];
                $isOpen = (bool) $entry['is_open'];
                $openTime = $this->normalizeTime($entry['open_time']);
                $closeTime = $this->normalizeTime($entry['close_time']);

                if ($isOpen && $closeTime <= $openTime) {
                    throw new DomainValidationException("Jam tutup harus setelah jam buka untuk hari ke-{$day}.");
                }

                $hour = OperatingHour::updateOrCreate(
                    [
                        'facility_id' => $facility->id,
                        'day_of_week' => $day,
                    ],
                    [
                        'open_time' => $openTime,
                        'close_time' => $closeTime,
                        'is_open' => $isOpen,
                    ]
                );

                $updated->push($hour);

                // Clean up only untouched future 'available' slots that no longer fit the new schedule.
                // Never delete or modify slots with reservations (active or historical) or blocked status.
                $futureAvailableSlots = FacilitySlot::where('facility_id', $facility->id)
                    ->whereDate('slot_date', '>=', today()->format('Y-m-d'))
                    ->where('status', SlotStatus::AVAILABLE)
                    ->whereDoesntHave('reservations')
                    ->get();

                $validStartTimes = $isOpen
                    ? array_column($this->buildHourlyWindows($openTime, $closeTime), 'start_time_full')
                    : [];

                foreach ($futureAvailableSlots as $slot) {
                    if ($slot->slot_date->dayOfWeek !== $day) {
                        continue;
                    }

                    if (! $isOpen || ! in_array($slot->start_time, $validStartTimes, true)) {
                        $slot->delete();
                    }
                }
            }

            $this->auditLogService->log($actor, 'operating_hours.updated', 'Facility', $facility->id, [
                'days' => $updated->map(fn (OperatingHour $h) => [
                    'day_of_week' => $h->day_of_week,
                    'is_open' => $h->is_open,
                    'open_time' => $h->open_time,
                    'close_time' => $h->close_time,
                ])->all(),
            ]);

            return $facility->operatingHours()->get();
        });
    }

    public function buildHourlyWindows(string $openTime, string $closeTime): array
    {
        $cursor = Carbon::parse('2000-01-01 ' . $this->normalizeTime($openTime));
        $close = Carbon::parse('2000-01-01 ' . $this->normalizeTime($closeTime));
        $windows = [];

        while ($cursor->copy()->addHour()->lte($close)) {
            $next = $cursor->copy()->addHour();
            $windows[] = [
                'start_time' => $cursor->format('H:i'),
                'end_time' => $next->format('H:i'),
                'start_time_full' => $cursor->format('H:i:s'),
                'end_time_full' => $next->format('H:i:s'),
            ];
            $cursor = $next;
        }

        return $windows;
    }

    private function normalizeTime(string $time): string
    {
        return strlen($time) === 5 ? "{$time}:00" : $time;
    }
}
