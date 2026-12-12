<?php

namespace App\Http\Controllers\Trainee;

use App\Http\Controllers\Controller;
use App\Models\Cohort;
use App\Models\Measurement;
use App\Support\Audit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * The trainee's pre and post self-assessment. Pre opens with the approval of
 * the trainee list; post when the administration opens it. Each rating is
 * saved as chosen; sending needs all twelve; no change after sending. Pre
 * closes when post opens, so the baseline cannot be filled in afterwards.
 */
class MeasurementController extends Controller
{
    public function show(Request $request, string $kind): View|RedirectResponse
    {
        $measurement = $this->measurement($request, $kind);

        return view('measure.form', [
            'kind' => $kind,
            'measurement' => $measurement,
            'skills' => config('madarij.measure.skills'),
            'scale' => config('madarij.measure.scale'),
        ]);
    }

    public function autosave(Request $request, string $kind): JsonResponse
    {
        $measurement = $this->measurement($request, $kind);

        DB::transaction(function () use ($request, $measurement) {
            $locked = $this->lock($measurement);
            abort_if($locked->isSubmitted(), 409);
            $locked->forceFill(['ratings' => $this->ratings($request, $locked)])->save();
        });

        return response()->json(['saved' => true]);
    }

    public function submit(Request $request, string $kind): RedirectResponse
    {
        $measurement = $this->measurement($request, $kind);

        return DB::transaction(function () use ($request, $kind, $measurement) {
            $measurement = $this->lock($measurement);

            if ($measurement->isSubmitted()) {
                return redirect()->route('measure.show', $kind);
            }

            $measurement->forceFill(['ratings' => $this->ratings($request, $measurement)])->save();

            if (($missing = $measurement->firstMissing()) !== null) {
                return redirect()->to(route('measure.show', $kind).'#skill-'.$missing)
                    ->withErrors(['skill_'.$missing => 'قدّري هذه المهارة قبل الإرسال.']);
            }

            $measurement->forceFill(['submitted_at' => now()])->save();
            Audit::record('measurement.submitted', $measurement, ['kind' => $kind]);

            return redirect()->route('measure.show', $kind)->with('status', 'أُرسل القياس. شكراً لكِ.');
        });
    }

    /**
     * A fresh copy under a row lock, so a late autosave cannot overwrite a sent form.
     */
    private function lock(Measurement $measurement): Measurement
    {
        return Measurement::query()->whereKey($measurement->id)->lockForUpdate()->firstOrFail();
    }

    private function measurement(Request $request, string $kind): Measurement
    {
        abort_unless(array_key_exists($kind, Measurement::KINDS), 404);
        $user = $request->user();
        abort_if($user->traineeApplication() === null, 403);

        $cohort = Cohort::current();
        abort_if($kind === 'post' && $cohort->post_measure_opened_at === null, 403);

        $measurement = Measurement::query()->where(['cohort_id' => $cohort->id, 'user_id' => $user->id, 'kind' => $kind])->first();
        abort_if($kind === 'pre' && $cohort->post_measure_opened_at !== null && ! $measurement?->isSubmitted(), 403);

        if ($measurement === null) {
            $measurement = new Measurement;
            $measurement->forceFill(['cohort_id' => $cohort->id, 'user_id' => $user->id, 'kind' => $kind])->save();
        }

        return $measurement;
    }

    /**
     * Keep stored ratings and add valid new ones (1 to 5) for known skills.
     *
     * @return array<string, int>
     */
    private function ratings(Request $request, Measurement $measurement): array
    {
        $ratings = (array) ($measurement->ratings ?? []);
        $count = count((array) config('madarij.measure.skills'));

        foreach ((array) $request->input('ratings', []) as $skill => $value) {
            $skill = (int) $skill;
            $value = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 5]]);
            if ($skill >= 1 && $skill <= $count && $value !== false) {
                $ratings[(string) $skill] = $value;
            }
        }

        return $ratings;
    }
}
