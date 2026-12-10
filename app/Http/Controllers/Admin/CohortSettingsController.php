<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\Cohort;
use App\Models\TestAttempt;
use App\Models\TestQuestion;
use App\Support\Audit;
use App\Support\Screening\Screening;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Cohort settings for the administration: application window and cap, the
 * test window, the test book and the question bank. The window opening and
 * the cap lock once applications open (access matrix).
 */
class CohortSettingsController extends Controller
{
    private const TZ = 'Asia/Riyadh';

    public function show(): View
    {
        $cohort = Cohort::current();

        return view('admin.cohort', [
            'cohort' => $cohort,
            'locked' => $this->locked($cohort),
            'submitted' => $cohort ? Application::query()->where('cohort_id', $cohort->id)->where('status', Application::STATUS_SUBMITTED)->count() : 0,
            'drafts' => $cohort ? Application::query()->where('cohort_id', $cohort->id)->where('status', Application::STATUS_DRAFT)->count() : 0,
            'questions' => $cohort ? TestQuestion::query()->where('cohort_id', $cohort->id)->where('is_active', true)->count() : 0,
            'tz' => self::TZ,
            'screening' => $cohort ? Screening::settings($cohort) : config('madarij.screening'),
        ]);
    }

    /**
     * Trainee count, quotas and pass mark (settings «الحصص» and «الحدود»).
     * The quotas must add up to the trainee count (scenario 15), and the
     * values lock once applications open, as they change the results.
     */
    public function saveScreening(Request $request): RedirectResponse
    {
        $cohort = $this->cohortOrFail();

        if ($this->locked($cohort)) {
            throw ValidationException::withMessages(['trainees' => 'فُتح التقديم، فقُفلت إعدادات الفرز.']);
        }

        $data = $request->validate([
            'trainees' => ['required', 'integer', 'min:1', 'max:1000'],
            'pass_mark' => ['required', 'integer', 'min:0', 'max:'.config('madarij.test.question_count')],
            'quotas' => ['required', 'array:'.implode(',', array_keys(Screening::CATEGORIES))],
            'quotas.*' => ['required', 'integer', 'min:0', 'max:1000'],
        ]);

        foreach (array_keys(Screening::CATEGORIES) as $category) {
            if (! isset($data['quotas'][$category])) {
                throw ValidationException::withMessages(['quotas' => 'أدخلي حصة كل فئة.']);
            }
        }

        $sum = array_sum($data['quotas']);
        if ($sum !== (int) $data['trainees']) {
            throw ValidationException::withMessages([
                'quotas' => "مجموع الحصص {$sum}، ويجب أن يساوي عدد المتدربات {$data['trainees']}.",
            ]);
        }

        $cohort->forceFill(['screening' => [
            'trainees' => (int) $data['trainees'],
            'pass_mark' => (int) $data['pass_mark'],
            'quotas' => array_map('intval', $data['quotas']),
        ]])->save();

        Audit::record('cohort.screening_saved', $cohort);

        return back()->with('status', 'حُفظت إعدادات الفرز.');
    }

