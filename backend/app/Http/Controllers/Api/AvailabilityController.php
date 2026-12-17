<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Facility\BlockSlotRequest;
use App\Models\FacilitySlot;
use App\Services\AvailabilityService;
use App\Services\BookingService;
use App\Support\ApiResponse;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AvailabilityController extends Controller
{
    public function __construct(
        private readonly AvailabilityService $availabilityService,
        private readonly BookingService $bookingService
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'date' => ['required', 'date_format:Y-m-d'],
            'facility_id' => ['nullable', 'integer', 'exists:facilities,id'],
            'sport_id' => ['nullable', 'integer', 'exists:sports,id'],
        ]);

        $availability = $this->availabilityService->getAvailability(
            Carbon::parse($validated['date']),
            isset($validated['facility_id']) ? (int) $validated['facility_id'] : null,
            isset($validated['sport_id']) ? (int) $validated['sport_id'] : null,
            $request->user()
        );

        return ApiResponse::success($availability, 'Availability retrieved.');
    }

    public function block(BlockSlotRequest $request, FacilitySlot $slot): JsonResponse
    {
        $this->authorize('manageSlots', $slot->facility);

        $updatedSlot = $this->bookingService->blockSlot(
            $request->user(),
            $slot,
            $request->validated('reason')
        );

        return ApiResponse::success([
            'id' => $updatedSlot->id,
            'status' => $updatedSlot->status->value,
            'status_label' => $updatedSlot->status->label(),
            'block_reason' => $updatedSlot->block_reason,
            'blocked_at' => $updatedSlot->blocked_at?->toIso8601String(),
        ], 'Slot berhasil diblokir.');
    }

    public function unblock(Request $request, FacilitySlot $slot): JsonResponse
    {
        $this->authorize('manageSlots', $slot->facility);

        $updatedSlot = $this->bookingService->unblockSlot($request->user(), $slot);

        return ApiResponse::success([
            'id' => $updatedSlot->id,
            'status' => $updatedSlot->status->value,
            'status_label' => $updatedSlot->status->label(),
        ], 'Blokir slot berhasil dibatalkan.');
    }
}
