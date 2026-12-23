<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\FacilityResource;
use App\Http\Resources\ReservationResource;
use App\Http\Resources\UserResource;
use App\Services\ReportService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __construct(
        private readonly ReportService $reportService
    ) {
    }

    public function user(Request $request): JsonResponse
    {
        $data = $this->reportService->getUserDashboard($request->user());

        return ApiResponse::success([
            'summary' => $data['summary'],
            'next_booking' => $data['next_booking'] ? new ReservationResource($data['next_booking']) : null,
            'recent_bookings' => ReservationResource::collection($data['recent_bookings']),
            'facility' => $data['facility'] ? new FacilityResource($data['facility']) : null,
            'charts' => $data['charts'],
        ], 'User dashboard retrieved.');
    }

    public function facilitator(): JsonResponse
    {
        $data = $this->reportService->getFacilitatorDashboard();

        return ApiResponse::success([
            'summary' => $data['summary'],
            'latest_pending' => ReservationResource::collection($data['latest_pending']),
            'today_schedule' => $data['today_schedule'],
            'facility' => $data['facility'] ? new FacilityResource($data['facility']) : null,
            'charts' => $data['charts'],
        ], 'Facilitator dashboard retrieved.');
    }

    public function admin(): JsonResponse
    {
        $data = $this->reportService->getAdminDashboard();

        return ApiResponse::success([
            'summary' => $data['summary'],
            'recent_users' => UserResource::collection($data['recent_users']),
            'charts' => $data['charts'],
        ], 'Admin dashboard retrieved.');
    }
}
