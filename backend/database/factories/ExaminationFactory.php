<?php

namespace Database\Factories;

use App\Models\Examination;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Examination>
 */
class ExaminationFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $year = fake()->numberBetween(2025, 2027);
        $batch = fake()->randomElement(['Batch A', 'Batch B', 'Batch 1', 'Batch 2']);

        return [
            'code' => sprintf('PUPCET-%d-%s', $year, strtoupper(fake()->unique()->bothify('??##'))),
            'name' => sprintf('PUPCET Academic Year %d-%d (%s)', $year, $year + 1, $batch),
            'school_year' => sprintf('%d-%d', $year, $year + 1),
            'batch_number' => $batch,
            'exam_date' => fake()->dateTimeBetween('-2 months', '+2 months')->format('Y-m-d'),
            'results_release_at' => now()->subDay(),
            'status' => 'published',
            'description' => fake()->sentence(),
        ];
    }

    public function draft(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => 'draft',
            'results_release_at' => null,
        ]);
    }

    public function scheduled(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => 'scheduled',
            'results_release_at' => now()->addWeek(),
        ]);
    }

    public function published(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => 'published',
            'results_release_at' => now()->subDay(),
        ]);
    }

    public function archived(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => 'archived',
        ]);
    }
}
