<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Mail\ResearchNoticeMail;
use App\Models\Application;
use App\Models\Cohort;
use App\Models\Research;
use App\Models\ResearchVersion;
use App\Models\Review;
use App\Models\User;
use App\Support\Audit;
use App\Support\Research\Files;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Research stage for the committee and the administration: the due date,
 * picking the ten, assigning supervisors and reviewers, nominating for
 * publication and picking the three winners.
 */
class ResearchAdminController extends Controller
{
    private const TZ = 'Asia/Riyadh';

    public function index(): View
    {
        $cohort = $this->cohort();

        return view('research.admin', [
            'cohort' => $cohort,
            'researches' => Research::query()->where('cohort_id', $cohort->id)->with(['versions', 'reviews', 'user'])->orderBy('id')->get(),
            'names' => Application::query()->where('cohort_id', $cohort->id)->pluck('full_name', 'user_id'),
            'supervisors' => User::query()->where('role', Role::Supervisor->value)->where('is_active', true)->orderBy('name')->get(),
            'reviewers' => User::query()->where('role', Role::Reviewer->value)->where('is_active', true)->orderBy('name')->get(),
            'trainees' => $this->traineeIds($cohort),
            'tz' => self::TZ,
        ]);
    }

    public function settings(Request $request): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403);
        $data = $request->validate(['research_due_at' => ['required', 'date'], 'ceremony_at' => ['nullable', 'date']]);
        $cohort = $this->cohort();
        $cohort->forceFill([
            'research_due_at' => Carbon::parse($data['research_due_at'], self::TZ)->utc(),
            'ceremony_at' => filled($data['ceremony_at'] ?? null) ? Carbon::parse($data['ceremony_at'], self::TZ)->utc() : null,
        ])->save();
        Audit::record('cohort.research_due_saved', $cohort);

        return back()->with('status', 'حُفظت المواعيد.');
    }

    public function pickTen(Request $request): RedirectResponse
    {
        $cohort = $this->cohort();
        if (! $cohort->isResearchClosed()) {
            throw ValidationException::withMessages(['ids' => 'تُختار البحوث العشرة بعد انتهاء موعد رفع البحث.']);
        }
        $top = (int) config('madarij.research.top');
        $ids = array_values(array_unique(array_map('intval', (array) $request->input('ids', []))));

        if (count($ids) !== $top) {
            throw ValidationException::withMessages(['ids' => "اختاري {$top} بحوث بالضبط."]);
        }

        DB::transaction(function () use ($cohort, $ids, $top) {
            $all = Research::query()->where('cohort_id', $cohort->id)->lockForUpdate()->get();
            if ($all->contains(fn (Research $r) => $r->status !== 'submitted')) {
                throw ValidationException::withMessages(['ids' => 'اختيرت البحوث العشرة من قبل.']);
            }
            if ($all->whereIn('id', $ids)->whereIn('user_id', $this->traineeIds($cohort))->count() !== $top) {
                throw ValidationException::withMessages(['ids' => "اختاري {$top} بحوث بالضبط من بحوث متدربات هذه الدفعة غير المنسحبات."]);
            }
            Research::query()->where('cohort_id', $cohort->id)->whereIn('id', $ids)->update(['status' => 'top10', 'selected_at' => now()]);
        });
        Audit::record('research.top_picked', $cohort, ['count' => $top, 'research_ids' => $ids]);

        Research::query()->where('cohort_id', $cohort->id)->with('user')->each(function (Research $r) {
            Mail::to($r->user->email)->queue(new ResearchNoticeMail(
                $r->inTopTen() ? 'بحثكِ ضمن البحوث العشرة في برنامج مدارج' : 'نتيجة اختيار البحوث في برنامج مدارج',
                [$r->inTopTen() ? 'يسرّنا إبلاغكِ باختيار بحثكِ ضمن البحوث العشرة المؤهلة للإشراف والتحكيم. تجدين صفحة الإشراف في «بحثي».' : 'نشكر لكِ بحثكِ. لم يكن ضمن البحوث العشرة في هذه الدفعة، ونسأل الله لكِ التوفيق.'],
            ));
        });

        return back()->with('status', 'اختيرت البحوث العشرة وأُبلغت الباحثات.');
    }

    public function assign(Request $request, Research $research): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403);
        $this->ensureInCohort($research);
        abort_unless($research->inTopTen(), 409);

        $data = $request->validate([
            'supervisor_id' => ['nullable', 'integer'],
            'reviewer_ids' => ['array'],
            'reviewer_ids.*' => ['integer'],
        ]);

        if (! empty($data['supervisor_id'])) {
            $supervisor = User::query()->whereKey($data['supervisor_id'])->where('role', Role::Supervisor->value)->firstOrFail();
            $research->forceFill(['supervisor_id' => $supervisor->id])->save();
        }

        foreach ($data['reviewer_ids'] ?? [] as $id) {
            $reviewer = User::query()->whereKey($id)->where('role', Role::Reviewer->value)->firstOrFail();
            if (! Review::query()->where('research_id', $research->id)->where('reviewer_id', $reviewer->id)->exists()) {
                (new Review)->forceFill(['research_id' => $research->id, 'reviewer_id' => $reviewer->id])->save();
                if ($research->status === 'under_review') {
                    Mail::to($reviewer->email)->queue(new ResearchNoticeMail('بحث مسند إليك للتحكيم', ['أُسند إليك بحث للتحكيم في برنامج «مدارج» برمز '.$research->code.'.']));
                }
            }
        }
        Audit::record('research.assigned', $research);

        return back()->with('status', 'حُفظ الإسناد.');
    }

    public function nominate(Request $request, Research $research): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403);
        $this->ensureInCohort($research);
        abort_unless($research->status === 'under_review', 409);
        abort_unless($research->reviews()->whereNotNull('submitted_at')->exists(), 409);

        $research->forceFill(['status' => 'nominated'])->save();
        Audit::record('research.nominated', $research);
        Mail::to($research->user->email)->queue(new ResearchNoticeMail('ترشيح بحثكِ للنشر', ['انتهى تحكيم بحثكِ، ورُشّح للنشر في مجلة الحرمين. مبارك!']));

        return back()->with('status', 'رُشّح البحث للنشر.');
    }

    public function winners(Request $request): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403);
        $cohort = $this->cohort();
        $count = (int) config('madarij.research.winners');
        $ids = array_values(array_unique(array_map('intval', (array) $request->input('ids', []))));

        DB::transaction(function () use ($cohort, $ids, $count) {
            $all = Research::query()->where('cohort_id', $cohort->id)->lockForUpdate()->get();
            if (count($ids) !== $count || $all->whereIn('id', $ids)->whereIn('user_id', $this->traineeIds($cohort))->where('status', 'nominated')->count() !== $count) {
                throw ValidationException::withMessages(['winners' => "اختاري {$count} فائزات من البحوث المرشحة للنشر."]);
            }
            if ($all->contains('status', 'winner')) {
                throw ValidationException::withMessages(['winners' => 'اعتُمدت الفائزات من قبل.']);
            }
            Research::query()->whereIn('id', $ids)->update(['status' => 'winner']);
        });
        Audit::record('research.winners_picked', $cohort, ['research_ids' => $ids]);
        Research::query()->whereIn('id', $ids)->with('user')->each(fn (Research $r) => Mail::to($r->user->email)->queue(
            new ResearchNoticeMail('فوزكِ في برنامج مدارج', ['يسرّنا إبلاغكِ بفوز بحثكِ بإحدى جوائز برنامج «مدارج». تُعلن تفاصيل التكريم في الحفل الختامي.'])
        ));

        return back()->with('status', 'اعتُمدت الفائزات الثلاث.');
    }

    public function download(ResearchVersion $version): StreamedResponse
    {
        $this->ensureInCohort($version->research);

        return Files::download($version);
    }

    private function cohort(): Cohort
    {
        return Cohort::current() ?? abort(404);
    }

    /**
     * Users still in the programme: a withdrawn trainee is not selectable.
     *
     * @return list<int>
     */
    private function traineeIds(Cohort $cohort): array
    {
        return Application::query()->where('cohort_id', $cohort->id)->where('selection', Application::SELECTION_TRAINEE)->pluck('user_id')->all();
    }

    private function ensureInCohort(Research $research): void
    {
        abort_unless($research->cohort_id === $this->cohort()->id, 404);
    }
}
