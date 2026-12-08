<?php

namespace Database\Factories;

use App\Models\Applicant;
use App\Models\Examination;
use App\Models\ExaminationResult;
use App\Models\Program;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ExaminationResult>
 */
class ExaminationResultFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'applicant_id' => Applicant::factory(),
            'examination_id' => Examination::factory(),
            'program_id' => Program::factory(),
            'status' => ExaminationResult::STATUS_PASSED,
            'pupcet_total_score' => fake()->randomFloat(2, 75, 99),
            'remarks' => null,
            'verified_by' => User::factory(),
            'released_at' => now()->subDay(),
        ];
    }

    public function passed(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => ExaminationResult::STATUS_PASSED,
            'pupcet_total_score' => fake()->randomFloat(2, 80, 99),
            'released_at' => now()->subDay(),
        ]);
    }

    public function failed(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => ExaminationResult::STATUS_FAILED,
            'program_id' => null,
            'pupcet_total_score' => fake()->randomFloat(2, 40, 69),
            'remarks' => 'Did not meet the minimum passing score.',
            'released_at' => now()->subDay(),
        ]);
    }

    public function pending(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => ExaminationResult::STATUS_PENDING,
            'program_id' => null,
            'pupcet_total_score' => null,
            'released_at' => null,
        ]);
    }

    public function onHold(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => ExaminationResult::STATUS_ON_HOLD,
            'program_id' => null,
            'remarks' => 'Requires administrative verification.',
            'released_at' => null,
        ]);
    }
}
