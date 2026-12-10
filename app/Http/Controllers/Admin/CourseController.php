<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\ResearchNoticeMail;
use App\Models\Application;
use App\Models\Attendance;
use App\Models\Cohort;
use App\Models\Course;
use App\Models\Meeting;
use App\Support\Attendance\Rate;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

/**
 * Courses and meetings (الدورات واللقاءات) and attendance with evaluation
 * (الحضور والتقييم وتقرير المدرب) for the administration.
 */
class CourseController extends Controller
{
    private const TZ = 'Asia/Riyadh';

    public function index(): View
    {
        $cohort = $this->cohort();

        return view('admin.courses.index', [
            'cohort' => $cohort,
            'courses' => Course::query()->where('cohort_id', $cohort->id)->withCount('meetings')->orderBy('position')->get(),
        ]);
    }

    public function seed(): RedirectResponse
    {
        $cohort = $this->cohort();
        abort_if(Course::query()->where('cohort_id', $cohort->id)->exists(), 409);

        foreach ((array) config('madarij.courses') as $i => $course) {
            (new Course)->forceFill(['cohort_id' => $cohort->id, 'title' => $course['title'], 'trainer' => $course['trainer'] ?? null, 'position' => $i + 1])->save();
        }
        Audit::record('courses.seeded', $cohort);

        return back()->with('status', 'أُضيفت الدورات الثماني.');
    }

    public function store(Request $request): RedirectResponse
    {
        $cohort = $this->cohort();
        $data = $request->validate(['title' => ['required', 'string', 'max:200'], 'trainer' => ['nullable', 'string', 'max:120'], 'trainer_email' => ['nullable', 'email', 'max:190']]);

        $course = new Course;
        $course->forceFill($data + ['cohort_id' => $cohort->id, 'position' => Course::query()->where('cohort_id', $cohort->id)->max('position') + 1])->save();
        Audit::record('course.created', $course);

        return back()->with('status', 'أُضيفت الدورة.');
    }

    public function show(Course $course): View
    {
        $this->ensureInCohort($course);
        $course->load('meetings');
        $questions = (array) config('madarij.attendance.questions');
        $answers = Attendance::query()->whereIn('meeting_id', $course->meetings->pluck('id'))->get();

        $averages = [];
        foreach ($questions as $i => $q) {
            $values = $answers->map(fn (Attendance $a) => (int) ($a->ratings[(string) ($i + 1)] ?? 0))->filter();
            $averages[] = ['text' => $q['text'], 'about' => $q['about'], 'count' => $values->count(), 'avg' => $values->isEmpty() ? null : round($values->avg(), 2),
                'dist' => array_map(fn ($v) => $values->filter(fn ($x) => $x === $v)->count(), [1 => 1, 2 => 2, 3 => 3, 4 => 4, 5 => 5])];
        }

        $trainees = Application::query()->where('cohort_id', $course->cohort_id)->where('selection', Application::SELECTION_TRAINEE)->orderBy('full_name')->get();
        $cohort = $this->cohort();

        return view('admin.courses.show', [
            'course' => $course,
            'averages' => $averages,
            'notes' => $answers->pluck('note')->filter()->shuffle()->values(),
            'attendees' => $answers->pluck('user_id')->unique()->count(),
            'rates' => $trainees->map(fn (Application $a) => ['name' => $a->full_name, 'rate' => Rate::for($cohort, $a->user_id)]),
            'tz' => self::TZ,
        ]);
    }

    public function report(Course $course): View
    {
        $data = $this->show($course)->getData();

        return view('admin.courses.report', $data);
    }

    public function trainer(Request $request, Course $course): RedirectResponse
    {
        $this->ensureInCohort($course);
        $data = $request->validate(['trainer' => ['nullable', 'string', 'max:120'], 'trainer_email' => ['nullable', 'email', 'max:190']]);
        $course->forceFill($data)->save();
        Audit::record('course.trainer_saved', $course);

        return back()->with('status', 'حُفظت بيانات المدرب.');
    }

