<?php

namespace Tests\Feature\Apply;

use App\Mail\TestReminderMail;
use App\Models\Application;
use App\Models\Cohort;
use App\Models\TestAttempt;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class TestReminderTest extends TestCase
{
    use RefreshDatabase;

    private function submitted(Cohort $cohort, string $reference): Application
    {
        $application = new Application;
        $application->forceFill([
            'cohort_id' => $cohort->id,
            'user_id' => User::factory()->create()->id,
            'status' => Application::STATUS_SUBMITTED,
            'reference' => $reference,
            'submitted_at' => now(),
        ])->save();

        return $application;
    }

    public function test_reminds_once_those_who_have_not_finished_the_test_a_day_before_it_closes(): void
    {
        Mail::fake();
        $cohort = Cohort::factory()->create(['application_opens_at' => now()->subDays(6), 'application_closes_at' => now()->addHours(20)]);
        $cohort->makeCurrent();
        $waiting = $this->submitted($cohort, 'MD-1448-0001');
        $done = $this->submitted($cohort, 'MD-1448-0002');
        (new TestAttempt)->forceFill([
            'application_id' => $done->id, 'question_ids' => [1], 'started_at' => now()->subHour(),
            'deadline_at' => now()->subMinutes(20), 'finished_at' => now()->subMinutes(30), 'score' => 30,
        ])->save();

        $this->artisan('madarij:test-reminders')->assertSuccessful();
        $this->artisan('madarij:test-reminders')->assertSuccessful();

        Mail::assertQueuedCount(1);
        Mail::assertQueued(TestReminderMail::class, fn ($m) => $m->hasTo($waiting->user->email));
        $this->assertNotNull($waiting->fresh()->test_reminded_at);
    }

    public function test_nothing_is_sent_earlier_than_a_day_before(): void
    {
        Mail::fake();
        $cohort = Cohort::factory()->create(['application_opens_at' => now()->subDay(), 'application_closes_at' => now()->addDays(3)]);
        $cohort->makeCurrent();
        $this->submitted($cohort, 'MD-1448-0001');

        $this->artisan('madarij:test-reminders')->assertSuccessful();

        Mail::assertNothingQueued();
    }
}
