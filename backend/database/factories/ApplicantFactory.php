<?php

namespace Database\Factories;

use App\Models\Applicant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Applicant>
 */
class ApplicantFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'examination_number' => sprintf('PUP-2026-%05d', fake()->unique()->numberBetween(10000, 99999)),
            'reference_number' => sprintf('REF-2026-%05d', fake()->unique()->numberBetween(10000, 99999)),
            'surname' => fake()->lastName(),
            'first_name' => fake()->firstName(),
            'middle_name' => fake()->lastName(),
            'suffix' => null,
            'date_of_birth' => fake()->dateTimeBetween('2005-01-01', '2009-12-31')->format('Y-m-d'),
            'email' => fake()->unique()->safeEmail(),
            'shs_school' => fake()->city().' Science High School',
            'strand' => fake()->randomElement(['STEM', 'ABM', 'HUMSS', 'GAS', 'TVL']),
            'year_graduated' => 2026,
            'school_year' => '2026-2027',
            'batch_number' => 'Batch 1',
        ];
    }
}
