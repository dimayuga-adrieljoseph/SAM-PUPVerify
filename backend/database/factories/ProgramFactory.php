<?php

namespace Database\Factories;

use App\Models\Program;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Program>
 */
class ProgramFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => strtoupper(fake()->unique()->lexify('BS???')),
            'name' => 'Bachelor of Science in '.fake()->words(2, true),
            'college' => 'College of '.fake()->words(2, true),
            'campus' => 'Sta. Mesa',
            'pupcet_cutoff' => fake()->randomFloat(2, 70, 92),
            'slots' => fake()->numberBetween(80, 300),
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_active' => false,
        ]);
    }
}
