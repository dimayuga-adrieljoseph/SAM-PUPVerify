<?php

namespace Tests\Feature;

use App\Models\Applicant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApplicantManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_list_search_create_update_and_delete_applicants(): void
    {
        $admin = User::factory()->admin()->create();
        Applicant::factory()->count(12)->create(['strand' => 'ABM']);
        $target = Applicant::factory()->create([
            'examination_number' => 'PUP-2026-99999',
            'surname' => 'Rizal',
            'first_name' => 'Jose',
            'strand' => 'STEM',
        ]);

        // Paginated list matches contract keys
        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/admin/applicants?page=1&per_page=10')
            ->assertOk()
            ->assertJsonStructure([
                'data' => [
                    '*' => ['id', 'examination_number', 'surname', 'first_name', 'date_of_birth', 'strand'],
                ],
                'total',
                'page',
                'per_page',
                'last_page',
            ])
            ->assertJsonPath('total', 13)
            ->assertJsonPath('per_page', 10)
            ->assertJsonPath('last_page', 2);

        // Search filter
        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/admin/applicants?search=PUP-2026-99999')
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonPath('data.0.id', $target->id);

        // Create
        $createResponse = $this->actingAs($admin, 'sanctum')
            ->postJson('/api/admin/applicants', [
                'examination_number' => 'PUP-2026-88888',
                'surname' => 'Bonifacio',
                'first_name' => 'Andres',
                'middle_name' => 'De Castro',
                'date_of_birth' => '2007-11-30',
                'strand' => 'HUMSS',
                'school_year' => '2026-2027',
                'batch_number' => 'Batch 1',
            ]);

        $createResponse
            ->assertCreated()
            ->assertJsonPath('examination_number', 'PUP-2026-88888')
            ->assertJsonPath('full_name', 'Andres De Castro Bonifacio');

        $createdId = $createResponse->json('id');

        // Duplicate examination_number rejected
        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/admin/applicants', [
                'examination_number' => 'PUP-2026-88888',
                'surname' => 'Duplicate',
                'first_name' => 'User',
                'date_of_birth' => '2007-01-01',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['examination_number']);

        // Update
        $this->actingAs($admin, 'sanctum')
            ->putJson("/api/admin/applicants/{$createdId}", [
                'strand' => 'STEM',
            ])
            ->assertOk()
            ->assertJsonPath('strand', 'STEM');

        // Soft delete
        $this->actingAs($admin, 'sanctum')
            ->deleteJson("/api/admin/applicants/{$createdId}")
            ->assertOk();

        $this->assertSoftDeleted('applicants', ['id' => $createdId]);
        $this->assertDatabaseHas('audit_logs', [
            'log_category' => 'APPLICANT',
            'action_type' => 'DELETE',
            'auditable_id' => $createdId,
        ]);
    }

    public function test_staff_cannot_delete_applicants(): void
    {
        $staff = User::factory()->staff()->create();
        $applicant = Applicant::factory()->create();

        $this->actingAs($staff, 'sanctum')
            ->deleteJson("/api/admin/applicants/{$applicant->id}")
            ->assertForbidden();
    }
}
