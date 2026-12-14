<?php

namespace Tests\Feature\Courses;

use App\Models\Application;
use App\Models\Attendance;
use App\Models\Cohort;
use App\Models\Course;
use App\Models\Meeting;
use App\Models\User;
use App\Support\Attendance\Rate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AttendanceTest extends TestCase
{
    use RefreshDatabase;

    private Cohort $cohort;

    private Course $course;

    private User $trainee;

    private int $seq = 0;

    protected function setUp(): void
    {
        parent::setUp();

        $this->cohort = Cohort::factory()->create(['screening_approved_at' => now()]);
        $this->cohort->makeCurrent();
        $this->course = new Course;
        $this->course->forceFill(['cohort_id' => $this->cohort->id, 'title' => 'منهجية البحث', 'trainer' => 'مدربة', 'position' => 1])->save();
        $this->trainee = $this->person(Application::SELECTION_TRAINEE);
    }

    private function person(string $selection): User
    {
        $this->seq++;
        $user = User::factory()->create();
        (new Application)->forceFill([
            'cohort_id' => $this->cohort->id, 'user_id' => $user->id, 'status' => Application::STATUS_SUBMITTED,
            'reference' => sprintf('MD-1448-%04d', $this->seq), 'full_name' => 'متدربة '.$this->seq,
            'submitted_at' => now(), 'selection' => $selection,
        ])->save();

        return $user;
    }

    private function meeting(string $start, string $end, ?string $closed = null): Meeting
    {
        $meeting = new Meeting;
        $meeting->forceFill(['course_id' => $this->course->id, 'starts_at' => now()->modify($start), 'ends_at' => now()->modify($end), 'code' => '4821', 'closed_at' => $closed ? now() : null, 'zoom_url' => 'https://zoom.us/j/1'])->save();

        return $meeting;
    }

    private function ratings(): array
    {
        return array_fill_keys(range(1, 6), 4);
    }

    public function test_wrong_code_is_refused_and_nothing_recorded(): void
    {
        $meeting = $this->meeting('-30 minutes', '+30 minutes');

        $this->actingAs($this->trainee)->post("/attend/{$meeting->id}", ['code' => '1111', 'ratings' => $this->ratings()])->assertSessionHasErrors('code');

        $this->assertDatabaseCount('attendances', 0);
    }

    public function test_check_in_is_throttled_apart_from_other_pages(): void
    {
        $meeting = $this->meeting('-30 minutes', '+30 minutes');
        $this->actingAs($this->trainee);

        for ($i = 0; $i < 12; $i++) {
            $this->postJson('/measure/pre/autosave', ['ratings' => ['1' => 3]])->assertOk();
        }
        for ($i = 0; $i < 10; $i++) {
            $this->post("/attend/{$meeting->id}", ['code' => '1111'])->assertRedirect();
        }
        $this->post("/attend/{$meeting->id}", ['code' => '1111'])->assertTooManyRequests();
    }

    public function test_registration_after_the_window_is_refused(): void
    {
        $late = $this->meeting('-3 hours', '-2 hours');
        $closed = $this->meeting('-30 minutes', '+30 minutes', 'closed');

        $this->actingAs($this->trainee)->post("/attend/{$late->id}", ['code' => '4821', 'ratings' => $this->ratings()])->assertSessionHasErrors('code');
        $this->actingAs($this->trainee)->post("/attend/{$closed->id}", ['code' => '4821', 'ratings' => $this->ratings()])->assertSessionHasErrors('code');

        $this->assertDatabaseCount('attendances', 0);
    }

    public function test_right_code_without_the_evaluation_does_not_count(): void
    {
        $meeting = $this->meeting('-30 minutes', '+30 minutes');

        $this->actingAs($this->trainee)->post("/attend/{$meeting->id}", ['code' => '4821'])->assertSessionHasErrors('ratings.1');

        $this->assertDatabaseCount('attendances', 0);
    }

    public function test_right_code_with_the_full_evaluation_counts_and_updates_the_rate(): void
    {
        $meeting = $this->meeting('-50 minutes', '-5 minutes');

        $this->actingAs($this->trainee)->post("/attend/{$meeting->id}", ['code' => '4821', 'ratings' => $this->ratings(), 'note' => 'شرح واضح'])->assertRedirect('/journey');

        $this->assertDatabaseCount('attendances', 1);
        $this->assertSame(100.0, Rate::for($this->cohort, $this->trainee->id)['percent']);
        $this->actingAs($this->trainee)->get('/journey')->assertSee('100.00%');
    }

    public function test_rate_warns_when_one_more_absence_drops_below_the_threshold(): void
    {
        // Ten planned meetings allow one absence at 90%.
        for ($i = 0; $i < 9; $i++) {
            $this->meeting('+'.($i + 1).' days', '+'.($i + 1).' days 1 hour');
        }
        $this->meeting('-2 days', '-2 days +1 hour');

        $rate = Rate::for($this->cohort, $this->trainee->id);

        $this->assertSame(0.0, $rate['percent']);
        $this->assertSame('warning', $rate['state']);
    }

    public function test_trainer_report_shows_averages_without_names(): void
    {
        $meeting = $this->meeting('-2 hours', '-1 hour');
        foreach ([[5, 'ملاحظة أولى'], [3, null]] as [$value, $note]) {
            $user = $this->person(Application::SELECTION_TRAINEE);
            (new Attendance)->forceFill(['meeting_id' => $meeting->id, 'user_id' => $user->id, 'ratings' => array_fill_keys(range(1, 6), $value), 'note' => $note])->save();
        }

        $this->actingAs(User::factory()->admin()->create())->get("/admin/courses/{$this->course->id}/report")
            ->assertOk()->assertSee('4.00')->assertSee('ملاحظة أولى')->assertDontSee('متدربة 2');
    }

    public function test_kit_shows_to_accepted_trainees_only_when_visible(): void
    {
        Storage::fake('local');
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->post("/admin/courses/{$this->course->id}/kit", ['kit' => UploadedFile::fake()->create('kit.pdf', 100, 'application/pdf'), 'kit_visible' => '1'])->assertSessionHasNoErrors();

        $this->actingAs($this->trainee)->get('/journey')->assertSee('تنزيل الحقيبة التدريبية');
        $this->actingAs($this->trainee)->get("/journey/kits/{$this->course->id}")->assertOk();
        $this->actingAs($this->person(Application::SELECTION_REGRETTED))->get("/journey/kits/{$this->course->id}")->assertForbidden();

        $this->actingAs($admin)->post("/admin/courses/{$this->course->id}/kit", ['kit_visible' => '0']);
        $this->actingAs($this->trainee)->get("/journey/kits/{$this->course->id}")->assertNotFound();
    }

    public function test_admin_seeds_courses_and_adds_a_meeting_with_a_code(): void
    {
        Course::query()->delete();
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post('/admin/courses/seed')->assertRedirect();
        $this->assertSame(8, Course::query()->count());

        $course = Course::query()->orderBy('position')->first();
        $this->actingAs($admin)->post("/admin/courses/{$course->id}/meetings", ['starts_at' => '2027-01-10T19:00', 'ends_at' => '2027-01-10T21:00', 'zoom_url' => 'https://zoom.us/j/2'])->assertSessionHasNoErrors();
        $this->assertMatchesRegularExpression('/^\d{4}$/', Meeting::query()->sole()->code);
    }

    public function test_trainees_land_on_their_journey(): void
    {
        $this->actingAs($this->trainee)->get('/dashboard')->assertRedirect('/journey');
        $this->actingAs($this->person(Application::SELECTION_REGRETTED))->get('/journey')->assertForbidden();
    }

    public function test_meeting_code_guesses_are_limited(): void
    {
        $meeting = $this->meeting('-10 minutes', '+50 minutes');
        $ratings = array_fill_keys(range(1, count((array) config('madarij.attendance.questions'))), 5);

        foreach (['0000', '0001', '0002', '0003', '0004'] as $guess) {
            $this->actingAs($this->trainee)->post("/attend/{$meeting->id}", ['code' => $guess, 'ratings' => $ratings])->assertSessionHasErrors('code');
        }
        $this->actingAs($this->trainee)->post("/attend/{$meeting->id}", ['code' => '4821', 'ratings' => $ratings])->assertSessionHasErrors('code');

        $this->assertSame(0, Attendance::query()->count());
    }
}
