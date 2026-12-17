<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Exceptions\DomainConflictException;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class UserAdministrationService
{
    public function __construct(
        private readonly AuditLogService $auditLogService
    ) {
    }

    public function updateRole(User $admin, User $target, UserRole $newRole): User
    {
        return DB::transaction(function () use ($admin, $target, $newRole) {
            $locked = User::where('id', $target->id)->lockForUpdate()->firstOrFail();
            $oldRole = $locked->role;

            if ($oldRole === UserRole::ADMIN && $newRole !== UserRole::ADMIN && $locked->is_active) {
                $otherActiveAdmins = User::where('role', UserRole::ADMIN)
                    ->where('is_active', true)
                    ->where('id', '!=', $locked->id)
                    ->lockForUpdate()
                    ->count();

                if ($otherActiveAdmins === 0) {
                    throw new DomainConflictException('Tidak dapat mengubah role Admin terakhir yang aktif.');
                }
            }

            $locked->update(['role' => $newRole]);

            $this->auditLogService->log($admin, 'user.role_updated', 'User', $locked->id, [
                'old_role' => $oldRole->value,
                'new_role' => $newRole->value,
                'target_email' => $locked->email,
            ]);

            return $locked->fresh();
        });
    }

    public function updateStatus(User $admin, User $target, bool $isActive): User
    {
        return DB::transaction(function () use ($admin, $target, $isActive) {
            $locked = User::where('id', $target->id)->lockForUpdate()->firstOrFail();
            $oldStatus = $locked->is_active;

            if (! $isActive && $locked->role === UserRole::ADMIN && $locked->is_active) {
                $otherActiveAdmins = User::where('role', UserRole::ADMIN)
                    ->where('is_active', true)
                    ->where('id', '!=', $locked->id)
                    ->lockForUpdate()
                    ->count();

                if ($otherActiveAdmins === 0) {
                    throw new DomainConflictException('Tidak dapat menonaktifkan Admin terakhir yang aktif.');
                }
            }

            $locked->update(['is_active' => $isActive]);

            $this->auditLogService->log($admin, 'user.status_updated', 'User', $locked->id, [
                'old_is_active' => $oldStatus,
                'new_is_active' => $isActive,
                'target_email' => $locked->email,
            ]);

            return $locked->fresh();
        });
    }
}
