<?php

namespace Tests\Feature\Screening;

use App\Mail\MeasurementOpenedMail;
use App\Mail\ScreeningResultMail;
use App\Models\Application;
use App\Models\Cohort;
use App\Models\TestAttempt;
use App\Models\User;
use App\Support\Screening\Screening;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ScreeningTest extends TestCase
{
    use RefreshDatabase;

    private Cohort $cohort;

    private int $seq = 0;

    protected function setUp(): void
    {
        parent::setUp();

        $this->cohort = Cohort::factory()->create([
            'application_opens_at' => now()->subDays(8),
            'application_closes_at' => now()->subDay(),
            'test_closes_at' => now()->subHours(2),
        ]);
        $this->cohort->makeCurrent();
    }

    private function applicant(string $qualification, ?int $correct, array $extra = []): Application
    {
        $this->seq++;
        $user = User::factory()->create();

        $application = new Application;
        $application->forceFill(array_merge([
            'cohort_id' => $this->cohort->id,
            'user_id' => $user->id,
            'status' => Application::STATUS_SUBMITTED,
            'reference' => sprintf('MD-1448-%04d', $this->seq),
            'full_name' => 'متقدمة تجريبية '.$this->seq,
            'submitted_at' => now()->subDays(3)->addMinutes($this->seq),
            'qualification' => $qualification,
            'grade' => 'excellent',
            'prior_courses' => true,
            'presidency_employee' => false,
            'meets_requirements' => true,
        ], $extra))->save();

        if ($correct !== null) {
            (new TestAttempt)->forceFill([
                'application_id' => $application->id,
                'question_ids' => range(1, 40),
                'started_at' => now()->subDays(2),
                'deadline_at' => now()->subDays(2)->addMinutes(40),
                'finished_at' => now()->subDays(2)->addMinutes(30),
                'score' => $correct,
            ])->save();
        }

        return $application;
    }

    private function settings(int $trainees, array $quotas, int $passMark = 25): void
    {
        $this->cohort->forceFill(['screening' => compact('trainees', 'quotas') + ['pass_mark' => $passMark]])->save();
    }

    private function row(array $result, Application $application): array
    {
        return collect($result['rows'])->first(fn ($r) => $r['application']->id === $application->id);
    }

    public function test_score_examples_from_the_requirements(): void
    {
        $phd = $this->applicant('phd', 36);
        $bachelor = $this->applicant('bachelor', 34, ['grade' => 'very_good_high', 'wrote_research' => true]);

        $result = Screening::rank($this->cohort);

        $this->assertEquals(96, $this->row($result, $phd)['breakdown']['total']);
        $this->assertEquals(69, $this->row($result, $bachelor)['breakdown']['total']);
    }

    public function test_a_tie_in_score_and_qualification_goes_to_the_higher_grade(): void
    {
        $lower = $this->applicant('masters', 35, ['grade' => 'very_good_high']);
        $higher = $this->applicant('masters', 30, ['grade' => 'excellent']);

        $rows = Screening::rank($this->cohort)['rows'];

        $this->assertEquals(80, $rows[0]['breakdown']['total']);
        $this->assertEquals(80, $rows[1]['breakdown']['total']);
        $this->assertSame($higher->id, $rows[0]['application']->id);
        $this->assertSame($lower->id, $rows[1]['application']->id);
    }

    public function test_unfilled_quota_seats_move_to_the_best_scores_elsewhere(): void
    {
        $this->settings(6, ['presidency' => 0, 'masters' => 1, 'bachelor' => 1, 'phd' => 4]);
        $this->applicant('phd', 26);
        $this->applicant('phd', 27);
        $m1 = $this->applicant('masters', 40);
        $m2 = $this->applicant('masters', 39);
        $m3 = $this->applicant('masters', 26);
        $b1 = $this->applicant('bachelor', 40, ['wrote_research' => true]);
        $b2 = $this->applicant('bachelor', 38, ['wrote_research' => true]);

        $result = Screening::rank($this->cohort);

        $this->assertSame(2, $result['filled']['phd']);
        $this->assertSame('quota', $this->row($result, $m1)['seat']);
        $this->assertSame('quota', $this->row($result, $b1)['seat']);
        $this->assertSame('transfer', $this->row($result, $m2)['seat']);
        $this->assertSame('transfer', $this->row($result, $b2)['seat']);
        $this->assertNull($this->row($result, $m3)['seat']);
        $this->assertSame(6, collect($result['rows'])->whereNotNull('seat')->count());
    }

    public function test_presidency_staff_fill_their_own_quota_first(): void
    {
        $this->settings(2, ['presidency' => 1, 'masters' => 1, 'bachelor' => 0, 'phd' => 0]);
        $staff = $this->applicant('bachelor', 26, ['presidency_employee' => true, 'wrote_research' => true]);
        $this->applicant('masters', 40);
        $this->applicant('masters', 39);

        $result = Screening::rank($this->cohort);

        $this->assertSame('presidency', $this->row($result, $staff)['category']);
        $this->assertSame('quota', $this->row($result, $staff)['seat']);
    }

    public function test_ineligible_applications_and_their_reasons(): void
    {
        $below = $this->applicant('masters', 24);
        $noTest = $this->applicant('masters', null);
        $unmet = $this->applicant('bachelor', 40, ['wrote_research' => false, 'meets_requirements' => false]);
        $excluded = $this->applicant('masters', 40, ['excluded_at' => now(), 'exclusion_reason' => 'سبب مكتوب للاستثناء']);

        $result = Screening::rank($this->cohort);

        $this->assertSame('below_pass', $this->row($result, $below)['reason']);
        $this->assertSame('no_test', $this->row($result, $noTest)['reason']);
        $this->assertSame('requirements', $this->row($result, $unmet)['reason']);
        $this->assertSame('excluded', $this->row($result, $excluded)['reason']);
        $this->assertSame(0, collect($result['rows'])->whereNotNull('seat')->count());
    }

    public function test_proportional_quotas_keep_the_presidency_quota_fixed(): void
    {
        $quotas = Screening::proportionalQuotas(100, config('madarij.screening.quotas'));

        $this->assertSame(['presidency' => 25, 'masters' => 30, 'bachelor' => 28, 'phd' => 17], $quotas);
        $this->assertSame(config('madarij.screening.quotas'), Screening::proportionalQuotas(200, config('madarij.screening.quotas')));
    }

    public function test_quotas_must_add_up_to_the_trainee_count(): void
    {
        $this->cohort->forceFill(['application_opens_at' => now()->addDay(), 'application_closes_at' => now()->addDays(8)])->save();
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post('/admin/cohort/screening', [
            'trainees' => 200, 'pass_mark' => 25,
            'quotas' => ['presidency' => 25, 'masters' => 70, 'bachelor' => 64, 'phd' => 40],
        ])->assertSessionHasErrors('quotas');
        $this->assertNull($this->cohort->fresh()->screening);

        $this->actingAs($admin)->post('/admin/cohort/screening', [
            'trainees' => 100, 'pass_mark' => 25,
            'quotas' => ['presidency' => 25, 'masters' => 30, 'bachelor' => 28, 'phd' => 17],
        ])->assertSessionHasNoErrors();
        $this->assertSame(100, $this->cohort->fresh()->screening['trainees']);
    }

    public function test_screening_settings_lock_after_applications_open(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post('/admin/cohort/screening', [
            'trainees' => 200, 'pass_mark' => 25,
            'quotas' => ['presidency' => 25, 'masters' => 70, 'bachelor' => 65, 'phd' => 40],
        ])->assertSessionHasErrors('trainees');
    }

    public function test_the_board_is_for_the_committee_and_the_administration(): void
    {
        $this->applicant('masters', 30);

        $this->actingAs(User::factory()->create())->get('/screening')->assertForbidden();
        $this->actingAs(User::factory()->committee()->create())->get('/screening')->assertOk()->assertSee('MD-1448-0001');
        $this->actingAs(User::factory()->admin()->create())->get('/screening')->assertOk();
    }

    public function test_exclusion_needs_a_written_reason_and_can_be_undone(): void
    {
        $application = $this->applicant('masters', 30);
        $committee = User::factory()->committee()->create();

        $this->actingAs($committee)->post("/screening/applications/{$application->id}/exclude", ['reason' => 'قصير'])->assertSessionHasErrors('reason');
        $this->actingAs($committee)->post("/screening/applications/{$application->id}/exclude", ['reason' => 'المؤهل المرفق لا يطابق المذكور'])->assertRedirect();
        $this->assertTrue($application->fresh()->isExcluded());
        $this->assertDatabaseHas('audit_logs', ['action' => 'application.excluded']);

        $this->actingAs($committee)->post("/screening/applications/{$application->id}/restore")->assertRedirect();
        $this->assertFalse($application->fresh()->isExcluded());
    }

    public function test_approval_waits_for_the_window_to_close(): void
    {
        $this->cohort->forceFill(['application_closes_at' => now()->addDay()])->save();
        $this->applicant('masters', 30);

        $this->actingAs(User::factory()->committee()->create())->post('/screening/approve')->assertSessionHasErrors('approve');
        $this->assertFalse($this->cohort->fresh()->isScreeningApproved());
    }

    public function test_ties_at_the_boundary_must_be_reviewed_before_approval(): void
    {
        $this->settings(1, ['presidency' => 0, 'masters' => 1, 'bachelor' => 0, 'phd' => 0]);
        $this->applicant('masters', 30);
        $this->applicant('masters', 30);
        $committee = User::factory()->committee()->create();

        $this->actingAs($committee)->post('/screening/approve')->assertSessionHasErrors('ties_reviewed');
        $this->actingAs($committee)->post('/screening/approve', ['ties_reviewed' => '1'])->assertSessionHasNoErrors();
        $this->assertTrue($this->cohort->fresh()->isScreeningApproved());
    }

    public function test_approval_records_the_results_and_notifies_everyone_once(): void
    {
        Mail::fake();
        $this->settings(1, ['presidency' => 0, 'masters' => 1, 'bachelor' => 0, 'phd' => 0]);
        $accepted = $this->applicant('masters', 38);
        $regretted = $this->applicant('masters', 30);
        $committee = User::factory()->committee()->create();

        $this->actingAs($committee)->post('/screening/approve')->assertRedirect('/screening');

        $this->assertSame(Application::SELECTION_TRAINEE, $accepted->fresh()->selection);
        $this->assertEquals(88, $accepted->fresh()->screening_score);
        $this->assertSame(1, $accepted->fresh()->screening_rank);
        $this->assertSame(Application::SELECTION_REGRETTED, $regretted->fresh()->selection);
        Mail::assertQueued(ScreeningResultMail::class, fn ($m) => $m->accepted && $m->hasTo($accepted->user->email));
        Mail::assertQueued(ScreeningResultMail::class, fn ($m) => ! $m->accepted && $m->hasTo($regretted->user->email));
        Mail::assertQueued(MeasurementOpenedMail::class, fn ($m) => $m->kind === 'pre' && $m->hasTo($accepted->user->email));
        Mail::assertQueuedCount(3);
        $this->assertDatabaseHas('audit_logs', ['action' => 'screening.approved']);

        $this->actingAs($committee)->post('/screening/approve')->assertSessionHasErrors('approve');
        $this->actingAs($committee)->post("/screening/applications/{$regretted->id}/exclude", ['reason' => 'محاولة بعد الاعتماد'])->assertSessionHasErrors('reason');
        Mail::assertQueuedCount(3);

        $this->actingAs($accepted->user)->get('/status')->assertSee('قُبلتِ في البرنامج')->assertSee('88.00');
        $this->actingAs($regretted->user)->get('/status')->assertSee('نعتذر عن عدم قبولكِ');
    }

    public function test_attachments_download_only_for_the_board_and_are_audited(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('applications/cv.pdf', '%PDF-1.4');
        $application = $this->applicant('masters', 30, ['cv_file' => 'applications/cv.pdf']);

        $this->actingAs($application->user)->get("/screening/applications/{$application->id}/files/cv")->assertForbidden();
        $this->actingAs(User::factory()->committee()->create())->get("/screening/applications/{$application->id}/files/cv")->assertOk();
        $this->assertDatabaseHas('audit_logs', ['action' => 'application.file_downloaded']);
    }
}
