<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthenticated_request_to_me_returns_401(): void
    {
        $this->getJson('/api/me')->assertStatus(401);
    }

    public function test_register_requires_binus_ac_id_email_and_forces_user_role(): void
    {
        $this->postJson('/api/auth/register', [
            'name' => 'Outside User',
            'email' => 'outsider@gmail.com',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ])->assertStatus(422);

        $this->postJson('/api/auth/register', [
            'name' => 'Budi Binusian',
            'email' => 'Budi.Binus@binus.ac.id',
            'university_id' => '2602999888',
            'user_type' => 'student',
            'role' => 'admin', // Spoofing role must be ignored
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ])
            ->assertStatus(201)
            ->assertJsonPath('data.email', 'budi.binus@binus.ac.id')
            ->assertJsonPath('data.role', UserRole::USER->value);

        $this->getJson('/api/me')
            ->assertOk()
            ->assertJsonPath('data.email', 'budi.binus@binus.ac.id');
    }

    public function test_login_and_logout_flow_with_binus_email_and_password(): void
    {
        User::factory()->create([
            'email' => 'mahasiswa@binus.ac.id',
            'password' => 'rahasia123',
        ]);

        // Non-binus email rejected
        $this->postJson('/api/auth/login', [
            'email' => 'mahasiswa@yahoo.com',
            'password' => 'rahasia123',
        ])->assertStatus(422);

        // Wrong password rejected
        $this->postJson('/api/auth/login', [
            'email' => 'mahasiswa@binus.ac.id',
            'password' => 'wrongpass',
        ])->assertStatus(422);

        // Valid credentials succeed
        $this->postJson('/api/auth/login', [
            'email' => 'mahasiswa@binus.ac.id',
            'password' => 'rahasia123',
        ])
            ->assertOk()
            ->assertJsonPath('data.email', 'mahasiswa@binus.ac.id')
            ->assertJsonPath('data.role', 'user');

        $this->postJson('/api/logout')->assertOk();
        $this->getJson('/api/me')->assertStatus(401);
    }

    public function test_seeded_facilitator_and_admin_accounts_can_login(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->postJson('/api/auth/login', [
            'email' => 'facilitator@binus.ac.id',
            'password' => 'facilitator123',
        ])
            ->assertOk()
            ->assertJsonPath('data.role', 'facilitator');

        $this->postJson('/api/logout')->assertOk();

        $this->postJson('/api/auth/login', [
            'email' => 'admin@binus.ac.id',
            'password' => 'admin123',
        ])
            ->assertOk()
            ->assertJsonPath('data.role', 'admin');
    }

    public function test_inactive_user_cannot_login_or_access_api(): void
    {
        $inactive = User::factory()->inactive()->create([
            'email' => 'nonaktif@binus.ac.id',
            'password' => 'secret123',
        ]);

        $this->postJson('/api/auth/login', [
            'email' => 'nonaktif@binus.ac.id',
            'password' => 'secret123',
        ])->assertStatus(403);

        $this->actingAs($inactive)
            ->getJson('/api/me')
            ->assertStatus(403);
    }

    public function test_authenticated_user_can_update_profile_and_upload_avatar(): void
    {
        Storage::fake('public');
        $user = User::factory()->create([
            'name' => 'Nama Lama',
            'email' => 'profil@binus.ac.id',
        ]);

        $this->actingAs($user)
            ->putJson('/api/me', [
                'name' => 'Nama Baru',
                'university_id' => '2602111222',
                'user_type' => 'student',
                'phone' => '08123456789',
            ])
            ->assertOk()
            ->assertJsonPath('data.name', 'Nama Baru')
            ->assertJsonPath('data.phone', '08123456789');

        $file = UploadedFile::fake()->image('avatar.png', 200, 200);

        $this->actingAs($user)
            ->postJson('/api/me/avatar', ['avatar' => $file])
            ->assertOk()
            ->assertJsonStructure(['data' => ['avatar_url']]);

        $this->assertNotNull($user->fresh()->avatar_path);
        Storage::disk('public')->assertExists($user->fresh()->avatar_path);
    }
}
