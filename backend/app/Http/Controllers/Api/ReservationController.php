<?php

namespace App\Http\Controllers\Api;

use App\Enums\ReservationStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Booking\CreateReservationRequest;
use App\Http\Requests\Booking\RejectReservationRequest;
use App\Http\Resources\ReservationResource;
use App\Http\Resources\ReservationStatusHistoryResource;
use App\Models\Reservation;
use App\Services\BookingService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ReservationController extends Controller
{
    public function __construct(
        private readonly BookingService $bookingService
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Reservation::class);

        $this->bookingService->finishPastConfirmedReservations();

        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(ReservationStatus::values())],
            'sport_id' => ['nullable', 'integer', 'exists:sports,id'],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d'],
            'sort_by' => ['nullable', Rule::in(['created_at', 'slot_date', 'status'])],
            'sort_dir' => ['nullable', Rule::in(['asc', 'desc'])],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $user = $request->user();

        $query = Reservation::query()
            ->with(['user', 'facility', 'sport', 'slot', 'reviewer'])
            ->join('facility_slots', 'reservations.facility_slot_id', '=', 'facility_slots.id')
            ->select('reservations.*');

        if ($user->isUser()) {
            $query->where('reservations.user_id', $user->id);
        }

        if (! empty($validated['q'])) {
            $term = $validated['q'];
            $query->where(function ($sub) use ($term, $user) {
                $sub->where('reservations.booking_code', 'like', "%{$term}%");
                if ($user->isFacilitator()) {
                    $sub->orWhereHas('user', function ($uq) use ($term) {
                        $uq->where('name', 'like', "%{$term}%")
                            ->orWhere('university_id', 'like', "%{$term}%")
                            ->orWhere('email', 'like', "%{$term}%");
                    });
                }
            });
        }

        if (! empty($validated['status'])) {
            $query->where('reservations.status', $validated['status']);
        }

        if (! empty($validated['sport_id'])) {
            $query->where('reservations.sport_id', $validated['sport_id']);
        }

        if (! empty($validated['date_from'])) {
            $query->whereDate('facility_slots.slot_date', '>=', $validated['date_from']);
        }

        if (! empty($validated['date_to'])) {
            $query->whereDate('facility_slots.slot_date', '<=', $validated['date_to']);
        }

        $sortBy = $validated['sort_by'] ?? 'created_at';
        $sortDir = $validated['sort_dir'] ?? 'desc';

        if ($sortBy === 'slot_date') {
            $query->orderBy('facility_slots.slot_date', $sortDir)
                ->orderBy('facility_slots.start_time', $sortDir);
        } else {
            $query->orderBy("reservations.{$sortBy}", $sortDir);
        }

        $perPage = (int) ($validated['per_page'] ?? 15);
        $paginator = $query->paginate($perPage);

        return ApiResponse::success(
            ReservationResource::collection($paginator->items()),
            'Reservations retrieved.',
            200,
            [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ]
        );
    }

    public function store(CreateReservationRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $reservation = $this->bookingService->createBooking(
            $request->user(),
            (int) $validated['facility_id'],
            (int) $validated['sport_id'],
            (int) $validated['facility_slot_id'],
            $validated['notes'] ?? null
        );

        return ApiResponse::success(
            new ReservationResource($reservation),
            'Pengajuan booking berhasil dibuat dan slot ditahan selama 30 menit.',
            201
        );
    }

    public function show(Reservation $reservation): JsonResponse
    {
        $this->authorize('view', $reservation);

        $this->bookingService->finishPastConfirmedReservations();
        $reservation->refresh();

        $reservation->load(['user', 'facility', 'sport', 'slot', 'reviewer', 'statusHistories.changer']);

        return ApiResponse::success(
            new ReservationResource($reservation),
            'Reservation detail retrieved.'
        );
    }

    public function cancel(Request $request, Reservation $reservation): JsonResponse
    {
        $this->authorize('cancel', $reservation);

        $updated = $this->bookingService->cancelBooking($request->user(), $reservation);

        return ApiResponse::success(
            new ReservationResource($updated),
            'Booking berhasil dibatalkan dan slot telah dilepas.'
        );
    }

    public function approve(Request $request, Reservation $reservation): JsonResponse
    {
        $this->authorize('approve', $reservation);

        $updated = $this->bookingService->approveBooking($request->user(), $reservation);

        return ApiResponse::success(
            new ReservationResource($updated),
            'Booking berhasil disetujui.'
        );
    }

    public function reject(RejectReservationRequest $request, Reservation $reservation): JsonResponse
    {
        $this->authorize('reject', $reservation);

        $updated = $this->bookingService->rejectBooking(
            $request->user(),
            $reservation,
            $request->validated('rejection_reason')
        );

        return ApiResponse::success(
            new ReservationResource($updated),
            'Booking berhasil ditolak dan slot telah dilepas.'
        );
    }

    public function markOutcome(Request $request, Reservation $reservation): JsonResponse
    {
        $this->authorize('markOutcome', $reservation);

        $validated = $request->validate([
            'status' => ['required', Rule::in([ReservationStatus::COMPLETED->value, ReservationStatus::NO_SHOW->value])],
        ]);

        $updated = $this->bookingService->markOutcome(
            $request->user(),
            $reservation,
            ReservationStatus::from($validated['status'])
        );

        return ApiResponse::success(
            new ReservationResource($updated),
            'Status akhir booking berhasil diperbarui.'
        );
    }

    public function history(Reservation $reservation): JsonResponse
    {
        $this->authorize('view', $reservation);

        $histories = $reservation->statusHistories()->with('changer')->get();

        return ApiResponse::success(
            ReservationStatusHistoryResource::collection($histories),
            'Reservation history retrieved.'
        );
    }
}
