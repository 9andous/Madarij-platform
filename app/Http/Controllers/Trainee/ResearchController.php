<?php

namespace App\Http\Controllers\Trainee;

use App\Http\Controllers\Controller;
use App\Models\Cohort;
use App\Models\Research;
use App\Models\ResearchVersion;
use App\Support\Audit;
use App\Support\Research\Scrub;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * «بحثي»: the final research upload in stage three (once, before the due
 * date), and revised versions in stage four for the ten only.
 */
class ResearchController extends Controller
{
    public function show(Request $request): View
    {
        abort_if($request->user()->traineeApplication() === null, 403);
        $cohort = Cohort::current();

        return view('research.mine', [
            'cohort' => $cohort,
            'research' => Research::query()->where('cohort_id', $cohort->id)->where('user_id', $request->user()->id)->with(['versions', 'notes', 'sessions'])->first(),
        ]);
    }

    public function upload(Request $request): RedirectResponse
    {
        abort_if($request->user()->traineeApplication() === null, 403);
        $cohort = Cohort::current();
        $request->validate(['file' => ['required', 'file', 'max:'.config('madarij.research.max_kb'), 'mimes:pdf,docx']]);
        if ($error = $this->cleanUpload($request)) {
            throw ValidationException::withMessages(['file' => $error]);
        }

        $research = Research::query()->where('cohort_id', $cohort->id)->where('user_id', $request->user()->id)->with('versions')->first();

        if ($research === null) {
            if ($cohort->research_due_at === null || $cohort->research_due_at->isPast()) {
                throw ValidationException::withMessages(['file' => 'رفع البحث غير متاح الآن.']);
            }

            DB::transaction(function () use ($cohort, $request, &$research) {
                $research = new Research;
                $research->forceFill(['cohort_id' => $cohort->id, 'user_id' => $request->user()->id, 'code' => 'R-'.strtoupper(Str::random(8))])->save();
                $this->addVersion($research, $request, 1);
            });
            Audit::record('research.submitted', $research);

            return redirect()->route('research')->with('status', 'استُلم بحثكِ. شكراً لكِ.');
        }

        $last = $research->versions->last();
        if ($research->status !== 'top10' || $last?->decision !== 'returned') {
            throw ValidationException::withMessages(['file' => $research->inTopTen()
                ? 'تُرفع النسخة المعدلة بعد أن يعيدها المشرف للتعديل.'
                : 'البحث يُرفع مرة واحدة بصورته النهائية.']);
        }

        $this->addVersion($research, $request, $last->number + 1);
        Audit::record('research.version_uploaded', $research);

        return redirect()->route('research')->with('status', 'استُلمت النسخة المعدلة.');
    }

    private function cleanUpload(Request $request): ?string
    {
        return Scrub::clean($request->file('file'));
    }

    private function addVersion(Research $research, Request $request, int $number): void
    {
        $version = new ResearchVersion;
        $version->forceFill([
            'research_id' => $research->id,
            'number' => $number,
            'file_path' => $request->file('file')->storeAs('research', Str::random(40).'.'.Scrub::type($request->file('file')), 'local'),
        ])->save();
    }
}
