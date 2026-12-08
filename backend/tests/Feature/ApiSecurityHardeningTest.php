<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\Applicant;
use App\Models\Examination;
use App\Models\ExaminationResult;
use App\Models\Program;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class ApiSecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthenticated_requests_are_blocked_on_all_protected_endpoints(): void
    {
        $endpoints = [
            ['GET', '/api/auth/me'],
            ['POST', '/api/auth/logout'],
            ['GET', '/api/admin/dashboard/stats'],
            ['GET', '/api/admin/applicants'],
            ['POST', '/api/admin/applicants'],
            ['GET', '/api/admin/examinations'],
            ['POST', '/api/admin/examinations'],
            ['GET', '/api/admin/programs'],
            ['GET', '/api/admin/results'],
            ['POST', '/api/admin/results/import'],
            ['GET', '/api/admin/announcements'],
            ['GET', '/api/admin/audit-logs'],
            ['GET', '/api/admin/users'],
        ];

        foreach ($endpoints as [$method, $uri]) {
            $this->json($method, $uri)
                ->assertUnauthorized()
                ->assertJsonPath('message', 'Unauthenticated.');
        }
    }

    public function test_staff_and_admin_cannot_escalate_privileges(): void
    {
        $staff = User::factory()->staff()->create();
        $admin = User::factory()->admin()->create();
        $applicant = Applicant::factory()->create();
        $exam = Examination::factory()->draft()->create();
        $program = Program::factory()->create();
        $announcement = Announcement::factory()->draft()->create();
        $result = ExaminationResult::factory()->create([
            'applicant_id' => $applicant->id,
            'examination_id' => $exam->id,
        ]);

        // Staff forbidden from admin/super_admin actions
        $this->actingAs($staff, 'sanctum')->deleteJson("/api/admin/applicants/{$applicant->id}")->assertForbidden();
        $this->actingAs($staff, 'sanctum')->postJson('/api/admin/examinations', ['code' => 'X', 'name' => 'X', 'school_year' => '2026-2027', 'exam_date' => '2026-05-01'])->assertForbidden();
        $this->actingAs($staff, 'sanctum')->patchJson("/api/admin/examinations/{$exam->id}/release")->assertForbidden();
        $this->actingAs($staff, 'sanctum')->deleteJson("/api/admin/examinations/{$exam->id}")->assertForbidden();
        $this->actingAs($staff, 'sanctum')->postJson('/api/admin/programs', ['code' => 'X', 'name' => 'X'])->assertForbidden();
        $this->actingAs($staff, 'sanctum')->deleteJson("/api/admin/programs/{$program->id}")->assertForbidden();
        $this->actingAs($staff, 'sanctum')->deleteJson("/api/admin/results/{$result->id}")->assertForbidden();
        $this->actingAs($staff, 'sanctum')->patchJson("/api/admin/announcements/{$announcement->id}/publish")->assertForbidden();
        $this->actingAs($staff, 'sanctum')->getJson('/api/admin/audit-logs')->assertForbidden();
        $this->actingAs($staff, 'sanctum')->getJson('/api/admin/users')->assertForbidden();

        // Admin forbidden from super_admin-only user management
        $this->actingAs($admin, 'sanctum')->getJson('/api/admin/users')->assertForbidden();
        $this->actingAs($admin, 'sanctum')->postJson('/api/admin/users', [
            'name' => 'Rogue',
            'email' => 'rogue@pup.edu.ph',
            'role' => 'super_admin',
            'password' => 'StrongPass123!',
        ])->assertForbidden();
        $this->actingAs($admin, 'sanctum')->patchJson("/api/admin/users/{$staff->id}/toggle-active")->assertForbidden();
        $this->actingAs($admin, 'sanctum')->deleteJson("/api/admin/users/{$staff->id}")->assertForbidden();
    }

    public function test_sql_injection_payloads_are_safely_parameterized(): void
    {
        $admin = User::factory()->admin()->create();
        $exam = Examination::factory()->published()->create();
        $applicant = Applicant::factory()->create([
            'examination_number' => 'PUP-2026-SAFE1',
            'date_of_birth' => '2008-05-05',
        ]);
        ExaminationResult::factory()->passed()->create([
            'applicant_id' => $applicant->id,
            'examination_id' => $exam->id,
        ]);

        // Public verification SQLi attempt
        $this->postJson('/api/results/check', [
            'examination_number' => "' OR '1'='1",
            'date_of_birth' => '2008-05-05',
        ])->assertNotFound();

        // Login SQLi attempt
        $this->postJson('/api/auth/login', [
            'email' => "admin@pup.edu.ph' OR '1'='1",
            'password' => "' OR '1'='1",
        ])->assertUnprocessable();

        // Admin search SQLi attempts do not drop tables or dump unauthorized rows
        $sqli = urlencode("'; DROP TABLE applicants; --");
        $this->actingAs($admin, 'sanctum')
            ->getJson("/api/admin/applicants?search={$sqli}")
            ->assertOk()
            ->assertJsonPath('total', 0);

        $this->actingAs($admin, 'sanctum')
            ->getJson("/api/admin/results?search={$sqli}")
            ->assertOk()
            ->assertJsonPath('total', 0);

        $this->actingAs($admin, 'sanctum')
            ->getJson("/api/admin/audit-logs?search={$sqli}")
            ->assertOk();

        $this->assertDatabaseHas('applicants', ['id' => $applicant->id]);
    }

    public function test_public_verification_and_user_responses_do_not_leak_sensitive_fields(): void
    {
        $superAdmin = User::factory()->superAdmin()->create([
            'email' => 'secadmin@pup.edu.ph',
            'password' => 'SuperSecret123!',
        ]);
        $exam = Examination::factory()->published()->create();
        $applicant = Applicant::factory()->create([
            'examination_number' => 'PUP-2026-PII01',
            'reference_number' => 'REF-PRIVATE-999',
            'email' => 'private.student@example.com',
            'shs_school' => 'Secret High School',
            'date_of_birth' => '2008-04-12',
        ]);
        ExaminationResult::factory()->passed()->create([
            'applicant_id' => $applicant->id,
            'examination_id' => $exam->id,
            'verified_by' => $superAdmin->id,
        ]);

        // Public result response omits email, date_of_birth, shs_school, reference_number, verified_by
        $this->postJson('/api/results/check', [
            'examination_number' => 'PUP-2026-PII01',
            'date_of_birth' => '2008-04-12',
        ])
            ->assertOk()
            ->assertJsonMissingPath('applicant.email')
            ->assertJsonMissingPath('applicant.date_of_birth')
            ->assertJsonMissingPath('applicant.shs_school')
            ->assertJsonMissingPath('applicant.reference_number')
            ->assertJsonMissingPath('result.verified_by');

        // Login returns identical 401 message for nonexistent email vs wrong password (anti-enumeration)
        $unknownEmail = $this->postJson('/api/auth/login', [
            'email' => 'nonexistent@pup.edu.ph',
            'password' => 'anything',
        ])->assertUnauthorized();

        $wrongPassword = $this->postJson('/api/auth/login', [
            'email' => 'secadmin@pup.edu.ph',
            'password' => 'wrong-password',
        ])->assertUnauthorized();

        $this->assertSame($unknownEmail->json('message'), $wrongPassword->json('message'));

        // User listing never leaks password hash or remember_token
        $this->actingAs($superAdmin, 'sanctum')
            ->getJson('/api/admin/users')
            ->assertOk()
            ->assertJsonMissingPath('0.password')
            ->assertJsonMissingPath('0.remember_token');
    }

    public function test_mass_assignment_and_pagination_abuse_are_prevented(): void
    {
        $admin = User::factory()->admin()->create();
        $otherUser = User::factory()->superAdmin()->create();
        $exam = Examination::factory()->published()->create();
        $applicant = Applicant::factory()->create();

        // Attempting to spoof verified_by via payload is ignored; authenticated actor ID is enforced
        $resultResponse = $this->actingAs($admin, 'sanctum')
            ->postJson('/api/admin/results', [
                'applicant_id' => $applicant->id,
                'examination_id' => $exam->id,
                'status' => 'PASSED',
                'verified_by' => $otherUser->id,
            ])
            ->assertCreated();

        $this->assertSame($admin->id, $resultResponse->json('verified_by'));

        // Oversized per_page is clamped to 100 (DoS protection)
        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/admin/applicants?per_page=999999')
            ->assertOk()
            ->assertJsonPath('per_page', 100);

        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/admin/applicants?per_page=0')
            ->assertOk()
            ->assertJsonPath('per_page', 1);
    }

    public function test_non_csv_php_upload_is_rejected_on_csv_import(): void
    {
        $admin = User::factory()->admin()->create();
        $phpFile = UploadedFile::fake()->create('script.php', 10, 'application/x-php');

        $this->actingAs($admin, 'sanctum')
            ->post('/api/admin/results/import', ['file' => $phpFile], ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['file']);
    }

    public function test_security_and_no_store_headers_are_present_including_hsts_over_https(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin, 'sanctum')
            ->withHeaders(['X-Forwarded-Proto' => 'https'])
            ->getJson('/api/admin/dashboard/stats');

        $response
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Content-Security-Policy', "default-src 'none'; frame-ancestors 'none'")
            ->assertHeader('Permissions-Policy', 'geolocation=(), microphone=(), camera=()')
            ->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');

        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
    }

    public function test_type_confusion_array_payloads_return_clean_422(): void
    {
        $this->postJson('/api/auth/login', [
            'email' => ['admin@pup.edu.ph'],
            'password' => ['password'],
        ])->assertUnprocessable();

        $this->postJson('/api/results/check', [
            'examination_number' => ['PUP-2025-00001'],
            'date_of_birth' => ['2007-04-15'],
        ])->assertUnprocessable();
    }
}
