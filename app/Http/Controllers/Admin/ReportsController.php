<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Trainee\JourneyController;
use App\Mail\ResearchNoticeMail;
use App\Models\Application;
use App\Models\Assignment;
use App\Models\Attendance;
use App\Models\Cohort;
use App\Models\Course;
use App\Models\Research;
use App\Models\Review;
use App\Models\TestAnswer;
use App\Models\TestAttempt;
use App\Models\TestQuestion;
use App\Support\Attendance\Rate;
use App\Support\Audit;
use App\Support\Measurement\Results;
use App\Support\Reports\Csv;
use App\Support\Screening\Screening;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Reports and exports (التقارير والتصدير), the closing report, and the
 * bulk notice. The committee may export screening only (access matrix).
 */
class ReportsController extends Controller
{
    private const TZ = 'Asia/Riyadh';

    public function index(Request $request): View
    {
        return view('reports.index', ['summary' => $this->summary($this->cohort())]);
    }

    public function final(): View
    {
        $cohort = $this->cohort();

        return view('reports.final', ['cohort' => $cohort, 'summary' => $this->summary($cohort), 'measure' => Results::for($cohort)]);
    }

    public function export(Request $request, string $report): StreamedResponse
    {
        $cohort = $this->cohort();
        if (! $request->user()->isAdmin() && ! in_array($report, ['applications', 'trainees', 'test'], true)) {
            abort(403);
        }
        Audit::record('report.exported', $cohort, ['report' => $report]);

        return match ($report) {
            'applications' => $this->applications($cohort),
            'trainees' => $this->trainees($cohort),
            'test' => $this->test($cohort),
            'attendance' => $this->attendance($cohort),
            'evaluations' => $this->evaluations($cohort),
            'assignments' => $this->assignments($cohort),
            'judging' => $this->judging($cohort),
            default => abort(404),
        };
    }

