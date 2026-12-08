<?php

namespace Tests\Feature;

use App\Models\Applicant;
use App\Models\Examination;
use App\Models\ExaminationResult;
use App\Models\Program;
use App\Models\ResultImport;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ExaminationResultsAndCsvImportTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_list_filter_create_update_and_delete_results(): void
    {
        $admin = User::factory()->admin()->create();
        $exam = Examination::factory()->published()->create(['name' => 'PUPCET AY 2026-2027']);
        $program = Program::factory()->create(['code' => 'BSCS', 'name' => 'Bachelor of Science in Computer Science']);
        $applicant = Applicant::factory()->create([
            'examination_number' => 'PUP-2026-10001',
            'first_name' => 'Juan',
            'surname' => 'Dela Cruz',
        ]);

        // Create result
        $createResponse = $this->actingAs($admin, 'sanctum')
            ->postJson('/api/admin/results', [
                'applicant_id' => $applicant->id,
                'examination_id' => $exam->id,
                'program_id' => $program->id,
                'status' => 'PASSED',
                'pupcet_total_score' => 91.25,
                'remarks' => 'Qualified',
            ]);

        $createResponse
            ->assertCreated()
            ->assertJsonPath('status', 'PASSED')
            ->assertJsonPath('applicant_name', 'Juan Dela Cruz')
            ->assertJsonPath('examination_number', 'PUP-2026-10001')
            ->assertJsonPath('examination_name', 'PUPCET AY 2026-2027')
            ->assertJsonPath('program_name', 'Bachelor of Science in Computer Science');

        $resultId = $createResponse->json('id');

        // Duplicate applicant+exam pair rejected
        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/admin/results', [
                'applicant_id' => $applicant->id,
                'examination_id' => $exam->id,
                'status' => 'FAILED',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['applicant_id']);

        // Filter by status & search
        $this->actingAs($admin, 'sanctum')
            ->getJson("/api/admin/results?status=PASSED&examination_id={$exam->id}&search=PUP-2026-10001")
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonPath('data.0.id', $resultId);

        // Update result
        $this->actingAs($admin, 'sanctum')
            ->putJson("/api/admin/results/{$resultId}", [
                'status' => 'ON_HOLD',
                'remarks' => 'Pending document check',
            ])
            ->assertOk()
            ->assertJsonPath('status', 'ON_HOLD')
            ->assertJsonPath('verified_by', $admin->id);

        // Delete result
        $this->actingAs($admin, 'sanctum')
            ->deleteJson("/api/admin/results/{$resultId}")
            ->assertOk();

        $this->assertDatabaseMissing('examination_results', ['id' => $resultId]);
    }

    public function test_csv_import_stores_file_on_shared_disk_processes_valid_rows_and_reports_errors(): void
    {
        Storage::fake('s3');
        config()->set('pupverify.uploads_disk', 's3');

        $staff = User::factory()->staff()->create();
        $exam = Examination::factory()->published()->create(['code' => 'PUPCET-2026-B1']);
        $bscs = Program::factory()->create(['code' => 'BSCS']);
        $bsit = Program::factory()->create(['code' => 'BSIT']);

        $existingApplicant = Applicant::factory()->create([
            'examination_number' => 'PUP-2026-50001',
            'date_of_birth' => '2008-02-10',
        ]);
        ExaminationResult::factory()->pending()->create([
            'applicant_id' => $existingApplicant->id,
            'examination_id' => $exam->id,
        ]);

        $csvContent = implode("\n", [
            'examination_number,examination_code,program_code,status,pupcet_total_score,remarks,surname,first_name,date_of_birth',
            // Row 2: updates existing applicant's pending result
            'PUP-2026-50001,PUPCET-2026-B1,BSCS,PASSED,94.50,Qualified,,,',
            // Row 3: auto-creates new applicant and inserts new result
            'PUP-2026-50002,PUPCET-2026-B1,BSIT,PASSED,89.75,Qualified,Santos,Elena,2008-06-18',
            // Row 4: invalid status -> error collected without failing other rows
            'PUP-2026-50003,PUPCET-2026-B1,BSIT,INVALID_STATUS,80.00,,Cruz,Mark,2008-01-01',
            // Row 5: unknown program -> error collected
            'PUP-2026-50004,PUPCET-2026-B1,NO_SUCH_PROG,PASSED,85.00,,Lim,Anna,2008-03-03',
        ]);

        $file = UploadedFile::fake()->createWithContent('batch1-results.csv', $csvContent);

        $response = $this->actingAs($staff, 'sanctum')
            ->post('/api/admin/results/import', [
                'file' => $file,
            ], ['Accept' => 'application/json']);

        $response
            ->assertOk()
            ->assertJsonPath('import.status', 'completed_with_errors')
            ->assertJsonPath('import.stored_disk', 's3')
            ->assertJsonPath('import.total_rows', 4)
            ->assertJsonPath('import.imported_count', 1)
            ->assertJsonPath('import.updated_count', 1)
            ->assertJsonPath('import.failed_count', 2)
            ->assertJsonCount(2, 'import.errors');

        // Verify CSV was persisted to shared S3 storage (stateless HA requirement)
        $importRecord = ResultImport::firstOrFail();
        Storage::disk('s3')->assertExists($importRecord->stored_path);

        // Verify DB records
        $this->assertDatabaseHas('examination_results', [
            'applicant_id' => $existingApplicant->id,
            'examination_id' => $exam->id,
            'program_id' => $bscs->id,
            'status' => 'PASSED',
            'pupcet_total_score' => 94.50,
        ]);

        $newApplicant = Applicant::where('examination_number', 'PUP-2026-50002')->firstOrFail();
        $this->assertDatabaseHas('examination_results', [
            'applicant_id' => $newApplicant->id,
            'examination_id' => $exam->id,
            'program_id' => $bsit->id,
            'status' => 'PASSED',
            'pupcet_total_score' => 89.75,
        ]);

        // Verify audit log & import history listing
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $staff->id,
            'log_category' => 'RESULTS',
            'action_type' => 'IMPORT',
        ]);

        $this->actingAs($staff, 'sanctum')
            ->getJson('/api/admin/results/imports')
            ->assertOk()
            ->assertJsonPath('total', 1);
    }
}
