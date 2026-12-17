<?php

namespace App\Http\Controllers\Api;

use App\Enums\UserRole;
use App\Enums\UserType;
use App\Http\Controllers\Controller;
use App\Http\Requests\User\UpdateUserRoleRequest;
use App\Http\Requests\User\UpdateUserStatusRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\UserAdministrationService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function __construct(
        private readonly UserAdministrationService $userAdministrationService
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', User::class);

        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'role' => ['nullable', Rule::in(UserRole::values())],
            'user_type' => ['nullable', Rule::in(UserType::values())],
            'is_active' => ['nullable', 'boolean'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $query = User::query()->orderBy('id');

        if (! empty($validated['q'])) {
            $term = $validated['q'];
            $query->where(function ($sub) use ($term) {
                $sub->where('name', 'like', "%{$term}%")
                    ->orWhere('email', 'like', "%{$term}%")
                    ->orWhere('university_id', 'like', "%{$term}%");
            });
        }

        if (! empty($validated['role'])) {
            $query->where('role', $validated['role']);
        }

        if (! empty($validated['user_type'])) {
            $query->where('user_type', $validated['user_type']);
        }

        if (array_key_exists('is_active', $validated) && $validated['is_active'] !== null) {
            $query->where('is_active', (bool) $validated['is_active']);
        }

        $paginator = $query->paginate((int) ($validated['per_page'] ?? 15));

        return ApiResponse::success(
            UserResource::collection($paginator->items()),
            'Users retrieved.',
            200,
            [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ]
        );
    }

    public function show(User $user): JsonResponse
    {
        $this->authorize('view', $user);

        return ApiResponse::success(
            new UserResource($user),
            'User detail retrieved.'
        );
    }

    public function updateRole(UpdateUserRoleRequest $request, User $user): JsonResponse
    {
        $this->authorize('updateRole', $user);

        $updated = $this->userAdministrationService->updateRole(
            $request->user(),
            $user,
            UserRole::from($request->validated('role'))
        );

        return ApiResponse::success(
            new UserResource($updated),
            'Role pengguna berhasil diperbarui.'
        );
    }

    public function updateStatus(UpdateUserStatusRequest $request, User $user): JsonResponse
    {
        $this->authorize('updateStatus', $user);

        $updated = $this->userAdministrationService->updateStatus(
            $request->user(),
            $user,
            (bool) $request->validated('is_active')
        );

        return ApiResponse::success(
            new UserResource($updated),
            $updated->is_active ? 'Akun pengguna diaktifkan.' : 'Akun pengguna dinonaktifkan.'
        );
    }
}
