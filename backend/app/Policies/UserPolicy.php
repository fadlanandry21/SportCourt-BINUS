<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\User;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active && $user->hasRole(UserRole::FACILITATOR, UserRole::ADMIN);
    }

    public function view(User $user, User $target): bool
    {
        if (! $user->is_active) {
            return false;
        }

        if ($user->hasRole(UserRole::FACILITATOR, UserRole::ADMIN)) {
            return true;
        }

        return $user->id === $target->id;
    }

    public function updateRole(User $user, User $target): bool
    {
        return $user->is_active && $user->isAdmin();
    }

    public function updateStatus(User $user, User $target): bool
    {
        return $user->is_active && $user->isAdmin();
    }
}
