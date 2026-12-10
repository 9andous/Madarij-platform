<?php

namespace Database\Factories;

use App\Models\Cohort;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Cohort>
 */
class CohortFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'الدفعة التجريبية',
            'hijri_year' => '1448',
            'application_opens_at' => now()->subDay(),
            'application_closes_at' => now()->addDays(6),
            'application_cap' => 300,
        ];
    }

    public function closed(): static
    {
        return $this->state(fn (array $attributes) => [
            'application_opens_at' => now()->subDays(8),
            'application_closes_at' => now()->subDay(),
        ]);
    }
}
