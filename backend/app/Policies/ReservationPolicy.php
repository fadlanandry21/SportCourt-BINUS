<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Reservation;
use App\Models\User;

class ReservationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active && $user->hasRole(UserRole::USER, UserRole::FACILITATOR);
    }

    public function view(User $user, Reservation $reservation): bool
    {
        if (! $user->is_active) {
            return false;
        }

        if ($user->isFacilitator()) {
            return true;
        }

        return $user->isUser() && $reservation->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->is_active && $user->isUser();
    }

    public function cancel(User $user, Reservation $reservation): bool
    {
        return $user->is_active
            && $user->isUser()
            && $reservation->user_id === $user->id;
    }

    public function approve(User $user, Reservation $reservation): bool
    {
        return $user->is_active && $user->isFacilitator();
    }

    public function reject(User $user, Reservation $reservation): bool
    {
        return $user->is_active && $user->isFacilitator();
    }

    public function markOutcome(User $user, Reservation $reservation): bool
    {
        return $user->is_active && $user->isFacilitator();
    }
}
