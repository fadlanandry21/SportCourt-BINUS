<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\AvailabilityController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\FacilityController;
use App\Http\Controllers\Api\OperatingHourController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\ReservationController;
use App\Http\Controllers\Api\UserController;
use Illuminate\Support\Facades\Route;

// Public / Auth entry points
Route::get('/csrf-cookie', [AuthController::class, 'csrfCookie']);
Route::post('/auth/login', [AuthController::class, 'login'])->middleware('throttle:30,1');
Route::post('/auth/register', [AuthController::class, 'register'])->middleware('throttle:20,1');

// Authenticated & Active Users
Route::middleware(['auth', 'active'])->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::put('/me', [AuthController::class, 'updateProfile']);
    Route::post('/me/avatar', [AuthController::class, 'uploadAvatar']);
    Route::delete('/me/avatar', [AuthController::class, 'deleteAvatar']);
    Route::post('/logout', [AuthController::class, 'logout']);

    // Role Dashboards
    Route::get('/user/dashboard', [DashboardController::class, 'user'])->middleware('role:user');
    Route::get('/facilitator/dashboard', [DashboardController::class, 'facilitator'])->middleware('role:facilitator');
    Route::get('/admin/dashboard', [DashboardController::class, 'admin'])->middleware('role:admin');

    // Sports & Facilities (User + Facilitator read; Facilitator write)
    Route::get('/sports', [FacilityController::class, 'sports'])->middleware('role:user,facilitator');
    Route::get('/facilities', [FacilityController::class, 'index'])->middleware('role:user,facilitator');
    Route::get('/facilities/{facility}', [FacilityController::class, 'show'])->middleware('role:user,facilitator');
    Route::get('/facilities/{facility}/operating-hours', [OperatingHourController::class, 'index'])->middleware('role:user,facilitator');
    Route::get('/availability', [AvailabilityController::class, 'index'])->middleware('role:user,facilitator');

    // Facilitator Facility & Slot Management
    Route::middleware('role:facilitator')->group(function () {
        Route::post('/facilities', [FacilityController::class, 'store']);
        Route::put('/facilities/{facility}', [FacilityController::class, 'update']);
        Route::put('/facilities/{facility}/sports', [FacilityController::class, 'syncSports']);

        Route::put('/facilities/{facility}/operating-hours', [OperatingHourController::class, 'update']);
        Route::get('/operating-hours/preview', [OperatingHourController::class, 'preview']);
        Route::post('/facilities/{facility}/slots/generate', [OperatingHourController::class, 'generateSlots']);

        Route::post('/slots/{slot}/block', [AvailabilityController::class, 'block']);
        Route::delete('/slots/{slot}/block', [AvailabilityController::class, 'unblock']);
    });

    // Reservations (User own + create/cancel; Facilitator view all + approve/reject/outcome)
    Route::get('/reservations', [ReservationController::class, 'index'])->middleware('role:user,facilitator');
    Route::post('/reservations', [ReservationController::class, 'store'])->middleware(['role:user', 'throttle:30,1']);
    Route::get('/reservations/{reservation}', [ReservationController::class, 'show'])->middleware('role:user,facilitator');
    Route::get('/reservations/{reservation}/history', [ReservationController::class, 'history'])->middleware('role:user,facilitator');
    Route::post('/reservations/{reservation}/cancel', [ReservationController::class, 'cancel'])->middleware('role:user');

    Route::middleware('role:facilitator')->group(function () {
        Route::post('/reservations/{reservation}/approve', [ReservationController::class, 'approve']);
        Route::post('/reservations/{reservation}/reject', [ReservationController::class, 'reject']);
        Route::post('/reservations/{reservation}/outcome', [ReservationController::class, 'markOutcome']);
    });

    // Users (Facilitator read-only; Admin read + role/status management)
    Route::get('/users', [UserController::class, 'index'])->middleware('role:facilitator,admin');
    Route::get('/users/{user}', [UserController::class, 'show'])->middleware('role:facilitator,admin');

    Route::middleware('role:admin')->group(function () {
        Route::patch('/users/{user}/role', [UserController::class, 'updateRole']);
        Route::patch('/users/{user}/status', [UserController::class, 'updateStatus']);
    });

    // Reports & Activity
    Route::middleware('role:facilitator')->group(function () {
        Route::get('/reports/summary', [ReportController::class, 'summary']);
        Route::get('/reports/bookings', [ReportController::class, 'bookings']);
        Route::get('/reports/utilization', [ReportController::class, 'utilization']);
    });

    Route::get('/activity', [ReportController::class, 'activity'])->middleware('role:facilitator,admin');
});
