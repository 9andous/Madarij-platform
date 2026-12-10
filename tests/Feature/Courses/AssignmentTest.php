<?php

namespace Tests\Feature\Courses;

use App\Mail\AssignmentMail;
use App\Models\Application;
use App\Models\Assignment;
use App\Models\Cohort;
use App\Models\Course;
use App\Models\Meeting;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AssignmentTest extends TestCase
{
    use RefreshDatabase;

    private Cohort $cohort;

    private int $seq = 0;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Mail::fake();
        $this->cohort = Cohort::factory()->create(['screening_approved_at' => now()]);
        $this->cohort->makeCurrent();
    }

    private function trainee(): User
    {
        $this->seq++;
        $user = User::factory()->create();
        (new Application)->forceFill([
            'cohort_id' => $this->cohort->id, 'user_id' => $user->id, 'status' => Application::STATUS_SUBMITTED,
            'reference' => sprintf('MD-1448-%04d', $this->seq), 'full_name' => 'متدربة '.$this->seq,
            'submitted_at' => now(), 'selection' => Application::SELECTION_TRAINEE,
        ])->save();

        return $user;
    }

    private function assignment(string $due): Assignment
    {
        $assignment = new Assignment;
        $assignment->forceFill(['cohort_id' => $this->cohort->id, 'kind' => 'assignment', 'title' => 'التكليف الأول', 'due_at' => now()->modify($due)])->save();

        return $assignment;
    }

    public function test_admin_adds_an_assignment_and_trainees_are_notified(): void
    {
        $trainee = $this->trainee();

        $this->actingAs(User::factory()->admin()->create())->post('/admin/assignments', ['kind' => 'plan', 'title' => 'الخطة البحثية', 'due_at' => '2027-02-01T23:59'])->assertSessionHasNoErrors();

        $this->assertSame('plan', Assignment::query()->sole()->kind);
        Mail::assertQueued(AssignmentMail::class, fn ($m) => ! $m->reminder && $m->hasTo($trainee->email));
    }

    public function test_on_time_and_late_uploads(): void
    {
        $trainee = $this->trainee();
        $open = $this->assignment('+1 day');
        $past = $this->assignment('-1 hour');

        $this->actingAs($trainee)->post("/assignments/{$open->id}/submission", ['file' => UploadedFile::fake()->create('a.pdf', 50, 'application/pdf')])->assertRedirect('/journey');
        $this->actingAs($trainee)->post("/assignments/{$past->id}/submission", ['file' => UploadedFile::fake()->create('b.pdf', 50, 'application/pdf')])->assertRedirect('/journey');

        $this->assertFalse(Submission::query()->where('assignment_id', $open->id)->sole()->is_late);
        $this->assertTrue(Submission::query()->where('assignment_id', $past->id)->sole()->is_late);
        $this->actingAs(User::factory()->admin()->create())->get('/admin/assignments')->assertSee('متأخر');
    }

    public function test_reminder_goes_once_to_those_who_have_not_submitted(): void
    {
        $done = $this->trainee();
        $waiting = $this->trainee();
        $assignment = $this->assignment('+20 hours');
        (new Submission)->forceFill(['assignment_id' => $assignment->id, 'user_id' => $done->id, 'file_path' => 'x.pdf', 'submitted_at' => now()])->save();

        $this->artisan('madarij:assignment-reminders')->assertSuccessful();
        $this->artisan('madarij:assignment-reminders')->assertSuccessful();

        Mail::assertQueuedCount(1);
        Mail::assertQueued(AssignmentMail::class, fn ($m) => $m->reminder && $m->hasTo($waiting->email));
    }

    public function test_course_certificate_after_all_meetings_with_ninety_percent(): void
    {
        $trainee = $this->trainee();
        $course = new Course;
        $course->forceFill(['cohort_id' => $this->cohort->id, 'title' => 'دورة', 'position' => 1])->save();
        $meeting = new Meeting;
        $meeting->forceFill(['course_id' => $course->id, 'starts_at' => now()->subHours(3), 'ends_at' => now()->subHours(2), 'code' => '1234'])->save();

        $this->actingAs($trainee)->get('/certificates/courses')->assertForbidden();

        $meeting->attendances()->forceCreate(['user_id' => $trainee->id, 'ratings' => array_fill_keys(range(1, 6), 5)]);
        $this->actingAs($trainee)->get('/certificates/courses')->assertOk()->assertSee('شهادة إتمام الدورات')->assertSee('100.00%');
    }
}
