<?php

namespace Tests\Feature\Apply;

use App\Mail\ApplicationReceivedMail;
use App\Models\Application;
use App\Models\Cohort;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ApplicationFormTest extends TestCase
{
    use RefreshDatabase;

    private Cohort $cohort;

    private User $applicant;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');

        $this->cohort = Cohort::factory()->create(['hijri_year' => '1448']);
        $this->cohort->makeCurrent();
        $this->applicant = User::factory()->create(['email' => 'applicant@example.test']);
    }

    /**
     * @return array<string, mixed>
     */
    private function validAnswers(array $overrides = []): array
    {
        return array_merge([
            'action' => 'submit',
            'national_id' => '1234567890',
            'full_name' => 'نورة محمد عبدالله السالم',
            'age' => 28,
            'mobile' => '0500000001',
            'mobile_alt' => '0500000002',
            'qualification' => 'masters',
            'grade' => 'excellent',
            'specialization' => 'sharia',
            'prior_courses' => '1',
            'employment' => 'unemployed',
            'field' => 'fiqh',
            'topic_idea' => 'أثر القواعد الفقهية في النوازل المعاصرة',
            'pledge_attendance' => '1',
            'pledge_commitment' => '1',
            'pledge_conduct' => '1',
            'qualification_file' => UploadedFile::fake()->create('degree.pdf', 200, 'application/pdf'),
            'cv_file' => UploadedFile::fake()->create('cv.pdf', 200, 'application/pdf'),
        ], $overrides);
    }

    private function startDraft(?User $user = null): void
    {
        $this->actingAs($user ?? $this->applicant)->post('/apply/nationality', ['nationality' => 'saudi', 'pledge_data' => '1']);
    }

    public function test_applying_requires_sign_in_and_the_applicant_role(): void
    {
        $this->get('/apply')->assertRedirect('/login');

        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->get('/apply')->assertForbidden();
    }

    public function test_non_saudi_gets_an_apology_and_no_application(): void
    {
        $this->actingAs($this->applicant)
            ->post('/apply/nationality', ['nationality' => 'other'])
            ->assertOk()
            ->assertSee('للمتقدمات السعوديات فقط');

        $this->assertSame(0, Application::query()->count());
    }

    public function test_saudi_starts_a_draft_and_sees_the_form(): void
    {
        $this->startDraft();

        $this->assertSame(Application::STATUS_DRAFT, Application::query()->sole()->status);
        $this->get('/apply')->assertRedirect('/apply/form');
        $this->get('/apply/form')->assertOk()->assertSee('البيانات الشخصية');
    }

    public function test_nothing_can_be_entered_before_accepting_the_privacy_policy(): void
    {
        $this->actingAs($this->applicant)->get('/apply')->assertOk()->assertSee('سياسة الخصوصية وشروط الاستخدام');
        $this->post('/apply/nationality', ['nationality' => 'saudi'])->assertSessionHasErrors('pledge_data');
        $this->assertDatabaseCount('applications', 0);

        // A draft started before this step existed must accept it too.
        (new Application)->forceFill(['cohort_id' => $this->cohort->id, 'user_id' => $this->applicant->id])->save();
        $this->get('/apply')->assertOk();
        $this->get('/apply/form')->assertRedirect('/apply');
        $this->postJson('/apply/autosave', ['full_name' => 'نورة'])->assertForbidden();
        $this->post('/apply/form', $this->validAnswers())->assertForbidden();

        $this->startDraft();
        $this->get('/apply/form')->assertOk();
        $this->assertTrue(Application::query()->sole()->pledge_data);
        $this->assertDatabaseHas('audit_logs', ['action' => 'application.privacy_accepted']);
    }

    public function test_a_partial_draft_can_be_saved(): void
    {
        $this->startDraft();

        $this->post('/apply/form', ['action' => 'save', 'full_name' => 'نورة محمد عبدالله السالم', 'age' => 28])
            ->assertRedirect('/apply/form');

        $draft = Application::query()->sole();
        $this->assertSame('نورة محمد عبدالله السالم', $draft->full_name);
        $this->assertTrue($draft->isDraft());
    }

    public function test_autosave_stores_a_field(): void
    {
        $this->startDraft();

        $this->postJson('/apply/autosave', ['mobile' => '0500000001'])->assertOk()->assertJson(['saved' => true]);

        $this->assertSame('0500000001', Application::query()->sole()->mobile);
    }

    public function test_full_submission(): void
    {
        Mail::fake();
        $this->startDraft();

        $this->post('/apply/form', $this->validAnswers())->assertRedirect('/status');

        $application = Application::query()->sole();
        $this->assertSame(Application::STATUS_SUBMITTED, $application->status);
        $this->assertSame('MD-1448-0001', $application->reference);
        $this->assertTrue($application->meets_requirements);
        $this->assertSame('1234567890', $application->national_id);

        $raw = DB::table('applications')->value('national_id');
        $this->assertStringNotContainsString('1234567890', $raw);
        $this->assertSame(Application::hashNationalId('1234567890'), $application->national_id_hash);

        Storage::disk('local')->assertExists($application->qualification_file);
        Storage::disk('local')->assertExists($application->cv_file);
        $this->assertStringNotContainsString('degree', $application->qualification_file);

        $this->assertDatabaseHas('audit_logs', ['action' => 'application.submitted', 'subject_id' => $application->id]);
        $this->get('/status')->assertOk()->assertSee('MD-1448-0001');
        Mail::assertSent(ApplicationReceivedMail::class, fn ($mail) => $mail->hasTo('applicant@example.test') && $mail->reference === 'MD-1448-0001');
    }

    public function test_field_rules(): void
    {
        $this->startDraft();

        $this->post('/apply/form', $this->validAnswers([
            'national_id' => '2234567890',
            'full_name' => 'نورة محمد',
            'mobile_alt' => '0500000001',
            'topic_idea' => str_repeat('كلمة ', 51),
            'pledge_conduct' => '0',
        ]))->assertSessionHasErrors(['national_id', 'full_name', 'mobile_alt', 'topic_idea', 'pledge_conduct']);

        $this->assertTrue(Application::query()->sole()->isDraft());
    }

    public function test_files_are_checked(): void
    {
        $this->startDraft();

        $this->post('/apply/form', $this->validAnswers([
            'qualification_file' => UploadedFile::fake()->create('degree.exe', 10, 'application/x-msdownload'),
            'cv_file' => UploadedFile::fake()->create('cv.pdf', 6000, 'application/pdf'),
        ]))->assertSessionHasErrors(['qualification_file', 'cv_file']);
    }

    public function test_the_same_national_id_cannot_apply_twice_in_a_cohort(): void
    {
        $this->startDraft();
        $this->post('/apply/form', $this->validAnswers());

        $other = User::factory()->create();
        $this->startDraft($other);

        $this->post('/apply/form', $this->validAnswers(['mobile' => '0500000003', 'mobile_alt' => '0500000004']))
            ->assertSessionHasErrors('national_id');
    }

    public function test_submitted_application_cannot_be_edited(): void
    {
        $this->startDraft();
        $this->post('/apply/form', $this->validAnswers());

        $this->post('/apply/form', ['action' => 'save', 'full_name' => 'اسم مختلف تماما هنا الآن'])->assertForbidden();
        $this->get('/apply/form')->assertRedirect('/status');
        $this->assertSame('نورة محمد عبدالله السالم', Application::query()->sole()->full_name);
    }

    public function test_cap_closes_the_form(): void
    {
        $this->cohort->forceFill(['application_cap' => 1])->save();

        $this->startDraft();
        $this->post('/apply/form', $this->validAnswers())->assertRedirect('/status');

        $late = User::factory()->create();
        $this->actingAs($late)->get('/apply')->assertOk()->assertSee('اكتمل عدد المتقدمات');

        // An excluded application frees its place, and its reference is not reused.
        Application::query()->sole()->forceFill(['excluded_at' => now()])->save();
        $this->startDraft($late);
        $this->post('/apply/form', $this->validAnswers(['national_id' => '1098765432']))->assertRedirect('/status')->assertSessionHasNoErrors();
        $this->assertSame(2, Application::query()->distinct()->count('reference'));
    }

    public function test_submission_is_refused_after_the_window_closes(): void
    {
        $this->startDraft();

        $this->travelTo($this->cohort->application_closes_at->copy()->addMinute());

        $this->post('/apply/form', $this->validAnswers())->assertSessionHasErrors('action');
        $this->assertTrue(Application::query()->sole()->isDraft());
    }

    public function test_requirements_flag(): void
    {
        $cases = [
            [['qualification' => 'bachelor', 'wrote_research' => '0'], false],
            [['qualification' => 'bachelor', 'wrote_research' => '1'], true],
            [['specialization' => 'other'], false],
            [['specialization' => 'other', 'employment' => 'employed', 'presidency_employee' => '1'], true],
        ];

        foreach ($cases as $i => [$answers, $expected]) {
            $user = User::factory()->create();
            $this->startDraft($user);

            $this->post('/apply/form', $this->validAnswers(array_merge($answers, [
                'national_id' => '10000000'.str_pad((string) $i, 2, '0', STR_PAD_LEFT),
                'mobile' => '05100000'.str_pad((string) $i, 2, '0', STR_PAD_LEFT),
                'mobile_alt' => '05200000'.str_pad((string) $i, 2, '0', STR_PAD_LEFT),
            ])))->assertRedirect('/status');

            $this->assertSame($expected, Application::query()->where('user_id', $user->id)->sole()->meets_requirements, "case {$i}");
        }
    }

    public function test_form_is_closed_without_a_scheduled_cohort(): void
    {
        $this->cohort->forceFill(['application_opens_at' => null, 'application_closes_at' => null])->save();

        $this->actingAs($this->applicant)->get('/apply')->assertOk()->assertSee('لم يُفتح التقديم بعد');
    }
}
