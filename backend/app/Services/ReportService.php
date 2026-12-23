<?php

namespace App\Services;

use App\Enums\ReservationStatus;
use App\Enums\SlotStatus;
use App\Enums\UserRole;
use App\Models\Facility;
use App\Models\FacilitySlot;
use App\Models\OperatingHour;
use App\Models\Reservation;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class ReportService
{
    public const UTILIZATION_FORMULA = 'occupied_slots / operational_slots * 100 (occupied = confirmed + completed + no_show by slot_date; operational = total_slots - blocked_slots)';

    public function getUserDashboard(User $user): array
    {
        app(BookingService::class)->finishPastConfirmedReservations();

        $today = today()->format('Y-m-d');
        $nowTime = now()->format('H:i:s');

        $pendingCount = Reservation::where('user_id', $user->id)
            ->where('status', ReservationStatus::PENDING)
            ->count();

        $confirmedCount = Reservation::where('user_id', $user->id)
            ->where('status', ReservationStatus::CONFIRMED)
            ->count();

        $totalBookings = Reservation::where('user_id', $user->id)->count();

        $nextBooking = Reservation::with(['facility', 'sport', 'slot'])
            ->join('facility_slots', 'reservations.facility_slot_id', '=', 'facility_slots.id')
            ->where('reservations.user_id', $user->id)
            ->whereIn('reservations.status', ReservationStatus::activeValues())
            ->where(function ($q) use ($today, $nowTime) {
                $q->whereDate('facility_slots.slot_date', '>', $today)
                    ->orWhere(function ($q2) use ($today, $nowTime) {
                        $q2->whereDate('facility_slots.slot_date', '=', $today)
                            ->where('facility_slots.end_time', '>', $nowTime);
                    });
            })
            ->orderBy('facility_slots.slot_date')
            ->orderBy('facility_slots.start_time')
            ->select('reservations.*')
            ->first();

        $recentBookings = Reservation::with(['facility', 'sport', 'slot'])
            ->where('user_id', $user->id)
            ->latest('created_at')
            ->limit(5)
            ->get();

        $facility = Facility::with(['sports' => fn ($q) => $q->where('is_active', true), 'operatingHours'])
            ->where('is_active', true)
            ->orderBy('id')
            ->first();

        $byStatusRaw = Reservation::where('user_id', $user->id)
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        $byStatus = collect($byStatusRaw)->map(fn ($total, $st) => [
            'status' => $st,
            'label' => ReservationStatus::tryFrom((string) $st)?->label() ?? (string) $st,
            'total' => (int) $total,
        ])->values();

        $sixMonthsStart = today()->subMonths(5)->startOfMonth();
        $monthlyRaw = Reservation::query()
            ->join('facility_slots', 'reservations.facility_slot_id', '=', 'facility_slots.id')
            ->where('reservations.user_id', $user->id)
            ->whereDate('facility_slots.slot_date', '>=', $sixMonthsStart->format('Y-m-d'))
            ->select(
                DB::raw("DATE_FORMAT(facility_slots.slot_date, '%Y-%m') as month"),
                DB::raw('COUNT(*) as total')
            )
            ->groupBy(DB::raw("DATE_FORMAT(facility_slots.slot_date, '%Y-%m')"))
            ->pluck('total', 'month');

        $monthlyActivity = collect(range(5, 0))->map(function (int $offset) use ($monthlyRaw) {
            $dt = today()->subMonths($offset)->startOfMonth();
            $key = $dt->format('Y-m');
            return [
                'month' => $key,
                'label' => $dt->translatedFormat('M Y'),
                'total' => (int) ($monthlyRaw[$key] ?? 0),
            ];
        })->values();

        return [
            'summary' => [
                'pending_count' => $pendingCount,
                'confirmed_count' => $confirmedCount,
                'total_bookings' => $totalBookings,
            ],
            'next_booking' => $nextBooking,
            'recent_bookings' => $recentBookings,
            'facility' => $facility,
            'charts' => [
                'by_status' => $byStatus,
                'monthly_activity' => $monthlyActivity,
            ],
        ];
    }

    public function getFacilitatorDashboard(): array
    {
        app(BookingService::class)->finishPastConfirmedReservations();

        $todayStr = today()->format('Y-m-d');

        $pendingTotal = Reservation::where('status', ReservationStatus::PENDING)->count();

        $confirmedToday = Reservation::where('status', ReservationStatus::CONFIRMED)
            ->whereHas('slot', fn ($q) => $q->whereDate('slot_date', $todayStr))
            ->count();

        $totalBookingsToday = Reservation::whereHas('slot', fn ($q) => $q->whereDate('slot_date', $todayStr))
            ->whereIn('status', [
                ReservationStatus::PENDING,
                ReservationStatus::CONFIRMED,
                ReservationStatus::COMPLETED,
                ReservationStatus::NO_SHOW,
            ])
            ->count();

        $facility = Facility::where('is_active', true)->orderBy('id')->first();
        $todaySlots = $facility
            ? FacilitySlot::where('facility_id', $facility->id)
                ->whereDate('slot_date', $todayStr)
                ->with(['activeReservation.sport', 'activeReservation.user'])
                ->orderBy('start_time')
                ->get()
            : collect();

        $availableSlotsToday = $todaySlots->where('status', SlotStatus::AVAILABLE)->count();
        $blockedSlotsToday = $todaySlots->where('status', SlotStatus::BLOCKED)->count();
        $operationalToday = max(0, $todaySlots->count() - $blockedSlotsToday);
        $occupiedToday = $todaySlots->where('status', SlotStatus::BOOKED)->count();
        $utilizationToday = $operationalToday > 0
            ? round(($occupiedToday / $operationalToday) * 100, 1)
            : 0.0;

        $latestPending = Reservation::with(['user', 'facility', 'sport', 'slot'])
            ->where('status', ReservationStatus::PENDING)
            ->orderBy('created_at')
            ->limit(8)
            ->get();

        $facByStatusRaw = Reservation::select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        $facByStatus = collect($facByStatusRaw)->map(fn ($total, $st) => [
            'status' => $st,
            'label' => ReservationStatus::tryFrom((string) $st)?->label() ?? (string) $st,
            'total' => (int) $total,
        ])->values();

        $facBySport = Reservation::query()
            ->join('sports', 'reservations.sport_id', '=', 'sports.id')
            ->select('sports.id as sport_id', 'sports.name as sport_name', DB::raw('COUNT(*) as total'))
            ->groupBy('sports.id', 'sports.name')
            ->orderByDesc('total')
            ->get()
            ->map(fn ($row) => [
                'sport_id' => (int) $row->sport_id,
                'sport_name' => $row->sport_name,
                'total' => (int) $row->total,
            ])->values();

        $sevenDaysStart = today()->subDays(6);
        $util7 = $this->getUtilizationReport($sevenDaysStart, today());
        $bookings7Raw = Reservation::query()
            ->join('facility_slots', 'reservations.facility_slot_id', '=', 'facility_slots.id')
            ->whereBetween('facility_slots.slot_date', [$sevenDaysStart->format('Y-m-d'), $todayStr])
            ->select('facility_slots.slot_date', DB::raw('COUNT(*) as total'))
            ->groupBy('facility_slots.slot_date')
            ->pluck('total', 'facility_slots.slot_date');

        $utilMap = collect($util7['daily'])->keyBy('date');
        $dailyTrend = collect(range(6, 0))->map(function (int $offset) use ($bookings7Raw, $utilMap) {
            $dt = today()->subDays($offset);
            $key = $dt->format('Y-m-d');
            return [
                'date' => $key,
                'label' => $dt->format('d M'),
                'total_bookings' => (int) ($bookings7Raw[$key] ?? 0),
                'utilization_percent' => (float) ($utilMap[$key]['utilization_percent'] ?? 0),
            ];
        })->values();

        return [
            'summary' => [
                'pending_bookings' => $pendingTotal,
                'confirmed_today' => $confirmedToday,
                'total_bookings_today' => $totalBookingsToday,
                'available_slots_today' => $availableSlotsToday,
                'utilization_today_percent' => $utilizationToday,
            ],
            'latest_pending' => $latestPending,
            'today_schedule' => $todaySlots->map(fn (FacilitySlot $slot) => [
                'id' => $slot->id,
                'start_time' => substr((string) $slot->start_time, 0, 5),
                'end_time' => substr((string) $slot->end_time, 0, 5),
                'status' => $slot->status->value,
                'status_label' => $slot->status->label(),
                'block_reason' => $slot->block_reason,
                'reservation' => $slot->activeReservation ? [
                    'id' => $slot->activeReservation->id,
                    'booking_code' => $slot->activeReservation->booking_code,
                    'status' => $slot->activeReservation->status->value,
                    'sport_name' => $slot->activeReservation->sport?->name,
                    'user_name' => $slot->activeReservation->user?->name,
                ] : null,
            ])->values(),
            'facility' => $facility,
            'charts' => [
                'by_status' => $facByStatus,
                'by_sport' => $facBySport,
                'daily_trend' => $dailyTrend,
            ],
        ];
    }

    public function getAdminDashboard(): array
    {
        app(BookingService::class)->finishPastConfirmedReservations();

        $totalUsers = User::count();
        $activeUsers = User::where('is_active', true)->count();
        $inactiveUsers = User::where('is_active', false)->count();
        $totalBookings = Reservation::count();

        $byRole = User::select('role', DB::raw('COUNT(*) as total'))
            ->groupBy('role')
            ->pluck('total', 'role');

        $recentUsers = User::latest('created_at')->limit(5)->get();

        $byStatusRaw = Reservation::select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        $byStatus = collect($byStatusRaw)->map(fn ($total, $st) => [
            'status' => $st,
            'label' => ReservationStatus::tryFrom((string) $st)?->label() ?? (string) $st,
            'total' => (int) $total,
        ])->values();

        $bySport = Reservation::query()
            ->join('sports', 'reservations.sport_id', '=', 'sports.id')
            ->select('sports.id as sport_id', 'sports.name as sport_name', DB::raw('COUNT(*) as total'))
            ->groupBy('sports.id', 'sports.name')
            ->orderByDesc('total')
            ->get()
            ->map(fn ($row) => [
                'sport_id' => (int) $row->sport_id,
                'sport_name' => $row->sport_name,
                'total' => (int) $row->total,
            ])->values();

        $sixMonthsStart = today()->subMonths(5)->startOfMonth();
        $monthlyBookingsRaw = Reservation::query()
            ->join('facility_slots', 'reservations.facility_slot_id', '=', 'facility_slots.id')
            ->whereDate('facility_slots.slot_date', '>=', $sixMonthsStart->format('Y-m-d'))
            ->select(
                DB::raw("DATE_FORMAT(facility_slots.slot_date, '%Y-%m') as month"),
                DB::raw('COUNT(*) as total')
            )
            ->groupBy(DB::raw("DATE_FORMAT(facility_slots.slot_date, '%Y-%m')"))
            ->pluck('total', 'month');

        $monthlyUsersRaw = User::query()
            ->where('created_at', '>=', $sixMonthsStart->startOfDay())
            ->select(
                DB::raw("DATE_FORMAT(created_at, '%Y-%m') as month"),
                DB::raw('COUNT(*) as total')
            )
            ->groupBy(DB::raw("DATE_FORMAT(created_at, '%Y-%m')"))
            ->pluck('total', 'month');

        $monthlyTrend = collect(range(5, 0))->map(function (int $offset) use ($monthlyBookingsRaw, $monthlyUsersRaw) {
            $dt = today()->subMonths($offset)->startOfMonth();
            $key = $dt->format('Y-m');
            return [
                'month' => $key,
                'label' => $dt->translatedFormat('M Y'),
                'bookings' => (int) ($monthlyBookingsRaw[$key] ?? 0),
                'new_users' => (int) ($monthlyUsersRaw[$key] ?? 0),
            ];
        })->values();

        return [
            'summary' => [
                'total_users' => $totalUsers,
                'active_users' => $activeUsers,
                'inactive_users' => $inactiveUsers,
                'total_bookings' => $totalBookings,
                'role_counts' => [
                    'user' => (int) ($byRole[UserRole::USER->value] ?? 0),
                    'facilitator' => (int) ($byRole[UserRole::FACILITATOR->value] ?? 0),
                    'admin' => (int) ($byRole[UserRole::ADMIN->value] ?? 0),
                ],
            ],
            'recent_users' => $recentUsers,
            'charts' => [
                'by_status' => $byStatus,
                'by_sport' => $bySport,
                'monthly_trend' => $monthlyTrend,
            ],
        ];
    }

    public function getSummaryReport(
        Carbon $startDate,
        Carbon $endDate,
        ?int $sportId = null,
        ?string $status = null
    ): array {
        $baseQuery = Reservation::query()
            ->join('facility_slots', 'reservations.facility_slot_id', '=', 'facility_slots.id')
            ->whereBetween('facility_slots.slot_date', [$startDate->format('Y-m-d'), $endDate->format('Y-m-d')]);

        if ($sportId) {
            $baseQuery->where('reservations.sport_id', $sportId);
        }

        if ($status) {
            $baseQuery->where('reservations.status', $status);
        }

        $totalBookings = (clone $baseQuery)->count();

        $byStatus = (clone $baseQuery)
            ->select('reservations.status', DB::raw('COUNT(*) as total'))
            ->groupBy('reservations.status')
            ->pluck('total', 'reservations.status');

        $bySport = (clone $baseQuery)
            ->join('sports', 'reservations.sport_id', '=', 'sports.id')
            ->select('sports.id as sport_id', 'sports.name as sport_name', DB::raw('COUNT(*) as total'))
            ->groupBy('sports.id', 'sports.name')
            ->orderByDesc('total')
            ->get();

        $utilization = $this->getUtilizationReport($startDate, $endDate, $sportId);

        return [
            'period' => [
                'start_date' => $startDate->format('Y-m-d'),
                'end_date' => $endDate->format('Y-m-d'),
            ],
            'total_bookings' => $totalBookings,
            'by_status' => $byStatus,
            'by_sport' => $bySport,
            'utilization' => $utilization['summary'],
        ];
    }

    public function getBookingsReport(
        Carbon $startDate,
        Carbon $endDate,
        ?int $sportId = null,
        ?string $status = null
    ): array {
        $query = Reservation::query()
            ->join('facility_slots', 'reservations.facility_slot_id', '=', 'facility_slots.id')
            ->whereBetween('facility_slots.slot_date', [$startDate->format('Y-m-d'), $endDate->format('Y-m-d')]);

        if ($sportId) {
            $query->where('reservations.sport_id', $sportId);
        }

        if ($status) {
            $query->where('reservations.status', $status);
        }

        $dailyTrend = (clone $query)
            ->select(
                'facility_slots.slot_date',
                DB::raw('COUNT(*) as total_bookings'),
                DB::raw("SUM(CASE WHEN reservations.status IN ('confirmed','completed') THEN 1 ELSE 0 END) as confirmed_or_completed"),
                DB::raw("SUM(CASE WHEN reservations.status = 'pending' THEN 1 ELSE 0 END) as pending"),
                DB::raw("SUM(CASE WHEN reservations.status IN ('rejected','cancelled','expired') THEN 1 ELSE 0 END) as released")
            )
            ->groupBy('facility_slots.slot_date')
            ->orderBy('facility_slots.slot_date')
            ->get();

        $monthlyTrend = (clone $query)
            ->select(
                DB::raw("DATE_FORMAT(facility_slots.slot_date, '%Y-%m') as month"),
                DB::raw('COUNT(*) as total_bookings'),
                DB::raw("SUM(CASE WHEN reservations.status IN ('confirmed','completed') THEN 1 ELSE 0 END) as confirmed_or_completed")
            )
            ->groupBy(DB::raw("DATE_FORMAT(facility_slots.slot_date, '%Y-%m')"))
            ->orderBy('month')
            ->get();

        return [
            'period' => [
                'start_date' => $startDate->format('Y-m-d'),
                'end_date' => $endDate->format('Y-m-d'),
            ],
            'daily_trend' => $dailyTrend,
            'monthly_trend' => $monthlyTrend,
        ];
    }

    public function getUtilizationReport(
        Carbon $startDate,
        Carbon $endDate,
        ?int $sportId = null
    ): array {
        $startStr = $startDate->format('Y-m-d');
        $endStr = $endDate->format('Y-m-d');

        $slots = FacilitySlot::whereBetween('slot_date', [$startStr, $endStr])
            ->orderBy('slot_date')
            ->get();

        $occupiedSlotIdsQuery = Reservation::query()
            ->join('facility_slots', 'reservations.facility_slot_id', '=', 'facility_slots.id')
            ->whereBetween('facility_slots.slot_date', [$startStr, $endStr])
            ->whereIn('reservations.status', [
                ReservationStatus::CONFIRMED->value,
                ReservationStatus::COMPLETED->value,
                ReservationStatus::NO_SHOW->value,
            ]);

        if ($sportId) {
            $occupiedSlotIdsQuery->where('reservations.sport_id', $sportId);
        }

        $occupiedSlotIds = $occupiedSlotIdsQuery->pluck('reservations.facility_slot_id')->flip();

        $totalSlots = $slots->count();
        $blockedSlots = $slots->where('status', SlotStatus::BLOCKED)->count();
        $operationalSlots = max(0, $totalSlots - $blockedSlots);
        $occupiedSlots = $slots->filter(fn ($s) => $occupiedSlotIds->has($s->id))->count();
        $utilizationPercent = $operationalSlots > 0
            ? round(($occupiedSlots / $operationalSlots) * 100, 2)
            : 0.0;

        $daily = $slots->groupBy(fn ($s) => $s->slot_date->format('Y-m-d'))
            ->map(function ($daySlots, $date) use ($occupiedSlotIds) {
                $total = $daySlots->count();
                $blocked = $daySlots->where('status', SlotStatus::BLOCKED)->count();
                $operational = max(0, $total - $blocked);
                $occupied = $daySlots->filter(fn ($s) => $occupiedSlotIds->has($s->id))->count();

                return [
                    'date' => $date,
                    'total_slots' => $total,
                    'blocked_slots' => $blocked,
                    'operational_slots' => $operational,
                    'occupied_slots' => $occupied,
                    'utilization_percent' => $operational > 0 ? round(($occupied / $operational) * 100, 2) : 0.0,
                ];
            })
            ->values();

        return [
            'period' => [
                'start_date' => $startStr,
                'end_date' => $endStr,
            ],
            'formula' => self::UTILIZATION_FORMULA,
            'summary' => [
                'total_slots' => $totalSlots,
                'blocked_slots' => $blockedSlots,
                'operational_slots' => $operationalSlots,
                'occupied_slots' => $occupiedSlots,
                'utilization_percent' => $utilizationPercent,
                'formula' => self::UTILIZATION_FORMULA,
            ],
            'daily' => $daily,
        ];
    }
}
