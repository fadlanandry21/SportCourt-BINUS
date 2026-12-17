<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Facility;
use App\Models\User;

class FacilityPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active && $user->hasRole(UserRole::USER, UserRole::FACILITATOR);
    }

    public function view(User $user, Facility $facility): bool
    {
        return $user->is_active && $user->hasRole(UserRole::USER, UserRole::FACILITATOR);
    }

    public function create(User $user): bool
    {
        return $user->is_active && $user->isFacilitator();
    }

    public function update(User $user, Facility $facility): bool
    {
        return $user->is_active && $user->isFacilitator();
    }

    public function manageSports(User $user, Facility $facility): bool
    {
        return $user->is_active && $user->isFacilitator();
    }

    public function manageOperatingHours(User $user, Facility $facility): bool
    {
        return $user->is_active && $user->isFacilitator();
    }

    public function manageSlots(User $user, Facility $facility): bool
    {
        return $user->is_active && $user->isFacilitator();
    }
}