    /**
     * The trainer gets the course's figures only: meetings, attendance and the
     * average of each evaluation question. No names and no free-text notes.
     */
    public function sendReport(Course $course): RedirectResponse
    {
        $data = $this->show($course)->getData();
        abort_if(blank($course->trainer_email), 422, 'أضيفي بريد المدرب أولاً.');

        $trainees = count($data['rates']);
        $lines = [
            'السلام عليكم، هذا ملخص دورة «'.$course->title.'» في برنامج «مدارج لإعداد الباحثات».',
            'عدد اللقاءات: '.$course->meetings->count().'.',
            'حضرت الدورة '.$data['attendees'].' من '.$trainees.' متدربة.',
        ];
        foreach ($data['averages'] as $row) {
            $lines[] = $row['text'].': '.($row['avg'] === null ? 'لا تقييمات' : number_format($row['avg'], 2).' من 5 ('.$row['count'].' تقييماً)');
        }
        $lines[] = 'شكراً لكم على جهدكم.';

        Mail::to($course->trainer_email)->queue(new ResearchNoticeMail('تقرير دورة «'.$course->title.'» — برنامج مدارج', $lines));
        $course->forceFill(['report_sent_at' => now()])->save();
        Audit::record('course.report_sent', $course);

        return back()->with('status', 'أُرسل التقرير إلى المدرب.');
    }

    public function storeMeeting(Request $request, Course $course): RedirectResponse
    {
        $this->ensureInCohort($course);
        $data = $request->validate([
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'zoom_url' => ['nullable', 'url:https', 'max:500'],
        ]);

        $meeting = new Meeting;
        $meeting->forceFill([
            'course_id' => $course->id,
            'starts_at' => Carbon::parse($data['starts_at'], self::TZ)->utc(),
            'ends_at' => Carbon::parse($data['ends_at'], self::TZ)->utc(),
            'zoom_url' => $data['zoom_url'] ?? null,
            'code' => Meeting::newCode(),
        ])->save();
        Audit::record('meeting.created', $meeting);

        return back()->with('status', 'أُضيف اللقاء.');
    }

    public function newCode(Meeting $meeting): RedirectResponse
    {
        $this->ensureInCohort($meeting->course);
        $meeting->forceFill(['code' => Meeting::newCode()])->save();
        Audit::record('meeting.code_changed', $meeting);

        return back()->with('status', 'وُلّد رمز جديد للقاء.');
    }

    public function close(Meeting $meeting): RedirectResponse
    {
        $this->ensureInCohort($meeting->course);
        $meeting->forceFill(['closed_at' => now()])->save();
        Audit::record('meeting.closed', $meeting);

        return back()->with('status', 'أُغلق تسجيل الحضور لهذا اللقاء.');
    }

    public function uploadKit(Request $request, Course $course): RedirectResponse
    {
        $this->ensureInCohort($course);
        $request->validate([
            'kit' => ['nullable', 'file', 'max:51200', 'mimes:pdf,ppt,pptx'],
            'kit_visible' => ['required', 'boolean'],
        ]);

        $fields = ['kit_visible' => $request->boolean('kit_visible')];
        if ($request->hasFile('kit')) {
            if ($course->kit_path) {
                Storage::disk('local')->delete($course->kit_path);
            }
            $fields['kit_path'] = $request->file('kit')->store('kits', 'local');
        }
        $course->forceFill($fields)->save();
        Audit::record('course.kit_saved', $course, ['visible' => $fields['kit_visible']]);

        return back()->with('status', 'حُفظت الحقيبة التدريبية.');
    }

    private function cohort(): Cohort
    {
        return Cohort::current() ?? abort(404);
    }

    private function ensureInCohort(Course $course): void
    {
        abort_unless($course->cohort_id === $this->cohort()->id, 404);
    }
}
