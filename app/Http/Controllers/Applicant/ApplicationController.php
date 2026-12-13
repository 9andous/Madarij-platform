<?php

namespace App\Http\Controllers\Applicant;

use App\Http\Controllers\Controller;
use App\Mail\ApplicationReceivedMail;
use App\Models\Application;
use App\Models\Cohort;
use App\Models\TestAttempt;
use App\Support\Audit;
use App\Support\Research\Scrub;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * The application form (rules ق-01 to ق-05, scenarios 1 to 7): nationality
 * first, then five sections saved as a draft, then a final submission that
 * cannot be edited.
 */
class ApplicationController extends Controller
{
    public function show(Request $request): View|RedirectResponse
    {
        $application = $this->currentApplication($request);

        if ($application !== null && ! $application->isDraft()) {
            return redirect()->route('status');
        }

        if ($reason = $this->closedReason()) {
            return view('apply.closed', ['reason' => $reason]);
        }

        if ($application?->pledge_data) {
            return redirect()->route('apply.form');
        }

        return view('apply.nationality');
    }

    public function nationality(Request $request): View|RedirectResponse
    {
        $data = $request->validate([
            'nationality' => ['required', Rule::in(['saudi', 'other'])],
            'pledge_data' => ['accepted_if:nationality,saudi'],
        ], ['pledge_data.accepted_if' => 'وافقي على سياسة الخصوصية وشروط الاستخدام للمتابعة.'], ['nationality' => 'الجنسية']);

        if ($data['nationality'] === 'other') {
            // Rule ق-02 and scenario 1: an apology, and no application is created.
            return view('apply.apology');
        }

        $cohort = Cohort::current();

        if ($this->closedReason() || $cohort === null) {
            return redirect()->route('apply');
        }

        $application = $this->currentApplication($request) ?? new Application;
        $application->forceFill(['cohort_id' => $cohort->id, 'user_id' => $request->user()->id, 'pledge_data' => true])->save();
        Audit::record('application.privacy_accepted', $application);

        return redirect()->route('apply.form');
    }

    public function form(Request $request): View|RedirectResponse
    {
        $application = $this->currentApplication($request);

        if ($application === null) {
            return redirect()->route('apply');
        }

        if (! $application->isDraft()) {
            return redirect()->route('status');
        }

        // Also sends drafts from before this step back to accept the policy.
        if (! $application->pledge_data) {
            return redirect()->route('apply');
        }

        return view('apply.form', [
            'application' => $application,
            'email' => $request->user()->email,
            'closedReason' => $this->closedReason(),
        ]);
    }

    public function save(Request $request): RedirectResponse
    {
        $application = $this->draftOrFail($request);
        $submitting = $request->input('action') === 'submit';

        $data = $request->validate($this->rules($application, $submitting), $this->messages(), $this->attributes());

        $this->fill($application, $data);
        $this->storeFiles($request, $application);
        $application->save();

        if (! $submitting) {
            return redirect()->route('apply.form')->with('status', 'حُفظت المسودة.');
        }

        $this->submit($application);

        return redirect()->route('status')->with('status', 'أُرسل طلبكِ بنجاح.');
    }

    public function autosave(Request $request): JsonResponse
    {
        $application = $this->draftOrFail($request);

        $rules = $this->rules($application, false);
        unset($rules['qualification_file'], $rules['cv_file']);

        $data = $request->validate($rules, $this->messages(), $this->attributes());

        $this->fill($application, $data);
        $application->save();

        return response()->json(['saved' => true]);
    }

    public function status(Request $request): View|RedirectResponse
    {
        $application = $this->currentApplication($request);

        if ($application === null || $application->isDraft()) {
            return redirect()->route('apply');
        }

        $attempt = TestAttempt::query()->where('application_id', $application->id)->first();

        if ($attempt !== null && ! $attempt->isFinished() && $attempt->isExpired()) {
            $attempt->finish();
        }

        return view('apply.status', [
            'application' => $application,
            'attempt' => $attempt,
            'hasBook' => $application->cohort->test_book_path !== null,
            'testOpen' => $application->cohort->isTestOpen(),
        ]);
    }

