<?php

namespace Tests\Feature\Foundation;

use App\Models\Cohort;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CohortTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_one_cohort_is_current(): void
    {
        $first = Cohort::factory()->create();
        $second = Cohort::factory()->create();

        $first->makeCurrent();
        $second->makeCurrent();

        $this->assertTrue(Cohort::current()->is($second));
        $this->assertFalse($first->fresh()->is_current);
    }

    public function test_application_window(): void
    {
        $open = Cohort::factory()->create();
        $closed = Cohort::factory()->closed()->create();
        $unscheduled = Cohort::factory()->create(['application_opens_at' => null, 'application_closes_at' => null]);

        $this->assertTrue($open->isApplicationWindowOpen());
        $this->assertFalse($closed->isApplicationWindowOpen());
        $this->assertFalse($unscheduled->isApplicationWindowOpen());
        $this->assertFalse($open->isApplicationWindowOpen($open->application_closes_at));
    }
}
