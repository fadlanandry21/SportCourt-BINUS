<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_cannot_access_facilitator_or_admin_endpoints(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->getJson('/api/facilitator/dashboard')->assertStatus(403);
        $this->actingAs($user)->getJson('/api/admin/dashboard')->assertStatus(403);
        $this->actingAs($user)->getJson('/api/users')->assertStatus(403);
        $this->actingAs($user)->getJson('/api/reports/summary')->assertStatus(403);
    }

    public function test_facilitator_can_view_users_but_cannot_modify_role_or_status(): void
    {
        $facilitator = User::factory()->facilitator()->create();
        $target = User::factory()->create();

        $this->actingAs($facilitator)->getJson('/api/users')->assertOk();
        $this->actingAs($facilitator)
            ->patchJson("/api/users/{$target->id}/role", ['role' => 'admin'])
            ->assertStatus(403);
        $this->actingAs($facilitator)
            ->patchJson("/api/users/{$target->id}/status", ['is_active' => false])
            ->assertStatus(403);
    }

    public function test_admin_can_manage_roles_and_cannot_lock_out_last_admin(): void
    {
        $admin = User::factory()->admin()->create();
        $target = User::factory()->create();

        $this->actingAs($admin)->getJson('/api/admin/dashboard')->assertOk();
        // Admin does not access operational facilitator reports or create bookings
        $this->actingAs($admin)->getJson('/api/reports/summary')->assertStatus(403);

        $this->actingAs($admin)
            ->patchJson("/api/users/{$target->id}/role", ['role' => 'facilitator'])
            ->assertOk()
            ->assertJsonPath('data.role', 'facilitator');

        $this->actingAs($admin)
            ->patchJson("/api/users/{$target->id}/status", ['is_active' => false])
            ->assertOk()
            ->assertJsonPath('data.is_active', false);

        // Cannot deactivate or demote the sole active admin
        $this->actingAs($admin)
            ->patchJson("/api/users/{$admin->id}/status", ['is_active' => false])
            ->assertStatus(409);

        $this->actingAs($admin)
            ->patchJson("/api/users/{$admin->id}/role", ['role' => 'user'])
            ->assertStatus(409);

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $admin->id,
            'action' => 'user.role_updated',
            'entity_id' => $target->id,
        ]);
    }
}
