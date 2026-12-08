<?php

namespace Tests\Feature;

use App\Models\Applicant;
use App\Models\Examination;
use App\Models\ExaminationResult;
use App\Models\Program;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PublicResultVerificationAndCachingTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_can_verify_published_result_case_insensitively(): void
    {
        $program = Program::factory()->create([
            'code' => 'BSCS',
            'name' => 'Bachelor of Science in Computer Science',
            'college' => 'College of Computer and Information Sciences',
            'campus' => 'Sta. Mesa',
        ]);
        $exam = Examination::factory()->published()->create([
            'name' => 'PUPCET AY 2025-2026 (Batch A)',
            'exam_date' => '2025-02-16',
            'school_year' => '2025-2026',
        ]);
        $applicant = Applicant::factory()->create([
            'examination_number' => 'PUP-2025-00001',
            'first_name' => 'Juan',
            'middle_name' => 'Santos',
            'surname' => 'Dela Cruz',
            'date_of_birth' => '2007-04-15',
        ]);
        ExaminationResult::factory()->create([
            'applicant_id' => $applicant->id,
            'examination_id' => $exam->id,
            'program_id' => $program->id,
            'status' => ExaminationResult::STATUS_PASSED,
            'pupcet_total_score' => 82.50,
            'remarks' => null,
        ]);

        $this->postJson('/api/results/check', [
            'examination_number' => '  pup-2025-00001 ',
            'date_of_birth' => '2007-04-15',
        ])
            ->assertOk()
            ->assertJsonPath('applicant.full_name', 'Juan Santos Dela Cruz')
            ->assertJsonPath('applicant.examination_number', 'PUP-2025-00001')
            ->assertJsonPath('result.status', 'PASSED')
            ->assertJsonPath('result.pupcet_total_score', 82.5)
            ->assertJsonPath('examination.name', 'PUPCET AY 2025-2026 (Batch A)')
            ->assertJsonPath('examination.exam_date', '2025-02-16')
            ->assertJsonPath('examination.school_year', '2025-2026')
            ->assertJsonPath('program.code', 'BSCS')
            ->assertJsonPath('program.campus', 'Sta. Mesa');
    }

    public function test_unreleased_or_mismatched_records_return_uniform_404(): void
    {
        $draftExam = Examination::factory()->draft()->create();
        $futureExam = Examination::factory()->create([
            'status' => 'published',
            'results_release_at' => now()->addDays(2),
        ]);

        $draftApplicant = Applicant::factory()->create([
            'examination_number' => 'PUP-2026-DRAFT1',
            'date_of_birth' => '2008-01-01',
        ]);
        ExaminationResult::factory()->passed()->create([
            'applicant_id' => $draftApplicant->id,
            'examination_id' => $draftExam->id,
        ]);

        $futureApplicant = Applicant::factory()->create([
            'examination_number' => 'PUP-2026-FUTURE1',
            'date_of_birth' => '2008-02-02',
        ]);
        ExaminationResult::factory()->passed()->create([
            'applicant_id' => $futureApplicant->id,
            'examination_id' => $futureExam->id,
        ]);

        $expectedMessage = 'No record found. Please verify your examination number and date of birth.';

        // Draft exam result is hidden
        $this->postJson('/api/results/check', [
            'examination_number' => 'PUP-2026-DRAFT1',
            'date_of_birth' => '2008-01-01',
        ])
            ->assertNotFound()
            ->assertJsonPath('message', $expectedMessage);

        // Future release date result is hidden
        $this->postJson('/api/results/check', [
            'examination_number' => 'PUP-2026-FUTURE1',
            'date_of_birth' => '2008-02-02',
        ])
            ->assertNotFound()
            ->assertJsonPath('message', $expectedMessage);

        // Wrong DOB returns exact same message (prevents enumeration)
        $this->postJson('/api/results/check', [
            'examination_number' => 'PUP-2026-DRAFT1',
            'date_of_birth' => '2000-01-01',
        ])
            ->assertNotFound()
            ->assertJsonPath('message', $expectedMessage);
    }

    public function test_result_verification_uses_cache_and_invalidates_on_admin_update(): void
    {
        $admin = User::factory()->admin()->create();
        $exam = Examination::factory()->published()->create();
        $applicant = Applicant::factory()->create([
            'examination_number' => 'PUP-2026-CACHE1',
            'date_of_birth' => '2008-04-04',
        ]);
        $result = ExaminationResult::factory()->pending()->create([
            'applicant_id' => $applicant->id,
            'examination_id' => $exam->id,
        ]);

        // First call populates cache
        $this->postJson('/api/results/check', [
            'examination_number' => 'PUP-2026-CACHE1',
            'date_of_birth' => '2008-04-04',
        ])
            ->assertOk()
            ->assertJsonPath('result.status', 'PENDING');

        // Second call should hit cache with zero DB queries
        DB::enableQueryLog();
        DB::flushQueryLog();

        $this->postJson('/api/results/check', [
            'examination_number' => 'PUP-2026-CACHE1',
            'date_of_birth' => '2008-04-04',
        ])
            ->assertOk()
            ->assertJsonPath('result.status', 'PENDING');

        $this->assertCount(0, DB::getQueryLog());
        DB::disableQueryLog();

        // Admin updates result -> cache is invalidated immediately
        $this->actingAs($admin, 'sanctum')
            ->putJson("/api/admin/results/{$result->id}", [
                'status' => 'PASSED',
                'pupcet_total_score' => 93.00,
            ])
            ->assertOk();

        $this->postJson('/api/results/check', [
            'examination_number' => 'PUP-2026-CACHE1',
            'date_of_birth' => '2008-04-04',
        ])
            ->assertOk()
            ->assertJsonPath('result.status', 'PASSED')
            ->assertJsonPath('result.pupcet_total_score', 93);
    }
}