    private function submit(Application $application): void
    {
        DB::transaction(function () use ($application) {
            $cohort = Cohort::query()->whereKey($application->cohort_id)->lockForUpdate()->firstOrFail();

            // A second copy of the same submit (double tap) must not take a new reference.
            if (Application::query()->whereKey($application->id)->lockForUpdate()->value('status') !== Application::STATUS_DRAFT) {
                throw ValidationException::withMessages(['action' => 'أُرسل طلبكِ من قبل.']);
            }

            $submitted = Application::query()
                ->where('cohort_id', $cohort->id)
                ->where('status', Application::STATUS_SUBMITTED)
                ->count();

            // Rule ق-01: closed after the week or at the cap, whichever comes first.
            if (! $cohort->isApplicationWindowOpen() || $submitted >= $cohort->application_cap) {
                throw ValidationException::withMessages(['action' => 'انتهى التقديم، ولم يُرسل الطلب. بقيت مسودتكِ محفوظة.']);
            }

            $application->forceFill([
                'status' => Application::STATUS_SUBMITTED,
                'submitted_at' => now(),
                'meets_requirements' => $application->computeMeetsRequirements(),
                'reference' => sprintf('MD-%s-%04d', $cohort->hijri_year, $submitted + 1),
            ])->save();
        });

        Audit::record('application.submitted', $application, ['reference' => $application->reference]);

        Mail::to($application->user->email)->send(new ApplicationReceivedMail($application->reference));
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function fill(Application $application, array $data): void
    {
        foreach (Application::FILLABLE_BY_APPLICANT as $field) {
            if (array_key_exists($field, $data)) {
                $application->forceFill([$field => $data[$field]]);
            }
        }

        if (! empty($data['national_id'])) {
            $application->setNationalId($data['national_id']);
        }

        // Answers that only apply to one branch are cleared on the other.
        if ($application->qualification !== null && $application->qualification !== 'bachelor') {
            $application->wrote_research = null;
        }
        if ($application->employment === 'unemployed') {
            $application->presidency_employee = null;
        }
    }

    private function storeFiles(Request $request, Application $application): void
    {
        foreach (['qualification_file', 'cv_file'] as $field) {
            $file = $request->file($field);

            if ($file === null) {
                continue;
            }

            $old = $application->{$field};
            // Private disk, random file name, nothing from the original name kept.
            $application->forceFill([$field => $file->store('applications/'.$application->cohort_id, 'local')]);

            if ($old) {
                Storage::disk('local')->delete($old);
            }
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function rules(Application $application, bool $submitting): array
    {
        $req = $submitting ? 'required' : 'nullable';

        $hashUnique = function (string $attribute, mixed $value, Closure $fail) use ($application) {
            $taken = Application::query()
                ->where('cohort_id', $application->cohort_id)
                ->where('national_id_hash', Application::hashNationalId((string) $value))
                ->whereKeyNot($application->id)
                ->exists();

            if ($taken) {
                $fail('رقم الهوية مسجّل في طلب آخر في هذه الدفعة.');
            }
        };

        $noActivePdf = function (string $attribute, mixed $file, Closure $fail): void {
            if ($file instanceof UploadedFile && Scrub::type($file) === 'pdf' && Scrub::hasActiveContent($file->getRealPath())) {
                $fail('الملف يحوي محتوى نشطاً. احفظيه PDF من جديد ثم ارفعيه.');
            }
        };

        $words = fn (int $max) => function (string $attribute, mixed $value, Closure $fail) use ($max) {
            if (count(preg_split('/\s+/u', trim((string) $value), -1, PREG_SPLIT_NO_EMPTY)) > $max) {
                $fail("الحد الأعلى {$max} كلمة.");
            }
        };

        return [
            'action' => ['nullable', Rule::in(['save', 'submit'])],
            'national_id' => [$submitting && ! $application->national_id ? 'required' : 'nullable', 'bail', 'regex:/^1\d{9}$/', $hashUnique],
            'full_name' => [$req, 'string', 'max:150', 'regex:/^[\x{0621}-\x{064A}\x{0671}-\x{06D3}]+(\s+[\x{0621}-\x{064A}\x{0671}-\x{06D3}]+){3,}$/u'],
            'age' => [$req, 'bail', 'integer', 'min:15', 'max:99'],
            'mobile' => [$req, 'regex:/^05\d{8}$/'],
            'mobile_alt' => [$req, 'regex:/^05\d{8}$/', 'different:mobile'],
            'qualification' => [$req, Rule::in(array_keys(Application::QUALIFICATIONS))],
            'wrote_research' => [$submitting ? 'required_if:qualification,bachelor' : 'nullable', 'nullable', 'boolean'],
            'grade' => [$req, Rule::in(array_keys(Application::GRADES))],
            'specialization' => [$req, Rule::in(array_keys(Application::SPECIALIZATIONS))],
            'prior_courses' => [$req, 'boolean'],
            'employment' => [$req, Rule::in(array_keys(Application::EMPLOYMENT))],
            'presidency_employee' => [$submitting ? 'required_if:employment,employed' : 'nullable', 'nullable', 'boolean'],
            'field' => [$req, Rule::in(array_keys(Application::FIELDS))],
            'topic_idea' => ['nullable', 'string', 'max:600', $words(50)],
            'presidency_need' => ['nullable', 'string', 'max:1200', $words(100)],
            'pledge_attendance' => $submitting ? ['accepted'] : ['nullable', 'boolean'],
            'pledge_commitment' => $submitting ? ['accepted'] : ['nullable', 'boolean'],
            'pledge_conduct' => $submitting ? ['accepted'] : ['nullable', 'boolean'],
            'qualification_file' => [$submitting && ! $application->qualification_file ? 'required' : 'nullable', 'file', 'max:5120', 'mimes:pdf,jpg,jpeg,png', $noActivePdf],
            'cv_file' => [$submitting && ! $application->cv_file ? 'required' : 'nullable', 'file', 'max:5120', 'mimes:pdf', $noActivePdf],
        ];
    }

    /**
     * @return array<string, string>
     */
    private function messages(): array
    {
        return [
            'national_id.regex' => 'رقم الهوية عشرة أرقام يبدأ بالرقم 1.',
            'full_name.regex' => 'اكتبي الاسم الرباعي بالعربية.',
            'mobile.regex' => 'رقم الجوال عشرة أرقام يبدأ بـ05.',
            'mobile_alt.regex' => 'رقم الجوال عشرة أرقام يبدأ بـ05.',
            'mobile_alt.different' => 'الرقم الآخر يجب أن يختلف عن الرقم الأول.',
            'accepted' => 'هذا التعهد مطلوب لإرسال الطلب.',
            'required' => 'هذا الحقل مطلوب.',
            'required_if' => 'هذا الحقل مطلوب.',
            'qualification_file.mimes' => 'الملف PDF أو صورة JPG أو PNG.',
            'cv_file.mimes' => 'السيرة الذاتية ملف PDF.',
            'max.file' => 'الحد الأعلى لحجم الملف 5 ميغابايت.',
        ];
    }

    /**
     * @return array<string, string>
     */
    private function attributes(): array
    {
        return [
            'national_id' => 'رقم الهوية', 'full_name' => 'الاسم الرباعي', 'age' => 'العمر',
            'mobile' => 'رقم الجوال', 'mobile_alt' => 'رقم الجوال الآخر', 'qualification' => 'المؤهل',
            'grade' => 'التقدير', 'specialization' => 'التخصص', 'field' => 'المجال',
        ];
    }

    private function currentApplication(Request $request): ?Application
    {
        $cohort = Cohort::current();

        if ($cohort === null) {
            return null;
        }

        return Application::query()
            ->where('cohort_id', $cohort->id)
            ->where('user_id', $request->user()->id)
            ->first();
    }

    private function draftOrFail(Request $request): Application
    {
        $application = $this->currentApplication($request);

        abort_if($application === null || ! $application->isDraft() || ! $application->pledge_data, 403);

        return $application;
    }

    /**
     * Why the form is closed, or null when it accepts submissions.
     */
    private function closedReason(): ?string
    {
        $cohort = Cohort::current();

        if ($cohort === null || $cohort->application_opens_at === null) {
            return 'لم يُفتح التقديم بعد. تابعي الصفحة الرئيسية لموعد الفتح.';
        }

        if ($cohort->application_opens_at->isFuture()) {
            return 'يُفتح التقديم في '.$cohort->application_opens_at->timezone('Asia/Riyadh')->format('Y-m-d H:i').'.';
        }

        if (! $cohort->isApplicationWindowOpen()) {
            return 'انتهت مدة التقديم لهذه الدفعة.';
        }

        $submitted = Application::query()
            ->where('cohort_id', $cohort->id)
            ->where('status', Application::STATUS_SUBMITTED)
            ->count();

        return $submitted >= $cohort->application_cap
            ? 'اكتمل عدد المتقدمات لهذه الدفعة، وأُغلق التقديم.'
            : null;
    }
}
