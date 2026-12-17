<?php

namespace App\Http\Controllers\Api;

use App\Enums\ReservationStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\AuditLogResource;
use App\Http\Resources\ReservationStatusHistoryResource;
use App\Models\AuditLog;
use App\Models\ReservationStatusHistory;
use App\Services\ReportService;
use App\Support\ApiResponse;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ReportController extends Controller
{
    public function __construct(
        private readonly ReportService $reportService
    ) {
    }

    public function summary(Request $request): JsonResponse
    {
        [$startDate, $endDate, $sportId, $status] = $this->parseFilters($request);

        return ApiResponse::success(
            $this->reportService->getSummaryReport($startDate, $endDate, $sportId, $status),
            'Summary report retrieved.'
        );
    }

    public function bookings(Request $request): JsonResponse
    {
        [$startDate, $endDate, $sportId, $status] = $this->parseFilters($request);

        return ApiResponse::success(
            $this->reportService->getBookingsReport($startDate, $endDate, $sportId, $status),
            'Bookings report retrieved.'
        );
    }

    public function utilization(Request $request): JsonResponse
    {
        [$startDate, $endDate, $sportId] = $this->parseFilters($request);

        return ApiResponse::success(
            $this->reportService->getUtilizationReport($startDate, $endDate, $sportId),
            'Utilization report retrieved.'
        );
    }

    public function activity(Request $request): JsonResponse
    {
        $user = $request->user();
        $perPage = (int) $request->integer('per_page', 20);
        $perPage = max(1, min(100, $perPage));

        if ($user->isAdmin()) {
            $logs = AuditLog::with('user')
                ->whereIn('entity_type', ['User'])
                ->latest('created_at')
                ->paginate($perPage);

            return ApiResponse::success(
                AuditLogResource::collection($logs->items()),
                'Admin audit logs retrieved.',
                200,
                [
                    'current_page' => $logs->currentPage(),
                    'last_page' => $logs->lastPage(),
                    'per_page' => $logs->perPage(),
                    'total' => $logs->total(),
                ]
            );
        }

        // Facilitator operational status history + audit logs
        $statusHistories = ReservationStatusHistory::with([
            'changer',
            'reservation.sport',
            'reservation.slot',
            'reservation.user',
        ])
            ->latest('created_at')
            ->latest('id')
            ->limit(30)
            ->get()
            ->map(function (ReservationStatusHistory $h) {
                return [
                    'id' => $h->id,
                    'booking_code' => $h->reservation?->booking_code,
                    'reservation_id' => $h->reservation_id,
                    'sport_name' => $h->reservation?->sport?->name,
                    'slot_date' => $h->reservation?->slot?->slot_date?->format('Y-m-d'),
                    'start_time' => $h->reservation?->slot ? substr((string) $h->reservation->slot->start_time, 0, 5) : null,
                    'requester_name' => $h->reservation?->user?->name,
                    'old_status' => $h->old_status?->value,
                    'old_status_label' => $h->old_status?->label(),
                    'new_status' => $h->new_status->value,
                    'new_status_label' => $h->new_status->label(),
                    'notes' => $h->notes,
                    'changed_by' => $h->changer ? [
                        'id' => $h->changer->id,
                        'name' => $h->changer->name,
                        'role' => $h->changer->role?->value,
                    ] : null,
                    'created_at' => $h->created_at?->toIso8601String(),
                ];
            });

        $operationalLogs = AuditLog::with('user')
            ->whereIn('entity_type', ['Reservation', 'Facility', 'FacilitySlot'])
            ->latest('created_at')
            ->paginate($perPage);

        return ApiResponse::success([
            'status_histories' => $statusHistories,
            'audit_logs' => AuditLogResource::collection($operationalLogs->items()),
        ], 'Operational activity retrieved.', 200, [
            'current_page' => $operationalLogs->currentPage(),
            'last_page' => $operationalLogs->lastPage(),
            'per_page' => $operationalLogs->perPage(),
            'total' => $operationalLogs->total(),
        ]);
    }

    private function parseFilters(Request $request): array
    {
        $validated = $request->validate([
            'start_date' => ['nullable', 'date_format:Y-m-d'],
            'end_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'sport_id' => ['nullable', 'integer', 'exists:sports,id'],
            'status' => ['nullable', Rule::in(ReservationStatus::values())],
        ]);

        $startDate = isset($validated['start_date'])
            ? Carbon::parse($validated['start_date'])
            : today()->startOfMonth();

        $endDate = isset($validated['end_date'])
            ? Carbon::parse($validated['end_date'])
            : today()->endOfMonth();

        return [
            $startDate,
            $endDate,
            isset($validated['sport_id']) ? (int) $validated['sport_id'] : null,
            $validated['status'] ?? null,
        ];
    }
}
