<?php

namespace Tests\Feature\Reports;

use App\Mail\ResearchNoticeMail;
use App\Models\Application;
use App\Models\Cohort;
use App\Models\TestAttempt;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ReportsTest extends TestCase
{
    use RefreshDatabase;

    private Cohort $cohort;

    protected function setUp(): void
    {
        parent::setUp();
        $this->cohort = Cohort::factory()->create(['screening_approved_at' => now()]);
        $this->cohort->makeCurrent();
        foreach ([['MD-1448-0001', Application::SELECTION_TRAINEE, '=SUM(A1)'], ['MD-1448-0002', Application::SELECTION_REGRETTED, 'متقدمة']] as [$ref, $sel, $name]) {
            (new Application)->forceFill(['cohort_id' => $this->cohort->id, 'user_id' => User::factory()->create()->id, 'status' => Application::STATUS_SUBMITTED, 'reference' => $ref, 'full_name' => $name, 'submitted_at' => now(), 'selection' => $sel, 'meets_requirements' => true])->save();
        }
    }

    public function test_admin_exports_every_report_and_formulas_are_neutralised(): void
    {
        $admin = User::factory()->admin()->create();

        foreach (['applications', 'trainees', 'test', 'attendance', 'evaluations', 'assignments', 'judging'] as $report) {
            $this->actingAs($admin)->get("/reports/export/{$report}")->assertOk();
        }

        $csv = $this->actingAs($admin)->get('/reports/export/applications')->streamedContent();
        $this->assertStringContainsString("'=SUM(A1)", $csv);
    }

    public function test_committee_exports_screening_only(): void
    {
        $committee = User::factory()->committee()->create();

        $this->actingAs($committee)->get('/reports/export/applications')->assertOk();
        $this->actingAs($committee)->get('/reports/export/attendance')->assertForbidden();
        $this->actingAs($committee)->get('/reports/final')->assertForbidden();
        $this->actingAs(User::factory()->create())->get('/reports')->assertForbidden();
    }

    public function test_passed_count_uses_the_pass_mark_of_the_cohort(): void
    {
        $this->cohort->forceFill(['screening' => ['pass_mark' => 30]])->save();
        foreach (Application::query()->pluck('id') as $i => $id) {
            (new TestAttempt)->forceFill(['application_id' => $id, 'question_ids' => range(1, 40), 'started_at' => now(), 'deadline_at' => now(), 'finished_at' => now(), 'score' => [28, 32][$i]])->save();
        }

        $this->actingAs(User::factory()->admin()->create())->get('/reports')->assertOk()->assertViewHas('summary', fn ($s) => $s['passed'] === 1);
    }

    public function test_final_report_and_bulk_notice(): void
    {
        Mail::fake();
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get('/reports/final')->assertOk()->assertSee('من التقديم إلى التكريم');
        $this->actingAs($admin)->post('/reports/notice', ['group' => 'trainees', 'subject' => 'تنبيه', 'body' => 'موعد اللقاء الأول غداً'])->assertRedirect();

        Mail::assertQueuedCount(1);
        Mail::assertQueued(ResearchNoticeMail::class);
    }
}
