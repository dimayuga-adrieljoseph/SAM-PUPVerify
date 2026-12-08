<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuditLogRateLimitingAndHealthTest extends TestCase
{
    use RefreshDatabase;

    public function test_audit_logs_can_be_filtered_and_never_expose_passwords(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();
        $admin = User::factory()->admin()->create();

        // Trigger a user creation audit log
        $this->actingAs($superAdmin, 'sanctum')
            ->postJson('/api/admin/users', [
                'name' => 'Audit Target',
                'email' => 'audittarget@pup.edu.ph',
                'role' => 'staff',
                'password' => 'TopSecret999!',
            ])
            ->assertCreated();

        $log = AuditLog::where('action_type', 'CREATE')
            ->where('module_name', 'Users')
            ->firstOrFail();

        $serializedNewValues = json_encode($log->new_values);
        $this->assertStringNotContainsString('TopSecret999!', (string) $serializedNewValues);

        // Filter audit logs by action_type and module_name
        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/admin/audit-logs?action_type=CREATE&module_name=Users&search=audittarget@pup.edu.ph')
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonPath('data.0.id', $log->id);
    }

    public function test_public_results_check_is_rate_limited(): void
    {
        config()->set('pupverify.rate_limits.results_check_per_exam_no', 2);
        config()->set('pupverify.rate_limits.results_check_per_ip', 10);

        $payload = [
            'examination_number' => 'PUP-2026-RATE1',
            'date_of_birth' => '2008-01-01',
        ];

        $this->postJson('/api/results/check', $payload)->assertNotFound();
        $this->postJson('/api/results/check', $payload)->assertNotFound();

        $this->postJson('/api/results/check', $payload)
            ->assertStatus(429)
            ->assertHeader('Retry-After')
            ->assertJsonPath('message', 'Too many requests. Please try again later.');
    }

    public function test_auth_login_is_rate_limited(): void
    {
        config()->set('pupverify.rate_limits.auth_login_per_email', 2);
        config()->set('pupverify.rate_limits.auth_login_per_ip', 10);

        $payload = [
            'email' => 'brute@pup.edu.ph',
            'password' => 'wrong-password',
        ];

        $this->postJson('/api/auth/login', $payload)->assertUnauthorized();
        $this->postJson('/api/auth/login', $payload)->assertUnauthorized();

        $this->postJson('/api/auth/login', $payload)
            ->assertStatus(429)
            ->assertHeader('Retry-After');
    }

    public function test_ping_and_health_endpoints_return_ha_metadata_and_security_headers(): void
    {
        config()->set('pupverify.instance_id', 'pupverify-app-01');
        config()->set('pupverify.version', '1.2.3');

        $this->getJson('/api/ping')
            ->assertOk()
            ->assertHeader('X-Served-By', 'pupverify-app-01')
            ->assertHeader('X-App-Version', '1.2.3')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertJsonPath('status', 'ok')
            ->assertJsonPath('server', 'pupverify-app-01')
            ->assertJsonPath('version', '1.2.3');

        $this->getJson('/api/health')
            ->assertOk()
            ->assertJsonPath('status', 'ok')
            ->assertJsonPath('server', 'pupverify-app-01')
            ->assertJsonPath('version', '1.2.3')
            ->assertJsonPath('checks.database.status', 'ok')
            ->assertJsonPath('checks.cache.status', 'ok');
    }

    public function test_database_seeder_is_idempotent_and_supports_readme_demo_credentials(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        // README admin demo login works
        $this->postJson('/api/auth/login', [
            'email' => 'superadmin@pup.edu.ph',
            'password' => 'password',
        ])
            ->assertOk()
            ->assertJsonPath('user.role', 'super_admin');

        // README public demo applicant works
        $this->postJson('/api/results/check', [
            'examination_number' => 'PUP-2025-00001',
            'date_of_birth' => '2007-04-15',
        ])
            ->assertOk()
            ->assertJsonPath('result.status', 'PASSED')
            ->assertJsonPath('program.code', 'BSCS');
    }

    public function test_redis_connections_are_properly_configured_for_ha(): void
    {
        $this->assertContains(config('database.redis.client'), ['predis', 'phpredis']);
        $this->assertArrayHasKey('default', config('database.redis'));
        $this->assertArrayHasKey('cache', config('database.redis'));
        $this->assertArrayHasKey('session', config('database.redis'));
        $this->assertSame('1', (string) config('database.redis.cache.database'));
        $this->assertSame('2', (string) config('database.redis.session.database'));
    }
}
