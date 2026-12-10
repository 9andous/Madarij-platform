<?php

namespace App\Http\Controllers\Screening;

use App\Http\Controllers\Controller;
use App\Mail\MeasurementOpenedMail;
use App\Mail\ResearchNoticeMail;
use App\Mail\ScreeningResultMail;
use App\Models\Application;
use App\Models\Cohort;
use App\Models\Course;
use App\Models\Meeting;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

/**
 * Withdrawal (rule ق-21, proposed): the committee records a trainee's
 * withdrawal with a reason; before the second course ends, the next
 * applicant in her category from the approved ranking takes the seat.
 */
class WithdrawalController extends Controller
{
    public function store(Request $request, Application $application): RedirectResponse
    {
        $cohort = Cohort::current() ?? abort(404);
        abort_unless($application->cohort_id === $cohort->id && $application->selection === Application::SELECTION_TRAINEE, 404);
        $data = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:500']]);

        $replacement = DB::transaction(function () use ($application, $data, $cohort) {
            $application = Application::query()->whereKey($application->id)->lockForUpdate()->firstOrFail();
            abort_unless($application->selection === Application::SELECTION_TRAINEE, 409);
            $application->forceFill(['selection' => Application::SELECTION_WITHDRAWN, 'withdrawn_at' => now(), 'withdrawal_reason' => $data['reason']])->save();
            Audit::record('trainee.withdrawn', $application);

            if (! self::replacementOpen($cohort)) {
                return null;
            }

            $next = Application::query()->where('cohort_id', $cohort->id)
                ->where('selection', Application::SELECTION_REGRETTED)
                ->where('category', $application->category)
                ->whereNotNull('screening_rank')->whereNull('excluded_at')
                ->orderBy('screening_rank')->lockForUpdate()->first();

            if ($next !== null) {
                $next->forceFill(['selection' => Application::SELECTION_TRAINEE])->save();
                Audit::record('trainee.replacement', $next, ['for' => $application->reference]);
            }

            return $next;
        });

        Mail::to($application->user->email)->queue(new ResearchNoticeMail('تأكيد انسحابكِ من برنامج مدارج', ['سُجّل انسحابكِ من البرنامج. نسأل الله لكِ التوفيق.']));
        if ($replacement !== null) {
            Mail::to($replacement->user->email)->queue(new ScreeningResultMail($replacement->reference, true));
            Mail::to($replacement->user->email)->queue(new MeasurementOpenedMail('pre'));
        }

        return back()->with('status', $replacement ? 'سُجّل الانسحاب، وحلّت محلها '.$replacement->reference.'.' : 'سُجّل الانسحاب.');
    }

    /**
     * Replacement is allowed until the second course's last meeting ends.
     */
    public static function replacementOpen(Cohort $cohort): bool
    {
        $second = Course::query()->where('cohort_id', $cohort->id)->orderBy('position')->skip(1)->first();
        if ($second === null) {
            return true;
        }
        $end = Meeting::query()->where('course_id', $second->id)->max('ends_at');

        return $end === null || now()->lt($end);
    }
}