    public function notice(Request $request): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403);
        $cohort = $this->cohort();
        $data = $request->validate([
            'group' => ['required', Rule::in(['applicants', 'trainees', 'top10'])],
            'subject' => ['required', 'string', 'max:150'],
            'body' => ['required', 'string', 'max:3000'],
        ]);

        $users = match ($data['group']) {
            'applicants' => Application::query()->where('cohort_id', $cohort->id)->where('status', Application::STATUS_SUBMITTED)->with('user')->get()->pluck('user'),
            'trainees' => Application::query()->where('cohort_id', $cohort->id)->where('selection', Application::SELECTION_TRAINEE)->with('user')->get()->pluck('user'),
            'top10' => Research::query()->where('cohort_id', $cohort->id)->where('status', '!=', 'submitted')->with('user')->get()->pluck('user'),
        };

        foreach ($users as $user) {
            Mail::to($user->email)->queue(new ResearchNoticeMail($data['subject'], [$data['body']]));
        }
        Audit::record('notice.sent', $cohort, ['group' => $data['group'], 'count' => $users->count()]);

        return back()->with('status', 'أُرسل الإشعار إلى '.$users->count().'.');
    }

    /**
     * @return array<string, int|float|null>
     */
    private function summary(Cohort $cohort): array
    {
        $apps = Application::query()->where('cohort_id', $cohort->id);
        $trainees = (clone $apps)->where('selection', Application::SELECTION_TRAINEE)->get();
        $certificates = $trainees->filter(fn (Application $a) => JourneyController::courseCertificateEarned(Rate::for($cohort, $a->user_id)))->count();
        $research = Research::query()->where('cohort_id', $cohort->id);
        $attempts = TestAttempt::query()->whereIn('application_id', (clone $apps)->pluck('id'))->whereNotNull('finished_at');

        return [
            'submitted' => (clone $apps)->where('status', Application::STATUS_SUBMITTED)->count(),
            'unmet' => (clone $apps)->where('status', Application::STATUS_SUBMITTED)->where('meets_requirements', false)->count(),
            'tested' => (clone $attempts)->count(),
            'passed' => (clone $attempts)->where('score', '>=', (int) Screening::settings($cohort)['pass_mark'])->count(),
            'trainees' => $trainees->count(),
            'certificates' => $certificates,
            'research' => (clone $research)->count(),
            'top' => (clone $research)->where('status', '!=', 'submitted')->count(),
            'nominated' => (clone $research)->whereIn('status', ['nominated', 'winner'])->count(),
            'winners' => (clone $research)->where('status', 'winner')->count(),
        ];
    }

    private function applications(Cohort $cohort): StreamedResponse
    {
        $rows = Application::query()->where('cohort_id', $cohort->id)->where('status', Application::STATUS_SUBMITTED)->orderBy('reference')->get()
            ->map(fn (Application $a) => [$a->reference, $a->full_name, Screening::CATEGORIES[Screening::category($a)] ?? '', Application::QUALIFICATIONS[$a->qualification] ?? '', Application::FIELDS[$a->field] ?? '', $a->meets_requirements ? 'مستوفٍ' : 'غير مستوفٍ', $a->screening_score, $a->selection === Application::SELECTION_TRAINEE ? 'متدربة' : ($a->selection ? 'معتذر عنها' : '')]);

        return Csv::download('applications.csv', ['رقم الطلب', 'الاسم', 'الفئة', 'المؤهل', 'المجال', 'الشروط', 'الدرجة', 'النتيجة'], $rows);
    }

    private function trainees(Cohort $cohort): StreamedResponse
    {
        $rows = Application::query()->where('cohort_id', $cohort->id)->where('selection', Application::SELECTION_TRAINEE)->orderByDesc('screening_score')->get()
            ->map(fn (Application $a) => [$a->reference, $a->full_name, Screening::CATEGORIES[$a->category] ?? '', $a->score_breakdown['test'] ?? '', $a->score_breakdown['qualification'] ?? '', $a->score_breakdown['courses'] ?? '', $a->score_breakdown['grade'] ?? '', $a->screening_score, $cohort->screening_approved_at?->timezone(self::TZ)->format('Y-m-d H:i')]);

        return Csv::download('trainees.csv', ['رقم الطلب', 'الاسم', 'الفئة', 'الاختبار', 'المؤهل', 'الدورات', 'التقدير', 'المجموع', 'وقت الاعتماد'], $rows);
    }

    private function test(Cohort $cohort): StreamedResponse
    {
        $questions = TestQuestion::query()->where('cohort_id', $cohort->id)->get();
        $rows = $questions->map(function (TestQuestion $q) {
            $answers = TestAnswer::query()->where('test_question_id', $q->id);
            $total = (clone $answers)->count();
            $wrong = (clone $answers)->where('answer', '!=', $q->answer)->count();

            return [$q->id, $q->statement, $total, $total ? round($wrong / $total * 100, 2) : ''];
        })->sortByDesc(fn ($r) => $r[3])->values();

        return Csv::download('test-questions.csv', ['رقم العبارة', 'العبارة', 'عدد الإجابات', 'نسبة الخطأ %'], $rows);
    }

    private function attendance(Cohort $cohort): StreamedResponse
    {
        $rows = Application::query()->where('cohort_id', $cohort->id)->where('selection', Application::SELECTION_TRAINEE)->orderBy('full_name')->get()
            ->map(function (Application $a) use ($cohort) {
                $rate = Rate::for($cohort, $a->user_id);

                return [$a->reference, $a->full_name, $rate['attended'], $rate['held'], $rate['percent'], ['ok' => 'ضمن الحد', 'warning' => 'قريبة من الحد', 'below' => 'دون الحد', 'none' => ''][$rate['state']]];
            });

        return Csv::download('attendance.csv', ['رقم الطلب', 'الاسم', 'حضرت', 'المنعقدة', 'النسبة %', 'الحالة'], $rows);
    }

    private function evaluations(Cohort $cohort): StreamedResponse
    {
        $questions = (array) config('madarij.attendance.questions');
        $rows = Course::query()->where('cohort_id', $cohort->id)->with('meetings')->orderBy('position')->get()->map(function (Course $c) use ($questions) {
            $answers = Attendance::query()->whereIn('meeting_id', $c->meetings->pluck('id'))->get();
            $avg = [];
            foreach (array_keys($questions) as $i) {
                $values = $answers->map(fn ($a) => (int) ($a->ratings[(string) ($i + 1)] ?? 0))->filter();
                $avg[] = $values->isEmpty() ? '' : round($values->avg(), 2);
            }

            return [$c->title, $c->trainer, $answers->count(), ...$avg];
        });

        return Csv::download('evaluations.csv', ['الدورة', 'المدرب', 'الإجابات', ...array_column($questions, 'text')], $rows);
    }

    private function assignments(Cohort $cohort): StreamedResponse
    {
        $count = Application::query()->where('cohort_id', $cohort->id)->where('selection', Application::SELECTION_TRAINEE)->count();
        $rows = Assignment::query()->where('cohort_id', $cohort->id)->withCount(['submissions', 'submissions as late_count' => fn ($q) => $q->where('is_late', true)])->orderBy('due_at')->get()
            ->map(fn (Assignment $a) => [Assignment::KINDS[$a->kind], $a->title, $a->due_at->timezone(self::TZ)->format('Y-m-d H:i'), $a->submissions_count, $a->late_count, $count - $a->submissions_count]);

        return Csv::download('assignments.csv', ['النوع', 'العنوان', 'آخر موعد', 'مرسلة', 'متأخرة', 'ناقصة'], $rows);
    }

    private function judging(Cohort $cohort): StreamedResponse
    {
        $rows = Review::query()->whereHas('research', fn ($q) => $q->where('cohort_id', $cohort->id))->whereNotNull('submitted_at')->with('research')->get()
            ->map(fn (Review $r) => [$r->research->code, Research::STATUSES[$r->research->status], ...array_values($r->scores), array_sum($r->scores), Review::RECOMMENDATIONS[$r->recommendation]]);

        return Csv::download('judging.csv', ['رمز البحث', 'الحالة', ...config('madarij.research.criteria'), 'المجموع', 'التوصية'], $rows);
    }

    private function cohort(): Cohort
    {
        return Cohort::current() ?? abort(404);
    }
}
