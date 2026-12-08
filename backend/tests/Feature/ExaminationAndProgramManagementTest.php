<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\Applicant;
use App\Models\Examination;
use App\Models\ExaminationResult;
use App\Models\Program;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExaminationAndProgramManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_crud_examinations_and_release_results(): void
    {
        $admin = User::factory()->admin()->create();
        $program = Program::factory()->create(['code' => 'BSCS']);

        $createResponse = $this->actingAs($admin, 'sanctum')
            ->postJson('/api/admin/examinations', [
                'code' => 'PUPCET-2026-B2',
                'name' => 'PUPCET Academic Year 2026-2027 (Batch 2)',
                'school_year' => '2026-2027',
                'batch_number' => 'Batch 2',
                'exam_date' => '2026-04-12',
                'status' => 'draft',
            ]);

        $createResponse
            ->assertCreated()
            ->assertJsonPath('code', 'PUPCET-2026-B2')
            ->assertJsonPath('status', 'draft');

        $examId = $createResponse->json('id');

        $passedApplicant = Applicant::factory()->create();
        $pendingApplicant = Applicant::factory()->create();

        ExaminationResult::factory()->create([
            'applicant_id' => $passedApplicant->id,
            'examination_id' => $examId,
            'program_id' => $program->id,
            'status' => ExaminationResult::STATUS_PASSED,
            'released_at' => null,
        ]);
        ExaminationResult::factory()->pending()->create([
            'applicant_id' => $pendingApplicant->id,
            'examination_id' => $examId,
        ]);

        // Release examination results
        $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/admin/examinations/{$examId}/release")
            ->assertOk()
            ->assertJsonPath('released_results_count', 1)
            ->assertJsonPath('examination.status', 'published');

        $this->assertDatabaseHas('audit_logs', [
            'log_category' => 'RESULTS',
            'action_type' => 'RESULTS_RELEASE',
            'auditable_id' => $examId,
        ]);

        // List examinations returns array
        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/admin/examinations')
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.results_count', 2);

        // Delete examination
        $this->actingAs($admin, 'sanctum')
            ->deleteJson("/api/admin/examinations/{$examId}")
            ->assertOk();

        $this->assertSoftDeleted('examinations', ['id' => $examId]);
    }

    public function test_announcements_publish_unpublish_and_public_visibility(): void
    {
        $admin = User::factory()->admin()->create();

        Announcement::factory()->expired()->create(['title' => 'Expired Notice']);

        $createResponse = $this->actingAs($admin, 'sanctum')
            ->postJson('/api/admin/announcements', [
                'title' => 'PUPCET 2026 Results Schedule',
                'content' => 'Official release details.',
                'category' => 'results',
                'is_pinned' => true,
            ]);

        $createResponse
            ->assertCreated()
            ->assertJsonPath('is_published', false)
            ->assertJsonPath('slug', 'pupcet-2026-results-schedule');

        $announcementId = $createResponse->json('id');

        // Draft and expired announcements are hidden from public feed
        $this->getJson('/api/announcements')
            ->assertOk()
            ->assertJsonCount(0);

        // Publish makes it publicly visible immediately (invalidating cache)
        $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/admin/announcements/{$announcementId}/publish")
            ->assertOk()
            ->assertJsonPath('is_published', true);

        $this->getJson('/api/announcements')
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.slug', 'pupcet-2026-results-schedule');

        $this->getJson('/api/announcements/pupcet-2026-results-schedule')
            ->assertOk()
            ->assertJsonPath('title', 'PUPCET 2026 Results Schedule');

        // Unpublish removes it from public feed
        $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/admin/announcements/{$announcementId}/unpublish")
            ->assertOk()
            ->assertJsonPath('is_published', false);

        $this->getJson('/api/announcements')
            ->assertOk()
            ->assertJsonCount(0);
    }

    public function test_dashboard_stats_returns_accurate_aggregated_counts(): void
    {
        $admin = User::factory()->admin()->create();
        $exam = Examination::factory()->published()->create();
        $program = Program::factory()->create();

        ExaminationResult::factory()->count(3)->passed()->create([
            'examination_id' => $exam->id,
            'program_id' => $program->id,
        ]);
        ExaminationResult::factory()->count(2)->failed()->create(['examination_id' => $exam->id]);
        ExaminationResult::factory()->count(1)->pending()->create(['examination_id' => $exam->id]);
        ExaminationResult::factory()->count(1)->onHold()->create(['examination_id' => $exam->id]);

        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/admin/dashboard/stats')
            ->assertOk()
            ->assertJsonPath('total_applicants', 7)
            ->assertJsonPath('total_examinations', 1)
            ->assertJsonPath('passed_count', 3)
            ->assertJsonPath('failed_count', 2)
            ->assertJsonPath('pending_count', 1)
            ->assertJsonPath('on_hold_count', 1)
            ->assertJsonStructure([
                'results_by_status' => [
                    '*' => ['status', 'count'],
                ],
                'recent_activities',
            ]);
    }

    public function test_admin_can_crud_programs_and_public_endpoint_returns_only_active(): void
    {
        $admin = User::factory()->admin()->create();
        Program::factory()->inactive()->create(['code' => 'INACT']);

        $createResponse = $this->actingAs($admin, 'sanctum')
            ->postJson('/api/admin/programs', [
                'code' => 'BSIT',
                'name' => 'Bachelor of Science in Information Technology',
                'college' => 'College of Computer and Information Sciences',
                'campus' => 'Sta. Mesa',
                'pupcet_cutoff' => 88.00,
                'slots' => 250,
                'is_active' => true,
            ]);

        $createResponse
            ->assertCreated()
            ->assertJsonPath('code', 'BSIT')
            ->assertJsonPath('pupcet_cutoff', 88);

        $programId = $createResponse->json('id');

        $this->getJson('/api/programs')
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.code', 'BSIT');

        $this->actingAs($admin, 'sanctum')
            ->putJson("/api/admin/programs/{$programId}", [
                'slots' => 300,
            ])
            ->assertOk()
            ->assertJsonPath('slots', 300);

        $this->actingAs($admin, 'sanctum')
            ->deleteJson("/api/admin/programs/{$programId}")
            ->assertOk();

        $this->getJson('/api/programs')
            ->assertOk()
            ->assertJsonCount(0);
    }
}
