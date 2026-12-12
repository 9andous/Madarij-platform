<?php

namespace Tests\Feature\Research;

use App\Mail\ResearchNoticeMail;
use App\Models\Application;
use App\Models\Attendance;
use App\Models\Cohort;
use App\Models\Course;
use App\Models\Measurement;
use App\Models\Meeting;
use App\Models\Research;
use App\Models\ResearchVersion;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use ZipArchive;

class ResearchTest extends TestCase
{
    use RefreshDatabase;

    private Cohort $cohort;

    private int $seq = 0;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Mail::fake();
        $this->cohort = Cohort::factory()->create(['screening_approved_at' => now(), 'research_due_at' => now()->addDays(5)]);
        $this->cohort->makeCurrent();
    }

    private function trainee(): User
    {
        $this->seq++;
        $user = User::factory()->create();
        (new Application)->forceFill([
            'cohort_id' => $this->cohort->id, 'user_id' => $user->id, 'status' => Application::STATUS_SUBMITTED,
            'reference' => sprintf('MD-1448-%04d', $this->seq), 'full_name' => 'باحثة رقم '.$this->seq,
            'submitted_at' => now(), 'selection' => Application::SELECTION_TRAINEE,
        ])->save();

        return $user;
    }

    private function research(User $user, string $status = 'submitted', ?string $decision = null): Research
    {
        $research = new Research;
        $research->forceFill(['cohort_id' => $this->cohort->id, 'user_id' => $user->id, 'code' => 'R-'.str_pad((string) $user->id, 8, 'X'), 'status' => $status])->save();
        Storage::disk('local')->put('research/'.$research->id.'.pdf', '%PDF');
        (new ResearchVersion)->forceFill(['research_id' => $research->id, 'number' => 1, 'file_path' => 'research/'.$research->id.'.pdf', 'decision' => $decision])->save();

        return $research;
    }

    private function pdf(): UploadedFile
    {
        return UploadedFile::fake()->create('research.pdf', 200, 'application/pdf');
    }

    public function test_research_is_uploaded_once_before_the_due_date(): void
    {
        $user = $this->trainee();

        $this->actingAs($user)->post('/research', ['file' => $this->pdf()])->assertRedirect('/research');
        $this->actingAs($user)->post('/research', ['file' => $this->pdf()])->assertSessionHasErrors('file');

        $this->assertSame(1, ResearchVersion::query()->count());
    }

    public function test_upload_after_the_due_date_is_refused(): void
    {
        $this->cohort->forceFill(['research_due_at' => now()->subMinute()])->save();

        $this->actingAs($this->trainee())->post('/research', ['file' => $this->pdf()])->assertSessionHasErrors('file');
        $this->assertDatabaseCount('researches', 0);
    }

    public function test_the_committee_picks_exactly_ten_and_everyone_is_told(): void
    {
        $researches = collect(range(1, 12))->map(fn () => $this->research($this->trainee()));
        $committee = User::factory()->committee()->create();

        $this->actingAs($committee)->post('/research-admin/pick', ['ids' => $researches->take(10)->pluck('id')->all()])->assertSessionHasErrors('ids');
        $this->actingAs($committee)->get('/research-admin')->assertOk()->assertDontSee('اعتماد البحوث العشرة');
        $this->cohort->forceFill(['research_due_at' => now()->subMinute()])->save();
        $this->actingAs($committee)->get('/research-admin')->assertOk()->assertSee('اعتماد البحوث العشرة');

        $this->actingAs($committee)->post('/research-admin/pick', ['ids' => $researches->take(9)->pluck('id')->all()])->assertSessionHasErrors('ids');
        $this->actingAs($committee)->post('/research-admin/pick', ['ids' => $researches->take(10)->pluck('id')->all()])->assertSessionHasNoErrors();

        $this->assertSame(10, Research::query()->where('status', 'top10')->count());
        Mail::assertQueuedCount(12);
    }

    public function test_a_withdrawn_trainee_cannot_be_picked_or_win(): void
    {
        $this->cohort->forceFill(['research_due_at' => now()->subMinute()])->save();
        $researches = collect(range(1, 10))->map(fn () => $this->research($this->trainee()));
        $application = Application::query()->where('user_id', $researches[0]->user_id)->sole();
        $application->forceFill(['selection' => Application::SELECTION_WITHDRAWN])->save();

        $this->actingAs(User::factory()->committee()->create())->post('/research-admin/pick', ['ids' => $researches->pluck('id')->all()])->assertSessionHasErrors('ids');

        Research::query()->update(['status' => 'nominated']);
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->post('/research-admin/winners', ['ids' => $researches->take(3)->pluck('id')->all()])->assertSessionHasErrors('winners');
        $this->assertSame(0, Research::query()->where('status', 'winner')->count());
    }

    public function test_a_supervisor_decision_on_stale_data_is_refused(): void
    {
        $supervisor = User::factory()->create(['role' => 'supervisor']);
        $research = $this->research($this->trainee(), 'top10');
        $research->forceFill(['supervisor_id' => $supervisor->id])->save();

        // The other request approves right after this one has loaded the research.
        $raced = false;
        Research::retrieved(function (Research $r) use (&$raced) {
            if (! $raced) {
                $raced = true;
                Research::query()->toBase()->where('id', $r->id)->update(['status' => 'under_review']);
            }
        });
        $this->actingAs($supervisor)->post("/supervision/{$research->id}/decision", ['decision' => 'returned'])->assertStatus(409);

        $this->assertTrue($raced);
        $this->assertNull($research->latestVersion()->decision);
    }

    public function test_a_trainee_outside_the_ten_sees_no_supervision(): void
    {
        $user = $this->trainee();
        $this->research($user);

        $this->actingAs($user)->get('/research')->assertOk()->assertDontSee('جلسات الإشراف');
    }

    public function test_supervisor_sees_only_assigned_research_and_can_return_it(): void
    {
        $supervisor = User::factory()->create(['role' => 'supervisor']);
        $mine = $this->research($this->trainee(), 'top10');
        $other = $this->research($this->trainee(), 'top10');
        $mine->forceFill(['supervisor_id' => $supervisor->id])->save();

        $this->actingAs($supervisor)->get("/supervision/{$other->id}")->assertNotFound();
        $this->actingAs($supervisor)->post("/supervision/{$mine->id}/notes", ['paragraph' => 'ص 3', 'body' => 'وضّحي مشكلة البحث'])->assertRedirect();
        $this->actingAs($supervisor)->post("/supervision/{$mine->id}/decision", ['decision' => 'returned'])->assertRedirect();

        $owner = $mine->user;
        $this->actingAs($owner)->get('/research')->assertSee('وضّحي مشكلة البحث')->assertSee('رفع النسخة المعدلة');
        $this->actingAs($owner)->post('/research', ['file' => $this->pdf()])->assertRedirect('/research');
        $this->assertSame(2, $mine->versions()->count());
    }

    public function test_reviewer_never_sees_the_researcher_name(): void
    {
        $reviewer = User::factory()->create(['role' => 'reviewer']);
        $research = $this->research($this->trainee(), 'under_review', 'approved');
        $review = new Review;
        $review->forceFill(['research_id' => $research->id, 'reviewer_id' => $reviewer->id])->save();

        $this->actingAs($reviewer)->get("/reviews/{$review->id}")->assertOk()->assertSee($research->code)->assertDontSee('باحثة رقم');
        $this->actingAs($reviewer)->get("/reviews/{$review->id}/file")->assertOk()->assertDownload($research->code.'-v1.pdf');

        $this->actingAs($reviewer)->post("/reviews/{$review->id}", ['scores' => [1 => 5, 2 => 4, 3 => 4, 4 => 5, 5 => 5], 'recommendation' => 'nominate'])->assertRedirect('/reviews');
        $this->assertNotNull($review->fresh()->submitted_at);
    }

    public function test_three_winners_from_reviewed_research(): void
    {
        $pool = collect(range(1, 4))->map(fn () => $this->research($this->trainee(), 'nominated'));
        $admin = User::factory()->admin()->create();
        $underReview = $this->research($this->trainee(), 'under_review');

        $this->actingAs(User::factory()->committee()->create())->post('/research-admin/winners', ['ids' => $pool->take(3)->pluck('id')->all()])->assertForbidden();
        $this->actingAs($admin)->post('/research-admin/winners', ['ids' => $pool->take(2)->pluck('id')->all()])->assertSessionHasErrors('winners');
        $this->actingAs($admin)->post('/research-admin/winners', ['ids' => [$pool[0]->id, $pool[1]->id, $underReview->id]])->assertSessionHasErrors('winners');
        $this->actingAs($admin)->post('/research-admin/winners', ['ids' => $pool->take(3)->pluck('id')->all()])->assertSessionHasNoErrors();

        $this->assertSame(3, Research::query()->where('status', 'winner')->count());
        Mail::assertQueued(ResearchNoticeMail::class, 3);
    }

    public function test_program_certificate_needs_the_post_measurement(): void
    {
        $user = $this->trainee();
        $this->research($user);
        $course = new Course;
        $course->forceFill(['cohort_id' => $this->cohort->id, 'title' => 'دورة', 'position' => 1])->save();
        $meeting = new Meeting;
        $meeting->forceFill(['course_id' => $course->id, 'starts_at' => now()->subDays(2), 'ends_at' => now()->subDays(2)->addHour(), 'code' => '1111'])->save();
        (new Attendance)->forceFill(['meeting_id' => $meeting->id, 'user_id' => $user->id, 'ratings' => array_fill_keys(range(1, 6), 5)])->save();

        $this->actingAs($user)->get('/certificates/program')->assertForbidden();

        (new Measurement)->forceFill(['cohort_id' => $this->cohort->id, 'user_id' => $user->id, 'kind' => 'post', 'submitted_at' => now()])->save();
        $this->actingAs($user)->get('/certificates/program')->assertOk();
    }

    public function test_duplicate_ids_cannot_pass_as_ten(): void
    {
        $all = collect(range(1, 10))->map(fn () => $this->research($this->trainee()));
        $ids = array_merge($all->take(9)->pluck('id')->all(), [$all[0]->id]);
        $this->cohort->forceFill(['research_due_at' => now()->subMinute()])->save();

        $this->actingAs(User::factory()->committee()->create())->post('/research-admin/pick', ['ids' => $ids])->assertSessionHasErrors('ids');
        $this->assertSame(0, Research::query()->where('status', 'top10')->count());
    }

    public function test_committee_cannot_nominate_and_reviewer_cannot_submit_after_nomination(): void
    {
        $reviewer = User::factory()->create(['role' => 'reviewer']);
        $research = $this->research($this->trainee(), 'under_review', 'approved');
        $review = new Review;
        $review->forceFill(['research_id' => $research->id, 'reviewer_id' => $reviewer->id, 'submitted_at' => now(), 'scores' => [1 => 5]])->save();

        $this->actingAs(User::factory()->committee()->create())->post("/research-admin/{$research->id}/nominate")->assertForbidden();

        $late = new Review;
        $late->forceFill(['research_id' => $research->id, 'reviewer_id' => User::factory()->create(['role' => 'reviewer'])->id])->save();
        $research->forceFill(['status' => 'nominated'])->save();
        $this->actingAs(User::query()->find($late->reviewer_id))->post("/reviews/{$late->id}", ['scores' => [1 => 5, 2 => 4, 3 => 4, 4 => 5, 5 => 5], 'recommendation' => 'nominate'])->assertStatus(409);
    }

    public function test_author_name_is_removed_from_an_uploaded_pdf(): void
    {
        if (trim((string) shell_exec('command -v qpdf')) === '') {
            $this->markTestSkipped('qpdf is not installed here');
        }
        config(['madarij.research.scrub_pdf' => true]);
        $pdf = "%PDF-1.4\n1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n2 0 obj\n<< /Type /Pages /Kids [3 0 R] /Count 1 >>\nendobj\n3 0 obj\n<< /Type /Page /Parent 2 0 R /MediaBox [0 0 200 200] >>\nendobj\n4 0 obj\n<< /Author (Huda Alharbi) /Title (Research) >>\nendobj\ntrailer\n<< /Root 1 0 R /Info 4 0 R /Size 5 >>\n%%EOF\n";
        $file = UploadedFile::fake()->createWithContent('research.pdf', $pdf);

        $this->actingAs($this->trainee())->post('/research', ['file' => $file])->assertSessionHasNoErrors();

        $stored = Storage::disk('local')->get(ResearchVersion::query()->latest('id')->value('file_path'));
        $this->assertStringNotContainsString('Huda', $stored);
        $this->assertStringStartsWith('%PDF', $stored);
    }

    public function test_pdf_comments_with_an_author_are_refused(): void
    {
        if (trim((string) shell_exec('command -v qpdf')) === '') {
            $this->markTestSkipped('qpdf is not installed here');
        }
        config(['madarij.research.scrub_pdf' => true]);
        $pdf = "%PDF-1.4\n1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n2 0 obj\n<< /Type /Pages /Kids [3 0 R] /Count 1 >>\nendobj\n3 0 obj\n<< /Type /Page /Parent 2 0 R /MediaBox [0 0 200 200] /Annots [4 0 R] >>\nendobj\n4 0 obj\n<< /Type /Annot /Subtype /Text /Rect [0 0 10 10] /T (Huda Alharbi) /Contents (note) >>\nendobj\ntrailer\n<< /Root 1 0 R /Size 5 >>\n%%EOF\n";

        $this->actingAs($this->trainee())->post('/research', ['file' => UploadedFile::fake()->createWithContent('research.pdf', $pdf)])->assertSessionHasErrors('file');
        $this->assertSame(0, Research::query()->count());
    }

    public function test_pdf_is_refused_when_it_cannot_be_cleaned(): void
    {
        config(['madarij.research.scrub_pdf' => true, 'madarij.research.qpdf' => '/nonexistent/qpdf']);
        $file = UploadedFile::fake()->createWithContent('research.pdf', "%PDF-1.4\n%%EOF\n");

        $this->actingAs($this->trainee())->post('/research', ['file' => $file])->assertSessionHasErrors('file');
        $this->assertSame(0, Research::query()->count());
    }

    public function test_pdf_with_scripts_is_refused(): void
    {
        $file = UploadedFile::fake()->createWithContent('research.pdf', "%PDF-1.4\n1 0 obj << /S /JavaScript /JS (app.alert(1)) >> endobj\n%%EOF\n");

        $this->actingAs($this->trainee())->post('/research', ['file' => $file])->assertSessionHasErrors('file');
        $this->assertSame(0, Research::query()->count());
    }

    public function test_author_is_removed_from_a_word_file(): void
    {
        if (class_exists(ZipArchive::class) === false) {
            $this->markTestSkipped('zip extension not installed');
        }
        $path = tempnam(sys_get_temp_dir(), 'docx');
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::OVERWRITE);
        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"/>');
        $zip->addFromString('word/document.xml', '<w:document><w:ins w:author="Huda Alharbi" w:id="1"/></w:document>');
        $zip->addFromString('docProps/core.xml', '<cp:coreProperties><dc:creator>Huda Alharbi</dc:creator><cp:lastModifiedBy>Huda</cp:lastModifiedBy></cp:coreProperties>');
        $zip->addFromString('word/footnotes.xml', '<w:footnotes><w:del w:author="Huda Alharbi" w:id="2"/></w:footnotes>');
        $zip->addFromString('word/people.xml', '<w15:people><w15:person w15:author="Huda Alharbi"><w15:presenceInfo w15:providerId="AD" w15:userId="huda@example.com"/></w15:person></w15:people>');
        $zip->close();

        $this->actingAs($this->trainee())->post('/research', ['file' => new UploadedFile($path, 'research.docx', null, null, true)])->assertSessionHasNoErrors();

        $stored = Storage::disk('local')->path(ResearchVersion::query()->latest('id')->value('file_path'));
        $out = new ZipArchive;
        $out->open($stored);
        $this->assertStringNotContainsString('Huda', (string) $out->getFromName('docProps/core.xml'));
        foreach (['word/document.xml', 'word/footnotes.xml', 'word/people.xml'] as $part) {
            $this->assertStringNotContainsString('huda', strtolower((string) $out->getFromName($part)));
        }
        $out->close();
    }
}
