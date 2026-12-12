<?php

namespace App\Http\Controllers\Supervisor;

use App\Http\Controllers\Controller;
use App\Mail\ResearchNoticeMail;
use App\Models\Research;
use App\Models\ResearchVersion;
use App\Models\SupervisionNote;
use App\Models\SupervisionSession;
use App\Models\User;
use App\Support\Audit;
use App\Support\Research\Files;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Limited supervision in stage four, for the supervisor's assigned
 * researches only: notes on paragraphs, Zoom sessions, and the decision on
 * the latest version (send to review, or return for revision).
 */
class SupervisionController extends Controller
{
    public function index(Request $request): View
    {
        return view('research.supervisor-index', [
            'researches' => Research::query()->where('supervisor_id', $request->user()->id)->with('versions')->get(),
        ]);
    }

    public function show(Request $request, Research $research): View
    {
        $this->ensureAssigned($request, $research);

        return view('research.supervisor-show', ['research' => $research->load(['versions', 'notes', 'sessions'])]);
    }

    public function note(Request $request, Research $research): RedirectResponse
    {
        $this->ensureAssigned($request, $research);
        $data = $request->validate(['paragraph' => ['nullable', 'string', 'max:60'], 'body' => ['required', 'string', 'max:3000']]);
        $version = $research->latestVersion() ?? abort(409);

        (new SupervisionNote)->forceFill(['research_id' => $research->id, 'version_id' => $version->id, 'author_id' => $request->user()->id] + $data)->save();
        Audit::record('supervision.note_added', $research);
        $this->tellResearcher($research, 'ملحوظة جديدة من المشرف على بحثكِ في «مدارج». تجدينها في «بحثي».');

        return back()->with('status', 'أُضيفت الملحوظة.');
    }

    public function session(Request $request, Research $research): RedirectResponse
    {
        $this->ensureAssigned($request, $research);
        $data = $request->validate(['starts_at' => ['required', 'date', 'after:now'], 'zoom_url' => ['nullable', 'url:https', 'max:500']]);

        (new SupervisionSession)->forceFill([
            'research_id' => $research->id,
            'starts_at' => Carbon::parse($data['starts_at'], 'Asia/Riyadh')->utc(),
            'zoom_url' => $data['zoom_url'] ?? null,
        ])->save();
        Audit::record('supervision.session_added', $research);
        $this->tellResearcher($research, 'حُدد موعد جلسة إشراف على بحثكِ في «مدارج». تجدين الموعد ورابطه في «بحثي».');

        return back()->with('status', 'أُضيفت الجلسة.');
    }

    public function decide(Request $request, Research $research): RedirectResponse
    {
        $this->ensureAssigned($request, $research);
        $data = $request->validate(['decision' => ['required', Rule::in(['approved', 'returned'])]]);

        // Checked again under the row lock, so two decisions sent together cannot both pass.
        DB::transaction(function () use ($research, $data) {
            $locked = Research::query()->whereKey($research->id)->lockForUpdate()->firstOrFail();
            abort_unless($locked->status === 'top10', 409);
            $version = $locked->latestVersion() ?? abort(409);
            abort_if($version->decision !== null, 409);

            $version->forceFill(['decision' => $data['decision'], 'decided_at' => now()])->save();
            if ($data['decision'] === 'approved') {
                $locked->forceFill(['status' => 'under_review'])->save();
            }
        });
        Audit::record('research.version_decided', $research, ['decision' => $data['decision']]);

        if ($data['decision'] === 'approved') {
            $this->tellResearcher($research, 'اعتمد المشرف نسخة بحثكِ ورفعها للتحكيم.');
            $reviewers = User::query()->whereIn('id', $research->reviews()->pluck('reviewer_id'))->get();
            foreach ($reviewers as $reviewer) {
                Mail::to($reviewer->email)->queue(new ResearchNoticeMail('بحث مسند إليك للتحكيم', ['أُسند إليك بحث للتحكيم في برنامج «مدارج» برمز '.$research->code.'.']));
            }
        } else {
            $this->tellResearcher($research, 'أعاد المشرف بحثكِ للتعديل. اطّلعي على الملحوظات في «بحثي» وارفعي النسخة المعدلة.');
        }

        return back()->with('status', 'حُفظ القرار.');
    }

    public function download(Request $request, ResearchVersion $version): StreamedResponse
    {
        $this->ensureAssigned($request, $version->research);

        return Files::download($version);
    }

    private function ensureAssigned(Request $request, Research $research): void
    {
        abort_unless($research->supervisor_id === $request->user()->id && $research->inTopTen(), 404);
    }

    private function tellResearcher(Research $research, string $line): void
    {
        Mail::to($research->user->email)->queue(new ResearchNoticeMail('إشعار من الإشراف على بحثكِ', [$line]));
    }
}
