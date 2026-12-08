<?php

namespace Tests\Feature;

use App\Models\Applicant;
use App\Models\Examination;
use App\Models\ExaminationResult;
use App\Models\Program;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class EdgeCasesAndOptimizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_negative_result_lookups_are_cached_and_invalidated_upon_release(): void
    {
        $admin = User::factory()->admin()->create();
        $draftExam = Examination::factory()->draft()->create();
        $applicant = Applicant::factory()->create([
            'examination_number' => 'PUP-2026-NEG01',
            'date_of_birth' => '2008-03-10',
        ]);
        ExaminationResult::factory()->passed()->create([
            'applicant_id' => $applicant->id,
            'examination_id' => $draftExam->id,
            'released_at' => null,
        ]);

        // First lookup caches negative sentinel (404)
        $this->postJson('/api/results/check', [
            'examination_number' => 'PUP-2026-NEG01',
            'date_of_birth' => '2008-03-10',
        ])->assertNotFound();

        // Second lookup hits negative cache with zero DB queries
        DB::enableQueryLog();
        DB::flushQueryLog();

        $this->postJson('/api/results/check', [
            'examination_number' => 'PUP-2026-NEG01',
            'date_of_birth' => '2008-03-10',
        ])->assertNotFound();

        $this->assertCount(0, DB::getQueryLog());
        DB::disableQueryLog();

        // Admin releases examination -> atomic version bump invalidates cached 404 immediately
        $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/admin/examinations/{$draftExam->id}/release")
            ->assertOk();

        $this->postJson('/api/results/check', [
            'examination_number' => 'PUP-2026-NEG01',
            'date_of_birth' => '2008-03-10',
        ])
            ->assertOk()
            ->assertJsonPath('result.status', 'PASSED');
    }

    public function test_csv_import_handles_bom_invalid_calendar_dates_trashed_applicants_and_duplicate_refs(): void
    {
        Storage::fake('local');
        config()->set('pupverify.uploads_disk', 'local');

        $admin = User::factory()->admin()->create();
        $exam = Examination::factory()->published()->create(['code' => 'PUPCET-2026-EDGE']);
        $program = Program::factory()->create(['code' => 'BSCS']);

        // Soft-deleted applicant that collides on examination_number
        $trashed = Applicant::factory()->create(['examination_number' => 'PUP-2026-TRASH1']);
        $trashed->delete();

        // Existing applicant owning REF-DUP-001
        Applicant::factory()->create([
            'examination_number' => 'PUP-2026-OWNER1',
            'reference_number' => 'REF-DUP-001',
        ]);

        // Include UTF-8 BOM on header row
        $bom = "\xEF\xBB\xBF";
        $csv = $bom.implode("\n", [
            'examination_number,examination_id,program_code,status,pupcet_total_score,surname,first_name,date_of_birth,reference_number',
            // Valid row with score boundary 100.00
            "PUP-2026-VALID1,{$exam->id},BSCS,PASSED,100.00,Santos,Ana,2008-02-29,REF-OK-001",
            // Invalid calendar date (Feb 31 should NOT silently roll over to March 3)
            "PUP-2026-BADDATE,{$exam->id},BSCS,PASSED,85.00,Reyes,Ben,2008-02-31,REF-BAD-001",
            // Soft-deleted applicant collision -> clean row error, no SQL 500
            "PUP-2026-TRASH1,{$exam->id},BSCS,PASSED,90.00,Cruz,Dan,2008-05-05,REF-TRASH-001",
            // Duplicate reference_number -> clean row error without rolling back valid rows
            "PUP-2026-DUPREF,{$exam->id},BSCS,PASSED,88.00,Lim,Eva,2008-06-06,REF-DUP-001",
            // Score out of bounds -> clean row error
            "PUP-2026-BADSCORE,{$exam->id},BSCS,PASSED,100.01,Tan,Gio,2008-07-07,REF-SCORE-001",
        ]);

        $file = UploadedFile::fake()->createWithContent('edge-cases.csv', $csv);

        $response = $this->actingAs($admin, 'sanctum')
            ->post('/api/admin/results/import', ['file' => $file], ['Accept' => 'application/json']);

        $response
            ->assertOk()
            ->assertJsonPath('import.status', 'completed_with_errors')
            ->assertJsonPath('import.total_rows', 5)
            ->assertJsonPath('import.imported_count', 1)
            ->assertJsonPath('import.failed_count', 4)
            ->assertJsonCount(4, 'import.errors');

        $this->assertDatabaseHas('applicants', [
            'examination_number' => 'PUP-2026-VALID1',
            'date_of_birth' => '2008-02-29 00:00:00',
        ]);
        $this->assertDatabaseMissing('applicants', ['examination_number' => 'PUP-2026-BADDATE']);
        $this->assertDatabaseMissing('applicants', ['examination_number' => 'PUP-2026-DUPREF']);
        $this->assertNotNull($program->id);
    }

    public function test_csv_import_rejects_header_only_empty_csv(): void
    {
        Storage::fake('local');
        config()->set('pupverify.uploads_disk', 'local');

        $admin = User::factory()->admin()->create();
        $exam = Examination::factory()->published()->create();

        $file = UploadedFile::fake()->createWithContent('empty-rows.csv', "examination_number,status\n\n   \n");

        $this->actingAs($admin, 'sanctum')
            ->post('/api/admin/results/import', [
                'file' => $file,
                'examination_id' => $exam->id,
            ], ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'The CSV file contains no data rows.');
    }

    public function test_audit_log_ignores_malformed_dates_and_escapes_like_wildcards(): void
    {
        $admin = User::factory()->admin()->create();
        Applicant::factory()->create(['examination_number' => 'PUP-2026-REAL1', 'surname' => 'Dela Cruz']);

        // Malformed date_from / date_to should not throw a 500 error
        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/admin/audit-logs?date_from=not-a-date&date_to=2026-99-99')
            ->assertOk();

        // Searching literal "%" should NOT act as a wildcard matching every applicant
        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/admin/applicants?search=%25')
            ->assertOk()
            ->assertJsonPath('total', 0);
    }

    public function test_dashboard_recent_activities_stay_fresh_even_when_aggregates_are_cached(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();

        // Populate dashboard aggregate cache
        $this->actingAs($superAdmin, 'sanctum')
            ->getJson('/api/admin/dashboard/stats')
            ->assertOk()
            ->assertJsonCount(0, 'recent_activities');

        // Perform an audited action that does not touch applicants/results aggregates
        $this->actingAs($superAdmin, 'sanctum')
            ->postJson('/api/admin/users', [
                'name' => 'Fresh Activity User',
                'email' => 'freshactivity@pup.edu.ph',
                'role' => 'staff',
                'password' => 'StrongPass123!',
            ])
            ->assertCreated();

        // Recent activity must show the brand new user creation immediately
        $this->actingAs($superAdmin, 'sanctum')
            ->getJson('/api/admin/dashboard/stats')
            ->assertOk()
            ->assertJsonPath('recent_activities.0.action_type', 'CREATE')
            ->assertJsonPath('recent_activities.0.module_name', 'Users');
    }

    public function test_soft_deleted_user_and_expired_tokens_are_rejected_and_root_is_stateless(): void
    {
        $user = User::factory()->admin()->create([
            'email' => 'deletedadmin@pup.edu.ph',
            'password' => 'password123',
        ]);

        // Expired token is rejected
        $expiredToken = $user->createToken('expired', ['*'], now()->subMinute())->plainTextToken;
        $this->withToken($expiredToken)
            ->getJson('/api/auth/me')
            ->assertUnauthorized();

        // Soft-deleted user cannot log in
        $user->delete();
        $this->postJson('/api/auth/login', [
            'email' => 'deletedadmin@pup.edu.ph',
            'password' => 'password123',
        ])->assertUnauthorized();

        // Root route returns stateless 200 JSON (Railway healthcheck safe)
        $this->getJson('/')
            ->assertOk()
            ->assertJsonPath('status', 'ok');
    }

    public function test_result_score_boundaries_are_enforced(): void
    {
        $admin = User::factory()->admin()->create();
        $exam = Examination::factory()->published()->create();
        $applicant1 = Applicant::factory()->create();
        $applicant2 = Applicant::factory()->create();

        // Valid boundaries: 0 and 100
        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/admin/results', [
                'applicant_id' => $applicant1->id,
                'examination_id' => $exam->id,
                'status' => 'FAILED',
                'pupcet_total_score' => 0,
            ])
            ->assertCreated()
            ->assertJsonPath('pupcet_total_score', 0);

        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/admin/results', [
                'applicant_id' => $applicant2->id,
                'examination_id' => $exam->id,
                'status' => 'PASSED',
                'pupcet_total_score' => 100,
            ])
            ->assertCreated()
            ->assertJsonPath('pupcet_total_score', 100);

        // Out of range: -0.01 and 100.01
        $applicant3 = Applicant::factory()->create();
        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/admin/results', [
                'applicant_id' => $applicant3->id,
                'examination_id' => $exam->id,
                'status' => 'PASSED',
                'pupcet_total_score' => 100.01,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['pupcet_total_score']);
    }
}
