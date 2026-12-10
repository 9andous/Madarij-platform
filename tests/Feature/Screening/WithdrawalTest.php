<?php

namespace Tests\Feature\Screening;

use App\Mail\ResearchNoticeMail;
use App\Mail\ScreeningResultMail;
use App\Models\Application;
use App\Models\Cohort;
use App\Models\Course;
use App\Models\Meeting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class WithdrawalTest extends TestCase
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

    private function app(string $selection, string $category, float $score): Application
    {
        $this->seq++;
        $a = new Application;
        $a->forceFill(['cohort_id' => $this->cohort->id, 'user_id' => User::factory()->create()->id, 'status' => Application::STATUS_SUBMITTED,
            'reference' => sprintf('MD-1448-%04d', $this->seq), 'full_name' => 'متقدمة '.$this->seq, 'submitted_at' => now()->addMinutes($this->seq),
            'selection' => $selection, 'category' => $category, 'screening_score' => $score, 'screening_rank' => (int) (1000 - $score)])->save();

        return $a;
    }

    public function test_withdrawal_brings_in_the_next_in_the_same_category(): void
    {
        $trainee = $this->app(Application::SELECTION_TRAINEE, 'masters', 90);
        $this->app(Application::SELECTION_REGRETTED, 'bachelor', 85);
        $next = $this->app(Application::SELECTION_REGRETTED, 'masters', 80);
        $this->app(Application::SELECTION_REGRETTED, 'masters', 70);

        $this->actingAs(User::factory()->committee()->create())->post("/screening/applications/{$trainee->id}/withdraw", ['reason' => 'انسحاب بطلبها'])->assertRedirect();

        $this->assertSame(Application::SELECTION_WITHDRAWN, $trainee->fresh()->selection);
        $this->assertSame(Application::SELECTION_TRAINEE, $next->fresh()->selection);
        Mail::assertQueued(ScreeningResultMail::class, fn ($m) => $m->accepted && $m->hasTo($next->user->email));
        Mail::assertQueued(ResearchNoticeMail::class, fn ($m) => $m->hasTo($trainee->user->email));
    }

    public function test_replacement_skips_applicants_outside_the_eligible_ranking(): void
    {
        $trainee = $this->app(Application::SELECTION_TRAINEE, 'masters', 90);
        $ineligible = $this->app(Application::SELECTION_REGRETTED, 'masters', 95);
        $ineligible->forceFill(['screening_rank' => null])->save();
        $eligible = $this->app(Application::SELECTION_REGRETTED, 'masters', 56);

        $this->actingAs(User::factory()->committee()->create())->post("/screening/applications/{$trainee->id}/withdraw", ['reason' => 'انسحاب بطلبها'])->assertRedirect();

        $this->assertSame(Application::SELECTION_REGRETTED, $ineligible->fresh()->selection);
        $this->assertSame(Application::SELECTION_TRAINEE, $eligible->fresh()->selection);
    }

    public function test_no_replacement_after_the_second_course_ends(): void
    {
        foreach ([1, 2] as $p) {
            $course = new Course;
            $course->forceFill(['cohort_id' => $this->cohort->id, 'title' => 'دورة '.$p, 'position' => $p])->save();
            (new Meeting)->forceFill(['course_id' => $course->id, 'starts_at' => now()->subDays(3), 'ends_at' => now()->subDays(3)->addHour(), 'code' => '1111'])->save();
        }
        $trainee = $this->app(Application::SELECTION_TRAINEE, 'phd', 90);
        $waiting = $this->app(Application::SELECTION_REGRETTED, 'phd', 80);

        $this->actingAs(User::factory()->committee()->create())->post("/screening/applications/{$trainee->id}/withdraw", ['reason' => 'انسحاب متأخر'])->assertRedirect();

        $this->assertSame(Application::SELECTION_REGRETTED, $waiting->fresh()->selection);
    }

    public function test_attendance_warning_email_goes_once(): void
    {
        $trainee = $this->app(Application::SELECTION_TRAINEE, 'masters', 90);
        $course = new Course;
        $course->forceFill(['cohort_id' => $this->cohort->id, 'title' => 'دورة', 'position' => 1])->save();
        for ($i = 0; $i < 9; $i++) {
            (new Meeting)->forceFill(['course_id' => $course->id, 'starts_at' => now()->addDays($i + 2), 'ends_at' => now()->addDays($i + 2)->addHour(), 'code' => '1111'])->save();
        }
        (new Meeting)->forceFill(['course_id' => $course->id, 'starts_at' => now()->subDay(), 'ends_at' => now()->subDay()->addHour(), 'code' => '1111'])->save();

        $this->artisan('madarij:trainee-reminders')->assertSuccessful();
        $this->artisan('madarij:trainee-reminders')->assertSuccessful();

        Mail::assertQueued(ResearchNoticeMail::class, fn ($m) => str_contains($m->title, 'حد الحضور') && $m->hasTo($trainee->user->email));
        Mail::assertQueuedCount(1);
    }
}
