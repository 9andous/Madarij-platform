<?php

namespace Tests\Feature\Test;

use App\Models\Application;
use App\Models\Cohort;
use App\Models\TestAttempt;
use App\Models\TestQuestion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PassTestTest extends TestCase
{
    use RefreshDatabase;

    private Cohort $cohort;

    private User $applicant;

    private Application $application;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');

        $this->cohort = Cohort::factory()->create();
        $this->cohort->makeCurrent();
        $this->applicant = User::factory()->create();

        $this->application = new Application;
        $this->application->forceFill([
            'cohort_id' => $this->cohort->id,
            'user_id' => $this->applicant->id,
            'status' => Application::STATUS_SUBMITTED,
            'reference' => 'MD-1448-0001',
            'submitted_at' => now(),
        ])->save();

        TestQuestion::factory()->count(45)->create(['cohort_id' => $this->cohort->id]);
    }

    private function start(): TestAttempt
    {
        $this->actingAs($this->applicant)->post('/test/start')->assertRedirect('/test');

        return TestAttempt::query()->sole();
    }

    public function test_status_page_offers_the_book_and_the_test(): void
    {
        $this->actingAs($this->applicant)->get('/status')
            ->assertOk()
            ->assertSee('ابدئي الاختبار')
            ->assertSee('يُتاح الكتاب هنا قريباً');
    }

    public function test_a_draft_applicant_cannot_start(): void
    {
        $this->application->forceFill(['status' => Application::STATUS_DRAFT])->save();

        $this->actingAs($this->applicant)->post('/test/start')->assertForbidden();
    }

    public function test_starting_deals_forty_questions_in_a_random_order_once(): void
    {
        $attempt = $this->start();

        $this->assertCount(40, $attempt->question_ids);
        $this->assertCount(40, array_unique($attempt->question_ids));
        $this->assertEqualsWithDelta(40 * 60, $attempt->started_at->diffInSeconds($attempt->deadline_at), 1);

        $this->post('/test/start');
        $this->assertSame(1, TestAttempt::query()->count());
    }

    public function test_the_answer_key_never_reaches_the_page(): void
    {
        $attempt = $this->start();
        $question = TestQuestion::query()->find($attempt->question_ids[0]);

        $html = $this->get('/test')->assertOk()->assertSee($question->statement)->getContent();

        $this->assertStringNotContainsString('"answer"', $html);
        $this->assertStringNotContainsString('data-answer', $html);
    }

    public function test_answers_are_saved_and_scored_on_finish(): void
    {
        $attempt = $this->start();
        $ids = $attempt->question_ids;

        $correct = TestQuestion::query()->whereIn('id', array_slice($ids, 0, 10))->get()
            ->mapWithKeys(fn ($q) => [$q->id => $q->answer ? '1' : '0'])->all();
        $wrong = TestQuestion::query()->whereIn('id', array_slice($ids, 10, 5))->get()
            ->mapWithKeys(fn ($q) => [$q->id => $q->answer ? '0' : '1'])->all();

        $this->postJson('/test/answers', ['answers' => $correct + $wrong])->assertOk()->assertJson(['saved' => true]);

        $this->post('/test/answers', ['answers' => [$ids[20] => '1'], 'finish' => '1'])->assertRedirect('/status');

        $attempt->refresh();
        $this->assertTrue($attempt->isFinished());
        $expected = 10 + (TestQuestion::query()->find($ids[20])->answer ? 1 : 0);
        $this->assertSame($expected, $attempt->score);
        $this->assertDatabaseHas('audit_logs', ['action' => 'test.finished']);

        $this->get('/status')->assertSee('أدّيتِه');
        $this->postJson('/test/answers', ['answers' => [$ids[30] => '1']])->assertStatus(409);
    }

    public function test_questions_outside_the_attempt_are_ignored(): void
    {
        $attempt = $this->start();
        $outside = TestQuestion::query()->whereNotIn('id', $attempt->question_ids)->value('id');

        $this->postJson('/test/answers', ['answers' => [$outside => '1']])->assertOk();

        $this->assertDatabaseMissing('test_answers', ['test_question_id' => $outside]);
    }

    public function test_late_answers_are_refused_and_the_attempt_closes_itself(): void
    {
        $attempt = $this->start();

        $this->travel(41)->minutes();

        $this->postJson('/test/answers', ['answers' => [$attempt->question_ids[0] => '1']])->assertStatus(409);

        $attempt->refresh();
        $this->assertTrue($attempt->isFinished());
        $this->assertSame(0, $attempt->score);
        $this->assertTrue($attempt->finished_at->lessThanOrEqualTo($attempt->deadline_at));
    }

    public function test_too_small_a_bank_cannot_start(): void
    {
        TestQuestion::query()->limit(10)->update(['is_active' => false]);

        $this->actingAs($this->applicant)->post('/test/start')->assertRedirect('/status');

        $this->assertSame(0, TestAttempt::query()->count());
    }

    public function test_closed_test_window(): void
    {
        $this->cohort->forceFill(['test_closes_at' => now()->subMinute()])->save();

        $this->actingAs($this->applicant)->post('/test/start')->assertRedirect('/status');
        $this->assertSame(0, TestAttempt::query()->count());
    }

    public function test_book_download_is_for_submitted_applicants_only(): void
    {
        $path = UploadedFile::fake()->create('book.pdf', 100, 'application/pdf')->store('books', 'local');
        $this->cohort->forceFill(['test_book_path' => $path])->save();

        $this->actingAs($this->applicant)->get('/test/book')->assertOk();

        $other = User::factory()->create();
        $this->actingAs($other)->get('/test/book')->assertForbidden();
    }
}
