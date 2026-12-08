<?php

namespace Database\Factories;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AuditLog>
 */
class AuditLogFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'username' => fake()->safeEmail(),
            'user_role' => User::ROLE_ADMIN,
            'log_category' => 'SYSTEM',
            'action_type' => 'CREATE',
            'module_name' => 'Applicants',
            'description' => fake()->sentence(),
            'ip_address' => fake()->ipv4(),
            'user_agent' => fake()->userAgent(),
            'request_url' => 'http://localhost:8000/api/admin/applicants',
            'old_values' => null,
            'new_values' => null,
        ];
    }
}
