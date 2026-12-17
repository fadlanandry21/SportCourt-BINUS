<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Facility\GenerateSlotsRequest;
use App\Http\Requests\Facility\UpdateOperatingHoursRequest;
use App\Http\Resources\OperatingHourResource;
use App\Models\Facility;
use App\Services\SlotGenerationService;
use App\Support\ApiResponse;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OperatingHourController extends Controller
{
    public function __construct(
        private readonly SlotGenerationService $slotGenerationService
    ) {
    }

    public function index(Facility $facility): JsonResponse
    {
        $this->authorize('view', $facility);

        return ApiResponse::success(
            OperatingHourResource::collection($facility->operatingHours()->get()),
            'Operating hours retrieved.'
        );
    }

    public function update(UpdateOperatingHoursRequest $request, Facility $facility): JsonResponse
    {
        $this->authorize('manageOperatingHours', $facility);

        $hours = $this->slotGenerationService->updateOperatingHours(
            $request->user(),
            $facility,
            $request->validated('hours')
        );

        return ApiResponse::success(
            OperatingHourResource::collection($hours),
            'Jam operasional berhasil diperbarui.'
        );
    }

    public function generateSlots(GenerateSlotsRequest $request, Facility $facility): JsonResponse
    {
        $this->authorize('manageSlots', $facility);

        $result = $this->slotGenerationService->generateForDateRange(
            $facility,
            Carbon::parse($request->validated('start_date')),
            Carbon::parse($request->validated('end_date')),
            $request->user()
        );

        return ApiResponse::success($result, 'Slot berhasil digenerate.');
    }

    public function preview(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'open_time' => ['required', 'date_format:H:i'],
            'close_time' => ['required', 'date_format:H:i', 'after:open_time'],
            'is_open' => ['sometimes', 'boolean'],
        ]);

        $isOpen = $validated['is_open'] ?? true;
        $slots = $isOpen
            ? $this->slotGenerationService->buildHourlyWindows($validated['open_time'], $validated['close_time'])
            : [];

        return ApiResponse::success($slots, 'Slot preview generated.');
    }
}
