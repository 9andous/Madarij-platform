<?php

namespace Tests\Feature\Admin;

use App\Models\Application;
use App\Models\Cohort;
use App\Models\TestAttempt;
use App\Models\TestQuestion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CohortSettingsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->admin = User::factory()->admin()->create();
    }

    private function csv(int $rows, string $bad = ''): UploadedFile
    {
        $lines = ['العبارة,الإجابة'];
        for ($i = 1; $i <= $rows; $i++) {
            $lines[] = 'عبارة تجريبية '.$i.','.($i % 2 ? 'صح' : 'خطأ');
        }
        if ($bad !== '') {
            $lines[] = $bad;
        }

        return UploadedFile::fake()->createWithContent('bank.csv', implode("\n", $lines));
    }

    public function test_only_admins_reach_the_settings(): void
    {
        $this->actingAs(User::factory()->committee()->create())->get('/admin/cohort')->assertForbidden();
        $this->actingAs(User::factory()->create())->get('/admin/cohort')->assertForbidden();
        $this->actingAs($this->admin)->get('/admin/cohort')->assertOk()->assertSee('إعدادات الدفعة والاختبار');
    }

    public function test_first_save_creates_the_current_cohort_in_riyadh_time(): void
    {
        $this->actingAs($this->admin)->post('/admin/cohort', [
            'name' => 'الدفعة الأولى',
            'hijri_year' => '1448',
            'application_opens_at' => '2026-12-10T08:00',
            'application_closes_at' => '2026-12-17T08:00',
            'application_cap' => 300,
        ])->assertRedirect('/admin/cohort');

        $cohort = Cohort::current();
        $this->assertSame('الدفعة الأولى', $cohort->name);
        $this->assertSame('2026-12-10 05:00:00', $cohort->application_opens_at->utc()->format('Y-m-d H:i:s'));
        $this->assertSame(300, $cohort->application_cap);
        $this->assertDatabaseHas('audit_logs', ['action' => 'cohort.settings_saved', 'subject_id' => $cohort->id]);
    }

    public function test_opening_and_cap_lock_once_applications_open(): void
    {
        $cohort = Cohort::factory()->create();
        $cohort->makeCurrent();
        $closes = $cohort->application_closes_at->copy()->addDay()->timezone('Asia/Riyadh')->format('Y-m-d\TH:i');

        $this->actingAs($this->admin)->post('/admin/cohort', [
            'name' => 'الدفعة',
            'hijri_year' => '1448',
            'application_cap' => 500,
            'application_closes_at' => $closes,
        ])->assertSessionHasErrors('application_cap');

        $this->actingAs($this->admin)->post('/admin/cohort', [
            'name' => 'الدفعة',
            'hijri_year' => '1448',
            'application_closes_at' => $closes,
        ])->assertSessionHasNoErrors();

        $this->assertSame(300, $cohort->fresh()->application_cap);
    }

    public function test_book_upload(): void
    {
        $cohort = Cohort::factory()->create();
        $cohort->makeCurrent();

        $this->actingAs($this->admin)->post('/admin/cohort/book', [
            'book' => UploadedFile::fake()->create('book.exe', 10, 'application/x-msdownload'),
        ])->assertSessionHasErrors('book');

        $this->actingAs($this->admin)->post('/admin/cohort/book', [
            'book' => UploadedFile::fake()->create('book.pdf', 100, 'application/pdf'),
        ])->assertRedirect('/admin/cohort');

        Storage::disk('local')->assertExists($cohort->fresh()->test_book_path);
    }

    public function test_question_bank_upload(): void
    {
        $cohort = Cohort::factory()->create();
        $cohort->makeCurrent();

        $this->actingAs($this->admin)->post('/admin/cohort/questions', ['questions' => $this->csv(10)])->assertSessionHasErrors('questions');
        $this->actingAs($this->admin)->post('/admin/cohort/questions', ['questions' => $this->csv(40, 'عبارة,ربما')])->assertSessionHasErrors('questions');
        $this->assertSame(0, TestQuestion::query()->count());

        $this->actingAs($this->admin)->post('/admin/cohort/questions', ['questions' => $this->csv(42)])->assertRedirect('/admin/cohort');

        $this->assertSame(42, TestQuestion::query()->where('cohort_id', $cohort->id)->count());
        $this->assertTrue(TestQuestion::query()->where('statement', 'عبارة تجريبية 1')->value('answer'));
        $this->assertDatabaseHas('audit_logs', ['action' => 'cohort.questions_replaced']);
    }

    public function test_bank_cannot_be_replaced_after_a_test_starts(): void
    {
        $cohort = Cohort::factory()->create();
        $cohort->makeCurrent();
        $applicant = User::factory()->create();

        $application = new Application;
        $application->forceFill(['cohort_id' => $cohort->id, 'user_id' => $applicant->id, 'status' => Application::STATUS_SUBMITTED])->save();
        TestAttempt::query()->create([
            'application_id' => $application->id,
            'question_ids' => [],
            'started_at' => now(),
            'deadline_at' => now()->addHour(),
        ]);

        $this->actingAs($this->admin)->post('/admin/cohort/questions', ['questions' => $this->csv(42)])->assertSessionHasErrors('questions');
    }
}