    public function save(Request $request): RedirectResponse
    {
        $cohort = Cohort::current();
        $locked = $this->locked($cohort);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'hijri_year' => ['required', 'regex:/^1\d{3}$/'],
            'application_opens_at' => [$locked ? 'prohibited' : 'required', 'nullable', 'date'],
            'application_closes_at' => ['required', 'date', $locked
                ? 'after:'.$cohort->application_opens_at->timezone(self::TZ)->format('Y-m-d H:i')
                : 'after:application_opens_at'],
            'application_cap' => [$locked ? 'prohibited' : 'required', 'nullable', 'integer', 'min:1', 'max:5000'],
            'test_closes_at' => ['nullable', 'date'],
        ], [
            'prohibited' => 'لا يُعدَّل هذا الحقل بعد فتح التقديم.',
            'hijri_year.regex' => 'السنة الهجرية أربعة أرقام.',
            'application_closes_at.after' => 'موعد الإغلاق بعد موعد الفتح.',
        ]);

        $values = [
            'name' => $data['name'],
            'hijri_year' => $data['hijri_year'],
            'application_closes_at' => $this->toUtc($data['application_closes_at']),
            'test_closes_at' => empty($data['test_closes_at']) ? null : $this->toUtc($data['test_closes_at']),
        ];

        if (! $locked) {
            $values['application_opens_at'] = $this->toUtc($data['application_opens_at']);
            $values['application_cap'] = (int) $data['application_cap'];
        }

        $cohort ??= new Cohort;
        $before = $cohort->exists ? $cohort->only(array_keys($values)) : [];
        $cohort->forceFill($values)->save();

        if (! $cohort->is_current) {
            $cohort->makeCurrent();
        }

        Audit::record('cohort.settings_saved', $cohort, ['fields' => array_keys(array_diff_assoc(
            array_map('strval', $cohort->only(array_keys($values))),
            array_map('strval', $before),
        ))]);

        return redirect()->route('admin.cohort')->with('status', 'حُفظت إعدادات الدفعة.');
    }

    public function uploadBook(Request $request): RedirectResponse
    {
        $cohort = $this->cohortOrFail();

        $request->validate([
            'book' => ['required', 'file', 'mimes:pdf', 'max:51200'],
        ], ['book.mimes' => 'الكتاب ملف PDF.', 'book.max' => 'الحد الأعلى 50 ميغابايت.']);

        $old = $cohort->test_book_path;
        $cohort->forceFill(['test_book_path' => $request->file('book')->store('books/'.$cohort->id, 'local')])->save();

        if ($old) {
            Storage::disk('local')->delete($old);
        }

        Audit::record('cohort.book_uploaded', $cohort);

        return redirect()->route('admin.cohort')->with('status', 'رُفع كتاب الاختبار.');
    }

    /**
     * Replace the question bank from a CSV file with two columns: the
     * statement, and the answer (صح/خطأ or 1/0). Refused once any attempt
     * has started, so nobody's test changes under them.
     */
    public function uploadQuestions(Request $request): RedirectResponse
    {
        $cohort = $this->cohortOrFail();

        $request->validate([
            'questions' => ['required', 'file', 'mimes:csv,txt', 'max:2048'],
        ], ['questions.mimes' => 'الملف CSV بعمودين: العبارة، والإجابة.']);

        $started = TestAttempt::query()
            ->whereIn('application_id', Application::query()->select('id')->where('cohort_id', $cohort->id))
            ->exists();

        if ($started) {
            throw ValidationException::withMessages(['questions' => 'بدأت متقدمات الاختبار، فلا يُستبدل بنك الأسئلة الآن.']);
        }

        $rows = $this->parseQuestions((string) file_get_contents($request->file('questions')->getRealPath()));

        DB::transaction(function () use ($cohort, $rows) {
            TestQuestion::query()->where('cohort_id', $cohort->id)->delete();

            foreach ($rows as [$statement, $answer]) {
                TestQuestion::query()->create([
                    'cohort_id' => $cohort->id,
                    'statement' => $statement,
                    'answer' => $answer,
                    'is_active' => true,
                ]);
            }
        });

        Audit::record('cohort.questions_replaced', $cohort, ['count' => count($rows)]);

        return redirect()->route('admin.cohort')->with('status', 'رُفع بنك الأسئلة: '.count($rows).' عبارة.');
    }

    /**
     * @return list<array{0: string, 1: bool}>
     */
    private function parseQuestions(string $csv): array
    {
        $csv = preg_replace('/^\xEF\xBB\xBF/', '', $csv);
        $rows = [];
        $line = 0;

        foreach (preg_split('/\r\n|\r|\n/', trim($csv)) as $raw) {
            $line++;
            $cells = str_getcsv($raw);

            if ($line === 1 && in_array(trim($cells[0] ?? ''), ['العبارة', 'statement'], true)) {
                continue;
            }

            $statement = trim($cells[0] ?? '');
            $answer = trim($cells[1] ?? '');

            $value = match ($answer) {
                'صح', '1', 'true', 'صواب' => true,
                'خطأ', 'خطا', '0', 'false' => false,
                default => null,
            };

            if ($statement === '' || mb_strlen($statement) > 1000 || $value === null) {
                throw ValidationException::withMessages(['questions' => "السطر {$line} غير صحيح: العبارة مطلوبة والإجابة صح أو خطأ."]);
            }

            $rows[] = [$statement, $value];
        }

        if (count($rows) < (int) config('madarij.test.question_count')) {
            throw ValidationException::withMessages(['questions' => 'عدد العبارات أقل من عدد أسئلة الاختبار ('.config('madarij.test.question_count').').']);
        }

        return $rows;
    }

    private function locked(?Cohort $cohort): bool
    {
        return $cohort?->application_opens_at !== null && $cohort->application_opens_at->isPast();
    }

    private function cohortOrFail(): Cohort
    {
        $cohort = Cohort::current();

        abort_if($cohort === null, 404);

        return $cohort;
    }

    private function toUtc(string $local): Carbon
    {
        return Carbon::parse($local, self::TZ)->utc();
    }
}
