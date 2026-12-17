<?php

namespace App\Providers;

use App\Models\Facility;
use App\Models\Reservation;
use App\Models\User;
use App\Policies\FacilityPolicy;
use App\Policies\ReservationPolicy;
use App\Policies\UserPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Gate::policy(Reservation::class, ReservationPolicy::class);
        Gate::policy(Facility::class, FacilityPolicy::class);
        Gate::policy(User::class, UserPolicy::class);
    }
}
