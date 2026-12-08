<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthAndRbacTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_login_fetch_profile_and_logout(): void
    {
        $admin = User::factory()->superAdmin()->create([
            'email' => 'superadmin@pup.edu.ph',
            'password' => 'secret-pass-123',
        ]);

        $loginResponse = $this->postJson('/api/auth/login', [
            'email' => 'superadmin@pup.edu.ph',
            'password' => 'secret-pass-123',
        ]);

        $loginResponse
            ->assertOk()
            ->assertJsonStructure([
                'token',
                'user' => ['id', 'name', 'email', 'role', 'is_active', 'last_login_at'],
            ])
            ->assertJsonPath('user.email', 'superadmin@pup.edu.ph')
            ->assertJsonPath('user.role', 'super_admin');

        $this->assertNotNull($admin->fresh()->last_login_at);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $admin->id,
            'log_category' => 'AUTH',
            'action_type' => 'LOGIN',
        ]);

        $token = $loginResponse->json('token');

        $this->withToken($token)
            ->getJson('/api/auth/me')
            ->assertOk()
            ->assertJsonPath('user.id', $admin->id);

        $this->withToken($token)
            ->postJson('/api/auth/logout')
            ->assertOk()
            ->assertJsonPath('message', 'Logged out successfully.');

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $admin->id,
            'log_category' => 'AUTH',
            'action_type' => 'LOGOUT',
        ]);

        // Clear auth guard cache so next request re-authenticates via bearer token
        $this->app['auth']->forgetGuards();

        $this->withToken($token)
            ->getJson('/api/auth/me')
            ->assertUnauthorized()
            ->assertJsonPath('message', 'Unauthenticated.');
    }

    public function test_invalid_credentials_return_401_and_record_audit_log(): void
    {
        User::factory()->admin()->create([
            'email' => 'admissions@pup.edu.ph',
            'password' => 'correct-password',
        ]);

        $this->postJson('/api/auth/login', [
            'email' => 'admissions@pup.edu.ph',
            'password' => 'wrong-password',
        ])
            ->assertUnauthorized()
            ->assertJsonPath('message', 'Invalid email or password.');

        $this->assertDatabaseHas('audit_logs', [
            'username' => 'admissions@pup.edu.ph',
            'log_category' => 'AUTH',
            'action_type' => 'LOGIN_FAILED',
        ]);
    }

    public function test_inactive_user_cannot_login_or_use_existing_token(): void
    {
        $inactive = User::factory()->staff()->inactive()->create([
            'email' => 'inactive@pup.edu.ph',
            'password' => 'password123',
        ]);

        $this->postJson('/api/auth/login', [
            'email' => 'inactive@pup.edu.ph',
            'password' => 'password123',
        ])->assertForbidden();

        // Simulate user deactivated after token issuance
        $activeUser = User::factory()->staff()->create();
        $token = $activeUser->createToken('portal')->plainTextToken;
        $activeUser->forceFill(['is_active' => false])->save();

        $this->withToken($token)
            ->getJson('/api/admin/dashboard/stats')
            ->assertForbidden();

        $this->assertDatabaseCount('personal_access_tokens', 0);
        $this->assertNotNull($inactive->id);
    }

    public function test_rbac_enforces_super_admin_only_user_management(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();
        $admin = User::factory()->admin()->create();
        $staff = User::factory()->staff()->create();

        // Staff and admin cannot manage users
        $this->actingAs($staff, 'sanctum')
            ->getJson('/api/admin/users')
            ->assertForbidden();

        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/admin/users')
            ->assertForbidden();

        // Super admin can create, toggle active, and delete another user
        $createResponse = $this->actingAs($superAdmin, 'sanctum')
            ->postJson('/api/admin/users', [
                'name' => 'New Records Officer',
                'email' => 'newofficer@pup.edu.ph',
                'role' => 'staff',
                'password' => 'StrongPass123!',
            ]);

        $createResponse
            ->assertCreated()
            ->assertJsonPath('email', 'newofficer@pup.edu.ph')
            ->assertJsonPath('role', 'staff')
            ->assertJsonPath('is_active', true);

        $newUserId = $createResponse->json('id');

        $this->actingAs($superAdmin, 'sanctum')
            ->patchJson("/api/admin/users/{$newUserId}/toggle-active")
            ->assertOk()
            ->assertJsonPath('is_active', false);

        // Super admin cannot deactivate or delete themselves
        $this->actingAs($superAdmin, 'sanctum')
            ->patchJson("/api/admin/users/{$superAdmin->id}/toggle-active")
            ->assertUnprocessable();

        $this->actingAs($superAdmin, 'sanctum')
            ->deleteJson("/api/admin/users/{$superAdmin->id}")
            ->assertUnprocessable();

        $this->actingAs($superAdmin, 'sanctum')
            ->deleteJson("/api/admin/users/{$newUserId}")
            ->assertOk();

        $this->assertSoftDeleted('users', ['id' => $newUserId]);
    }
}
