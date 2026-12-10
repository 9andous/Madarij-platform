<?php

namespace App\Http\Controllers\Trainee;

use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\Assignment;
use App\Models\Attendance;
use App\Models\Cohort;
use App\Models\Course;
use App\Models\Measurement;
use App\Models\Meeting;
use App\Models\Research;
use App\Models\Submission;
use App\Support\Attendance\Rate;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * «رحلتي»: the trainee's daily board, attendance with evaluation, and the
 * course kits. Accepted trainees only.
 */
class JourneyController extends Controller
{
    public function show(Request $request): View
    {
        $application = $this->trainee($request);
        $cohort = Cohort::current();
        $courses = Course::query()->where('cohort_id', $cohort->id)->with('meetings')->orderBy('position')->get();
        $meetings = $courses->flatMap->meetings;
        $mine = Attendance::query()->where('user_id', $request->user()->id)->pluck('meeting_id')->all();

        return view('trainee.journey', [
            'application' => $application,
            'cohort' => $cohort,
            'courses' => $courses,
            'next' => $meetings->filter(fn (Meeting $m) => $m->ends_at->isFuture())->sortBy('starts_at')->first(),
            'open' => $meetings->filter(fn (Meeting $m) => $m->attendanceOpen() && ! in_array($m->id, $mine, true))->values(),
            'attended' => $mine,
            'rate' => Rate::for($cohort, $request->user()->id),
            'measures' => Measurement::query()->where('cohort_id', $cohort->id)->where('user_id', $request->user()->id)->get()->keyBy('kind'),
            'assignments' => Assignment::query()->where('cohort_id', $cohort->id)->orderBy('due_at')->get(),
            'submissions' => Submission::query()->where('user_id', $request->user()->id)->get()->keyBy('assignment_id'),
        ]);
    }

    /**
     * Course completion certificate (rule ق-20): all meetings held and an
     * attendance rate of 90% or more. Printable; the browser saves it as PDF.
     */
    public function courseCertificate(Request $request): View
    {
        $application = $this->trainee($request);
        $rate = Rate::for(Cohort::current(), $request->user()->id);
        abort_unless(self::courseCertificateEarned($rate), 403);

        return view('trainee.certificate', ['application' => $application, 'rate' => $rate]);
    }

    /**
     * Programme certificate (rules ق-20 and ق-23): the course certificate,
     * the research uploaded, and the post measurement sent.
     */
    public function programCertificate(Request $request): View
    {
        $application = $this->trainee($request);
        abort_unless(self::programCertificateEarned(Cohort::current(), $request->user()->id), 403);

        return view('trainee.certificate', ['application' => $application, 'rate' => Rate::for(Cohort::current(), $request->user()->id), 'program' => true]);
    }

    public static function programCertificateEarned(Cohort $cohort, int $userId): bool
    {
        return self::courseCertificateEarned(Rate::for($cohort, $userId))
            && Research::query()->where('cohort_id', $cohort->id)->where('user_id', $userId)->exists()
            && Measurement::query()->where('cohort_id', $cohort->id)->where('user_id', $userId)->where('kind', 'post')->whereNotNull('submitted_at')->exists();
    }

    /**
     * @param  array{held: int, planned: int, percent: ?float}  $rate
     */
    public static function courseCertificateEarned(array $rate): bool
    {
        return $rate['planned'] > 0 && $rate['held'] === $rate['planned']
            && $rate['percent'] !== null && $rate['percent'] >= (int) config('madarij.attendance.threshold');
    }

    public function attendForm(Request $request, Meeting $meeting): View|RedirectResponse
    {
        $this->trainee($request);
        $this->ensureCurrent($meeting);

        if (Attendance::query()->where('meeting_id', $meeting->id)->where('user_id', $request->user()->id)->exists()) {
            return redirect()->route('journey')->with('status', 'سُجّل حضوركِ لهذا اللقاء.');
        }

        return view('trainee.attend', ['meeting' => $meeting->load('course'), 'questions' => config('madarij.attendance.questions')]);
    }

    public function attend(Request $request, Meeting $meeting): RedirectResponse
    {
        $this->trainee($request);
        $this->ensureCurrent($meeting);

        if (! $meeting->attendanceOpen()) {
            return back()->withErrors(['code' => 'تسجيل الحضور لهذا اللقاء غير مفتوح الآن.']);
        }

        $count = count((array) config('madarij.attendance.questions'));
        $rules = ['code' => ['required', 'digits:4'], 'note' => ['nullable', 'string', 'max:1000']];
        for ($i = 1; $i <= $count; $i++) {
            $rules["ratings.$i"] = ['required', 'integer', 'between:1,5'];
        }
        $data = $request->validate($rules, ['ratings.*.required' => 'قيّمي هذا البند.']);

        // Counted before comparing, so parallel guesses cannot slip past the limit.
        $key = 'attend:'.$request->user()->id.':'.$meeting->id;
        if (RateLimiter::hit($key, 3600) > 5) {
            return back()->withInput()->withErrors(['code' => 'تجاوزتِ عدد المحاولات. تواصلي مع إدارة البرنامج لتسجيل حضوركِ.']);
        }
        if (! hash_equals($meeting->code, (string) $data['code'])) {
            Audit::record('attendance.code_failed', $meeting);

            return back()->withInput()->withErrors(['code' => 'رمز اللقاء غير صحيح.']);
        }

        $attendance = Attendance::query()->where('meeting_id', $meeting->id)->where('user_id', $request->user()->id)->first();
        if ($attendance === null) {
            $attendance = new Attendance;
            $attendance->forceFill([
                'meeting_id' => $meeting->id,
                'user_id' => $request->user()->id,
                'ratings' => array_map('intval', $data['ratings']),
                'note' => $data['note'] ?? null,
            ])->save();
            Audit::record('attendance.recorded', $attendance);
        }

        return redirect()->route('journey')->with('status', 'سُجّل حضوركِ وتقييمكِ. شكراً لكِ.');
    }

    public function kit(Request $request, Course $course): StreamedResponse
    {
        $this->trainee($request);
        abort_unless($course->cohort_id === Cohort::current()->id && $course->kit_visible && $course->kit_path !== null, 404);
        abort_unless(Storage::disk('local')->exists($course->kit_path), 404);

        return Storage::disk('local')->download($course->kit_path, 'kit-'.$course->position.'.'.pathinfo($course->kit_path, PATHINFO_EXTENSION));
    }

    private function trainee(Request $request): Application
    {
        return $request->user()->traineeApplication() ?? abort(403);
    }

    private function ensureCurrent(Meeting $meeting): void
    {
        abort_unless($meeting->course->cohort_id === Cohort::current()->id, 404);
    }
}
