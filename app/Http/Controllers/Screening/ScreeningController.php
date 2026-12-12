<?php

namespace App\Http\Controllers\Screening;

use App\Http\Controllers\Controller;
use App\Mail\MeasurementOpenedMail;
use App\Mail\ScreeningResultMail;
use App\Models\Application;
use App\Models\Cohort;
use App\Models\User;
use App\Support\Audit;
use App\Support\Screening\Screening;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The screening board for the committee and the administration: ranked
 * applications, exclusion with a written reason, and approving the list.
 */
class ScreeningController extends Controller
{
    public function index(): View
    {
        $cohort = $this->cohort();
        $result = Screening::rank($cohort);

        return view('screening.index', [
            'cohort' => $cohort,
            'result' => $result,
            'canApprove' => $this->approvalBlocker($cohort) === null,
            'blocker' => $this->approvalBlocker($cohort),
        ]);
    }

    public function show(Application $application): View
    {
        $this->ensureInCohort($application);

        return view('screening.show', ['application' => $application->load('attempt'), 'category' => Screening::category($application)]);
    }

    public function file(Application $application, string $kind): StreamedResponse
    {
        $this->ensureInCohort($application);

        $column = ['qualification' => 'qualification_file', 'cv' => 'cv_file'][$kind] ?? abort(404);
        $path = $application->{$column};
        abort_if($path === null || ! Storage::disk('local')->exists($path), 404);

        Audit::record('application.file_downloaded', $application, ['kind' => $kind]);

        return Storage::disk('local')->download($path, $application->reference.'-'.$kind.'.'.pathinfo($path, PATHINFO_EXTENSION));
    }

    public function exclude(Request $request, Application $application): RedirectResponse
    {
        $this->ensureInCohort($application);
        $data = $request->validate(['reason' => ['required', 'string', 'min:10', 'max:500']]);

        $this->changeBeforeApproval($application, [
            'excluded_at' => now(),
            'excluded_by' => $request->user()->id,
            'exclusion_reason' => $data['reason'],
        ]);

        Audit::record('application.excluded', $application);

        return redirect()->route('screening.show', $application)->with('status', 'استُثني الطلب من الفرز.');
    }

    public function restore(Application $application): RedirectResponse
    {
        $this->ensureInCohort($application);

        $this->changeBeforeApproval($application, ['excluded_at' => null, 'excluded_by' => null, 'exclusion_reason' => null]);

        Audit::record('application.exclusion_removed', $application);

        return redirect()->route('screening.show', $application)->with('status', 'أُعيد الطلب إلى الفرز.');
    }

    public function approve(Request $request): RedirectResponse
    {
        $cohort = $this->cohort();

        if (($blocker = $this->approvalBlocker($cohort)) !== null) {
            throw ValidationException::withMessages(['approve' => $blocker]);
        }

        $notify = DB::transaction(function () use ($request, $cohort) {
            $locked = Cohort::query()->whereKey($cohort->id)->lockForUpdate()->firstOrFail();

            if ($locked->isScreeningApproved()) {
                throw ValidationException::withMessages(['approve' => 'اعتُمدت القائمة من قبل.']);
            }

            $result = Screening::rank($locked);

            if ($result['ties'] !== [] && ! $request->boolean('ties_reviewed')) {
                throw ValidationException::withMessages(['ties_reviewed' => 'راجعي المتعادلات عند الحد وأكّدي المراجعة قبل الاعتماد.']);
            }

            $notify = [];
            $rank = 0;
            foreach ($result['rows'] as $row) {
                $selection = $row['seat'] !== null ? Application::SELECTION_TRAINEE : Application::SELECTION_REGRETTED;
                $row['application']->forceFill([
                    'screening_rank' => $row['eligible'] ? ++$rank : null,
                    'category' => $row['category'],
                    'screening_score' => $row['breakdown']['total'] ?? null,
                    'score_breakdown' => $row['breakdown'],
                    'selection' => $selection,
                ])->save();
                $notify[] = [$row['application']->user_id, $row['application']->reference, $selection];
            }

            $locked->forceFill(['screening_approved_at' => now(), 'screening_approved_by' => $request->user()->id])->save();

            Audit::record('screening.approved', $locked, [
                'trainees' => count(array_filter($result['rows'], fn ($r) => $r['seat'] !== null)),
                'regretted' => count(array_filter($result['rows'], fn ($r) => $r['seat'] === null)),
            ]);

            return $notify;
        });

        $emails = User::query()->whereIn('id', array_column($notify, 0))->pluck('email', 'id');
        foreach ($notify as [$userId, $reference, $selection]) {
            if (isset($emails[$userId])) {
                Mail::to($emails[$userId])->queue(new ScreeningResultMail($reference, $selection === Application::SELECTION_TRAINEE));
                if ($selection === Application::SELECTION_TRAINEE) {
                    Mail::to($emails[$userId])->queue(new MeasurementOpenedMail('pre'));
                }
            }
        }

        return redirect()->route('screening.index')->with('status', 'اعتُمدت قائمة المتدربات، وأُرسلت النتائج بالبريد.');
    }

    /**
     * The list is approved once, after the application window and the test
     * have closed.
     */
    private function approvalBlocker(Cohort $cohort): ?string
    {
        return match (true) {
            $cohort->isScreeningApproved() => 'اعتُمدت القائمة.',
            $cohort->application_closes_at === null || $cohort->application_closes_at->isFuture() => 'يُعتمد الفرز بعد إغلاق التقديم.',
            $cohort->test_closes_at === null => 'حدّدي موعد إغلاق الاختبار أولاً.',
            $cohort->test_closes_at->copy()->addMinutes((int) config('madarij.test.duration_minutes') + 1)->isFuture() => 'يُعتمد الفرز بعد إغلاق الاختبار وانتهاء آخر محاولة فيه.',
            default => null,
        };
    }

    private function cohort(): Cohort
    {
        return Cohort::current() ?? abort(404);
    }

    private function ensureInCohort(Application $application): void
    {
        abort_unless(
            $application->cohort_id === $this->cohort()->id && $application->status === Application::STATUS_SUBMITTED,
            404
        );
    }

    /**
     * Takes the same cohort lock as approve(), so neither can slip into the other.
     *
     * @param  array<string, mixed>  $values
     */
    private function changeBeforeApproval(Application $application, array $values): void
    {
        DB::transaction(function () use ($application, $values) {
            $cohort = Cohort::query()->whereKey($application->cohort_id)->lockForUpdate()->firstOrFail();

            if ($cohort->isScreeningApproved()) {
                throw ValidationException::withMessages(['reason' => 'اعتُمدت القائمة، فلا يتغير الفرز.']);
            }

            $application->forceFill($values)->save();
        });
    }
}
