<?php

namespace Tests\Feature\Courses;

use App\Mail\ResearchNoticeMail;
use App\Models\Application;
use App\Models\Cohort;
use App\Models\Course;
use App\Models\Measurement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class TrainerAndCeremonyTest extends TestCase
{
    use RefreshDatabase;

    private Cohort $cohort;

    private int $seq = 0;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        $this->cohort = Cohort::factory()->create(['screening_approved_at' => now()]);
        $this->cohort->makeCurrent();
    }

    private function trainee(): Application
    {
        $this->seq++;
        $a = new Application;
        $a->forceFill(['cohort_id' => $this->cohort->id, 'user_id' => User::factory()->create()->id, 'status' => Application::STATUS_SUBMITTED,
            'reference' => sprintf('MD-1448-%04d', $this->seq), 'full_name' => 'متدربة '.$this->seq, 'submitted_at' => now(),
            'selection' => Application::SELECTION_TRAINEE, 'category' => 'masters', 'screening_score' => 90])->save();

        return $a;
    }

    public function test_admin_sends_the_trainer_a_report_without_names(): void
    {
        $this->trainee();
        $course = new Course;
        $course->forceFill(['cohort_id' => $this->cohort->id, 'title' => 'مناهج البحث', 'position' => 1])->save();
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post("/admin/courses/{$course->id}/trainer", ['trainer' => 'د. مثال', 'trainer_email' => 'trainer@example.com'])->assertRedirect();
        $this->actingAs($admin)->post("/admin/courses/{$course->id}/send-report")->assertRedirect();

        Mail::assertQueued(ResearchNoticeMail::class, function (ResearchNoticeMail $m) {
            $text = implode(' ', $m->lines);

            return $m->hasTo('trainer@example.com') && str_contains($text, 'مناهج البحث') && ! str_contains($text, 'متدربة 1');
        });
        $this->assertNotNull($course->fresh()->report_sent_at);
    }

    public function test_committee_cannot_send_trainer_reports(): void
    {
        $course = new Course;
        $course->forceFill(['cohort_id' => $this->cohort->id, 'title' => 'دورة', 'position' => 1, 'trainer_email' => 'trainer@example.com'])->save();

        $this->actingAs(User::factory()->committee()->create())->post("/admin/courses/{$course->id}/send-report")->assertForbidden();
        Mail::assertNothingQueued();
    }

    public function test_post_measure_reminder_goes_once_in_the_three_days_before_the_ceremony(): void
    {
        $late = $this->trainee();
        $done = $this->trainee();
        (new Measurement)->forceFill(['cohort_id' => $this->cohort->id, 'user_id' => $done->user_id, 'kind' => 'post', 'submitted_at' => now()])->save();

        $this->cohort->forceFill(['post_measure_opened_at' => now(), 'ceremony_at' => now()->addDays(5)])->save();
        $this->artisan('madarij:trainee-reminders')->assertSuccessful();
        Mail::assertNothingQueued();

        $this->cohort->forceFill(['ceremony_at' => now()->addDays(2)])->save();
        $this->artisan('madarij:trainee-reminders')->assertSuccessful();
        $this->artisan('madarij:trainee-reminders')->assertSuccessful();

        Mail::assertQueuedCount(1);
        Mail::assertQueued(ResearchNoticeMail::class, fn ($m) => $m->hasTo($late->user->email));
    }
}
