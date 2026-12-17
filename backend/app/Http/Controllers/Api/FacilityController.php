<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Facility\StoreFacilityRequest;
use App\Http\Requests\Facility\SyncFacilitySportsRequest;
use App\Http\Requests\Facility\UpdateFacilityRequest;
use App\Http\Resources\FacilityResource;
use App\Http\Resources\SportResource;
use App\Models\Facility;
use App\Models\OperatingHour;
use App\Models\Sport;
use App\Services\AuditLogService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FacilityController extends Controller
{
    public function __construct(
        private readonly AuditLogService $auditLogService
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Facility::class);

        $query = Facility::with(['sports', 'operatingHours'])->orderBy('id');

        if (! $request->user()->isFacilitator() || $request->boolean('active_only')) {
            $query->where('is_active', true);
        }

        return ApiResponse::success(
            FacilityResource::collection($query->get()),
            'Facilities retrieved.'
        );
    }

    public function show(Facility $facility): JsonResponse
    {
        $this->authorize('view', $facility);

        $facility->load(['sports', 'operatingHours']);

        return ApiResponse::success(
            new FacilityResource($facility),
            'Facility retrieved.'
        );
    }

    public function store(StoreFacilityRequest $request): JsonResponse
    {
        $this->authorize('create', Facility::class);

        $validated = $request->validated();

        $facility = DB::transaction(function () use ($request, $validated) {
            $facility = Facility::create([
                'name' => $validated['name'],
                'location' => $validated['location'] ?? null,
                'description' => $validated['description'] ?? null,
                'is_active' => $validated['is_active'] ?? true,
            ]);

            if (! empty($validated['sport_ids'])) {
                $facility->sports()->sync($validated['sport_ids']);
            }

            // Initialize default 06:00-19:00 operating hours for new facilities
            for ($day = 0; $day <= 6; $day++) {
                OperatingHour::create([
                    'facility_id' => $facility->id,
                    'day_of_week' => $day,
                    'open_time' => '06:00:00',
                    'close_time' => '19:00:00',
                    'is_open' => true,
                ]);
            }

            $this->auditLogService->log($request->user(), 'facility.created', 'Facility', $facility->id, [
                'name' => $facility->name,
            ]);

            return $facility->load(['sports', 'operatingHours']);
        });

        return ApiResponse::success(
            new FacilityResource($facility),
            'Fasilitas berhasil dibuat.',
            201
        );
    }

    public function update(UpdateFacilityRequest $request, Facility $facility): JsonResponse
    {
        $this->authorize('update', $facility);

        $facility->update($request->validated());

        $this->auditLogService->log($request->user(), 'facility.updated', 'Facility', $facility->id, [
            'name' => $facility->name,
            'is_active' => $facility->is_active,
        ]);

        return ApiResponse::success(
            new FacilityResource($facility->fresh(['sports', 'operatingHours'])),
            'Fasilitas berhasil diperbarui.'
        );
    }

    public function sports(): JsonResponse
    {
        $sports = Sport::orderBy('id')->get();

        return ApiResponse::success(
            SportResource::collection($sports),
            'Sports retrieved.'
        );
    }

    public function syncSports(SyncFacilitySportsRequest $request, Facility $facility): JsonResponse
    {
        $this->authorize('manageSports', $facility);

        $sportIds = $request->validated('sport_ids');
        $facility->sports()->sync($sportIds);

        $this->auditLogService->log($request->user(), 'facility.sports_synced', 'Facility', $facility->id, [
            'sport_ids' => $sportIds,
        ]);

        return ApiResponse::success(
            new FacilityResource($facility->fresh(['sports', 'operatingHours'])),
            'Daftar olahraga fasilitas berhasil diperbarui.'
        );
    }
}
