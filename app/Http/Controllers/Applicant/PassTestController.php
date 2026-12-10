<?php

namespace App\Http\Controllers\Applicant;

use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\Cohort;
use App\Models\TestAnswer;
use App\Models\TestAttempt;
use App\Models\TestQuestion;
use App\Support\Audit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The pass test (rules ق-06, ق-07, ق-30; scenarios 8 to 10): after the form
 * is submitted, one attempt of true/false statements in a random order,
 * answers saved one by one, a server-kept deadline, scoring on the server.
 */
class PassTestController extends Controller
{
    public function show(Request $request): View|RedirectResponse
    {
        $application = $this->submittedApplication($request);
        $attempt = TestAttempt::query()->where('application_id', $application->id)->first();

        if ($attempt === null) {
            return redirect()->route('status');
        }

        if (! $attempt->isFinished() && $attempt->isExpired()) {
            $attempt->finish();
        }

        if ($attempt->isFinished()) {
            return redirect()->route('status')->with('status', 'أُنهي الاختبار وحُفظت إجاباتكِ.');
        }

        $questions = TestQuestion::query()->whereIn('id', $attempt->question_ids)->get(['id', 'statement'])->keyBy('id');
        $answers = TestAnswer::query()->where('test_attempt_id', $attempt->id)->pluck('answer', 'test_question_id');

        return view('test.show', [
            'attempt' => $attempt,
            'questions' => collect($attempt->question_ids)->map(fn (int $id) => $questions[$id])->values(),
            'answers' => $answers,
        ]);
    }

    public function start(Request $request): RedirectResponse
    {
        $application = $this->submittedApplication($request);
        $cohort = Cohort::query()->findOrFail($application->cohort_id);

        if (! $cohort->isTestOpen()) {
            return redirect()->route('status')->with('status', 'انتهت مدة الاختبار.');
        }

        $count = (int) config('madarij.test.question_count');
        $ids = TestQuestion::query()->where('cohort_id', $cohort->id)->where('is_active', true)->pluck('id');

        if ($ids->count() < $count) {
            return redirect()->route('status')->with('status', 'الاختبار غير جاهز بعد. سيصلكِ إشعار عند فتحه.');
        }

        $attempt = DB::transaction(function () use ($application, $ids, $count) {
            Application::query()->whereKey($application->id)->lockForUpdate()->first();

            if (TestAttempt::query()->where('application_id', $application->id)->exists()) {
                return null;
            }

            return TestAttempt::query()->create([
                'application_id' => $application->id,
                'question_ids' => $ids->shuffle()->take($count)->values()->all(),
                'started_at' => now(),
                'deadline_at' => now()->addMinutes((int) config('madarij.test.duration_minutes')),
            ]);
        });

        if ($attempt !== null) {
            Audit::record('test.started', $attempt);
        }

        return redirect()->route('test.show');
    }

    public function answer(Request $request): JsonResponse|RedirectResponse
    {
        $attempt = $this->openAttempt($request);

        if ($attempt === null) {
            return $request->expectsJson()
                ? response()->json(['saved' => false, 'finished' => true], 409)
                : redirect()->route('test.show');
        }

        $data = $request->validate([
            'answers' => ['required', 'array', 'max:'.count($attempt->question_ids)],
            'answers.*' => ['required', 'boolean'],
        ]);

        foreach ($data['answers'] as $questionId => $value) {
            // Only questions dealt to this attempt can be answered.
            if (! in_array((int) $questionId, $attempt->question_ids, true)) {
                continue;
            }

            TestAnswer::query()->updateOrCreate(
                ['test_attempt_id' => $attempt->id, 'test_question_id' => (int) $questionId],
                ['answer' => (bool) $value],
            );
        }

        if ($request->input('finish') === '1') {
            $attempt->finish();

            return redirect()->route('status')->with('status', 'أُنهي الاختبار وحُفظت إجاباتكِ.');
        }

        return $request->expectsJson()
            ? response()->json(['saved' => true, 'seconds_left' => $attempt->secondsLeft()])
            : redirect()->route('test.show');
    }

    public function book(Request $request): StreamedResponse
    {
        $application = $this->submittedApplication($request);
        $cohort = Cohort::query()->findOrFail($application->cohort_id);

        abort_if($cohort->test_book_path === null || ! Storage::disk('local')->exists($cohort->test_book_path), 404);

        return Storage::disk('local')->download($cohort->test_book_path, 'مدارج البحث العلمي.pdf');
    }

    private function submittedApplication(Request $request): Application
    {
        $cohort = Cohort::current();

        $application = $cohort === null ? null : Application::query()
            ->where('cohort_id', $cohort->id)
            ->where('user_id', $request->user()->id)
            ->where('status', Application::STATUS_SUBMITTED)
            ->first();

        abort_if($application === null, 403);

        return $application;
    }

    private function openAttempt(Request $request): ?TestAttempt
    {
        $application = $this->submittedApplication($request);
        $attempt = TestAttempt::query()->where('application_id', $application->id)->first();

        if ($attempt === null || $attempt->isFinished()) {
            return null;
        }

        if ($attempt->isExpired()) {
            $attempt->finish();

            return null;
        }

        return $attempt;
    }
}
