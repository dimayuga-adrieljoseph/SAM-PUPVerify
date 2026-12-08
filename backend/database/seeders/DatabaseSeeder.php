<?php

namespace Database\Seeders;

use App\Models\Announcement;
use App\Models\Applicant;
use App\Models\AuditLog;
use App\Models\Examination;
use App\Models\ExaminationResult;
use App\Models\Program;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Default Administrator Accounts (matches README + API contract demo credentials)
        $superAdmin = User::updateOrCreate(
            ['email' => 'superadmin@pup.edu.ph'],
            [
                'name' => 'Super Administrator',
                'password' => Hash::make('password'),
                'role' => User::ROLE_SUPER_ADMIN,
                'is_active' => true,
            ]
        );

        User::updateOrCreate(
            ['email' => 'admin@pupverify.edu.ph'],
            [
                'name' => 'PUPVerify Super Admin',
                'password' => Hash::make('password'),
                'role' => User::ROLE_SUPER_ADMIN,
                'is_active' => true,
            ]
        );

        User::updateOrCreate(
            ['email' => 'admissions@pup.edu.ph'],
            [
                'name' => 'Admissions Admin',
                'password' => Hash::make('password'),
                'role' => User::ROLE_ADMIN,
                'is_active' => true,
            ]
        );

        User::updateOrCreate(
            ['email' => 'records@pup.edu.ph'],
            [
                'name' => 'Records Staff',
                'password' => Hash::make('password'),
                'role' => User::ROLE_STAFF,
                'is_active' => true,
            ]
        );

        // 2. Sample PUP Degree Programs
        $programsData = [
            ['code' => 'BSIT', 'name' => 'Bachelor of Science in Information Technology', 'college' => 'College of Computer and Information Sciences', 'campus' => 'Sta. Mesa', 'pupcet_cutoff' => 88.00, 'slots' => 250],
            ['code' => 'BSCS', 'name' => 'Bachelor of Science in Computer Science', 'college' => 'College of Computer and Information Sciences', 'campus' => 'Sta. Mesa', 'pupcet_cutoff' => 90.00, 'slots' => 200],
            ['code' => 'BSA', 'name' => 'Bachelor of Science in Accountancy', 'college' => 'College of Accountancy and Finance', 'campus' => 'Sta. Mesa', 'pupcet_cutoff' => 92.00, 'slots' => 300],
            ['code' => 'BSCE', 'name' => 'Bachelor of Science in Civil Engineering', 'college' => 'College of Engineering', 'campus' => 'Sta. Mesa', 'pupcet_cutoff' => 89.00, 'slots' => 180],
            ['code' => 'BSPSYCH', 'name' => 'Bachelor of Science in Psychology', 'college' => 'College of Social Sciences and Development', 'campus' => 'Sta. Mesa', 'pupcet_cutoff' => 87.00, 'slots' => 220],
        ];

        $programs = collect($programsData)->mapWithKeys(function (array $data) {
            $program = Program::updateOrCreate(['code' => $data['code']], $data);

            return [$program->code => $program];
        });

        // 3. Sample PUPCET Examination
        $exam = Examination::updateOrCreate(
            ['code' => 'PUPCET-2026-B1'],
            [
                'name' => 'PUPCET 2026 - Batch 1',
                'school_year' => '2026-2027',
                'batch_number' => 'Batch 1',
                'exam_date' => '2026-03-15',
                'results_release_at' => now()->subDay(),
                'status' => 'published',
                'description' => 'Polytechnic University of the Philippines College Entrance Test — Academic Year 2026-2027, Batch 1.',
            ]
        );

        // 4. Sample Applicants & Results (covering README demo + all 4 statuses)
        $sampleApplicants = [
            [
                'examination_number' => 'PUP-2025-00001',
                'reference_number' => 'REF-2025-00001',
                'surname' => 'Dela Cruz',
                'first_name' => 'Juan',
                'middle_name' => 'Santos',
                'date_of_birth' => '2007-04-15',
                'email' => 'juan.delacruz.2025@example.com',
                'shs_school' => 'Pasig City Science High School',
                'strand' => 'STEM',
                'year_graduated' => 2025,
                'school_year' => '2025-2026',
                'batch_number' => 'Batch A',
                'result' => [
                    'status' => ExaminationResult::STATUS_PASSED,
                    'program_code' => 'BSCS',
                    'pupcet_total_score' => 82.50,
                    'remarks' => null,
                ],
            ],
            [
                'examination_number' => 'PUPCET-2026-00001',
                'reference_number' => 'REF-2026-00001',
                'surname' => 'Dela Cruz',
                'first_name' => 'Juan',
                'middle_name' => 'Santos',
                'date_of_birth' => '2008-05-14',
                'email' => 'juan.delacruz@example.com',
                'shs_school' => 'Manila Science High School',
                'strand' => 'STEM',
                'year_graduated' => 2026,
                'school_year' => '2026-2027',
                'batch_number' => 'Batch 1',
                'result' => [
                    'status' => ExaminationResult::STATUS_PASSED,
                    'program_code' => 'BSIT',
                    'pupcet_total_score' => 94.50,
                    'remarks' => 'Qualified for admission. Proceed to enrollment guidelines.',
                ],
            ],
            [
                'examination_number' => 'PUPCET-2026-00002',
                'reference_number' => 'REF-2026-00002',
                'surname' => 'Reyes',
                'first_name' => 'Maria Clara',
                'middle_name' => 'Bautista',
                'date_of_birth' => '2008-08-22',
                'email' => 'maria.reyes@example.com',
                'shs_school' => 'Quezon City Science High School',
                'strand' => 'STEM',
                'year_graduated' => 2026,
                'school_year' => '2026-2027',
                'batch_number' => 'Batch 1',
                'result' => [
                    'status' => ExaminationResult::STATUS_PASSED,
                    'program_code' => 'BSCS',
                    'pupcet_total_score' => 96.25,
                    'remarks' => 'Qualified for admission.',
                ],
            ],
            [
                'examination_number' => 'PUPCET-2026-00003',
                'reference_number' => 'REF-2026-00003',
                'surname' => 'Garcia',
                'first_name' => 'Mark Anthony',
                'middle_name' => 'Lopez',
                'date_of_birth' => '2007-11-03',
                'email' => 'mark.garcia@example.com',
                'shs_school' => 'Rizal High School',
                'strand' => 'ABM',
                'year_graduated' => 2026,
                'school_year' => '2026-2027',
                'batch_number' => 'Batch 1',
                'result' => [
                    'status' => ExaminationResult::STATUS_FAILED,
                    'program_code' => null,
                    'pupcet_total_score' => 72.00,
                    'remarks' => 'Did not meet the minimum passing score.',
                ],
            ],
            [
                'examination_number' => 'PUPCET-2026-00004',
                'reference_number' => 'REF-2026-00004',
                'surname' => 'Mendoza',
                'first_name' => 'Angela',
                'middle_name' => 'Torres',
                'date_of_birth' => '2008-01-19',
                'email' => 'angela.mendoza@example.com',
                'shs_school' => 'Pasig City Science High School',
                'strand' => 'HUMSS',
                'year_graduated' => 2026,
                'school_year' => '2026-2027',
                'batch_number' => 'Batch 1',
                'result' => [
                    'status' => ExaminationResult::STATUS_PENDING,
                    'program_code' => null,
                    'pupcet_total_score' => null,
                    'remarks' => 'Examination paper is currently being processed.',
                ],
            ],
            [
                'examination_number' => 'PUPCET-2026-00005',
                'reference_number' => 'REF-2026-00005',
                'surname' => 'Villanueva',
                'first_name' => 'Carlo',
                'middle_name' => 'Ramos',
                'date_of_birth' => '2008-03-30',
                'email' => 'carlo.villanueva@example.com',
                'shs_school' => 'Caloocan High School',
                'strand' => 'GAS',
                'year_graduated' => 2026,
                'school_year' => '2026-2027',
                'batch_number' => 'Batch 1',
                'result' => [
                    'status' => ExaminationResult::STATUS_ON_HOLD,
                    'program_code' => null,
                    'pupcet_total_score' => 88.50,
                    'remarks' => 'Requires administrative verification of test permit details.',
                ],
            ],
        ];

        foreach ($sampleApplicants as $entry) {
            $resultData = $entry['result'];
            unset($entry['result']);

            $applicant = Applicant::updateOrCreate(
                ['examination_number' => $entry['examination_number']],
                $entry
            );

            ExaminationResult::updateOrCreate(
                [
                    'applicant_id' => $applicant->id,
                    'examination_id' => $exam->id,
                ],
                [
                    'program_id' => $resultData['program_code'] ? $programs[$resultData['program_code']]->id : null,
                    'status' => $resultData['status'],
                    'pupcet_total_score' => $resultData['pupcet_total_score'],
                    'remarks' => $resultData['remarks'],
                    'verified_by' => $superAdmin->id,
                    'released_at' => $resultData['status'] === ExaminationResult::STATUS_PENDING ? null : now()->subDay(),
                ]
            );
        }

        // 5. Sample Public Announcements
        Announcement::updateOrCreate(
            ['slug' => 'pupcet-2026-batch-1-results-released'],
            [
                'title' => 'PUPCET 2026 Batch 1 Results Are Now Available',
                'content' => 'Examinees who took the PUPCET 2026 Batch 1 examination may now check their admission status using their Examination Number and Date of Birth.',
                'category' => 'results',
                'is_pinned' => true,
                'is_published' => true,
                'published_at' => now()->subDay(),
                'created_by' => $superAdmin->id,
            ]
        );

        Announcement::updateOrCreate(
            ['slug' => 'enrollment-schedule-for-qualified-applicants'],
            [
                'title' => 'Important Dates: Enrollment Schedule for Qualified Applicants',
                'content' => 'Qualified applicants must prepare their original SHS Form 138, Certificate of Good Moral Character, and PSA Birth Certificate for document verification.',
                'category' => 'schedule',
                'is_pinned' => false,
                'is_published' => true,
                'published_at' => now()->subHours(12),
                'created_by' => $superAdmin->id,
            ]
        );

        // 6. Initial Audit Log Entry
        AuditLog::create([
            'user_id' => $superAdmin->id,
            'username' => $superAdmin->name,
            'user_role' => $superAdmin->role,
            'log_category' => 'system',
            'action_type' => 'DATABASE_SEEDED',
            'module_name' => 'DatabaseSeeder',
            'auditable_type' => Examination::class,
            'auditable_id' => $exam->id,
            'description' => 'Initialized PUPVerify database with sample programs, PUPCET 2026 Batch 1 exam, applicants, results, and announcements.',
        ]);
    }
}
