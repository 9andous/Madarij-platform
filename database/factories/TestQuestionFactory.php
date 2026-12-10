<?php

namespace Database\Factories;

use App\Models\Cohort;
use App\Models\TestQuestion;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TestQuestion>
 */
class TestQuestionFactory extends Factory
{
    /**
     * Placeholder statements for development only; the real bank comes from the agency.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'cohort_id' => Cohort::factory(),
            'statement' => 'عبارة تجريبية رقم '.fake()->unique()->numberBetween(1, 100000),
            'answer' => fake()->boolean(),
            'is_active' => true,
        ];
    }
}
