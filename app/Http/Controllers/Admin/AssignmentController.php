<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\AssignmentMail;
use App\Models\Application;
use App\Models\Assignment;
use App\Models\Cohort;
use App\Models\Submission;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Assignments and the research plan: the administration sets them and sees
 * who submitted, late or missing (report «التكليفات»).
 */
class AssignmentController extends Controller
{
    private const TZ = 'Asia/Riyadh';

    public function index(): View
    {
        $cohort = $this->cohort();
        $trainees = Application::query()->where('cohort_id', $cohort->id)->where('selection', Application::SELECTION_TRAINEE)->orderBy('full_name')->get();

        return view('admin.assignments', [
            'assignments' => Assignment::query()->where('cohort_id', $cohort->id)->with('submissions')->orderBy('due_at')->get(),
            'trainees' => $trainees,
            'tz' => self::TZ,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $cohort = $this->cohort();
        $data = $request->validate([
            'kind' => ['required', Rule::in(array_keys(Assignment::KINDS))],
            'title' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:3000'],
            'due_at' => ['required', 'date'],
        ]);

        $assignment = new Assignment;
        $assignment->forceFill([
            'cohort_id' => $cohort->id,
            'kind' => $data['kind'],
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'due_at' => Carbon::parse($data['due_at'], self::TZ)->utc(),
        ])->save();
        Audit::record('assignment.created', $assignment);

        $due = $assignment->due_at->timezone(self::TZ)->format('Y-m-d H:i');
        Application::query()->where('cohort_id', $cohort->id)->where('selection', Application::SELECTION_TRAINEE)->with('user')
            ->each(fn (Application $a) => Mail::to($a->user->email)->queue(new AssignmentMail($assignment->title, $due, false)));

        return back()->with('status', 'أُضيف التكليف وأُبلغت المتدربات.');
    }

    public function download(Submission $submission): StreamedResponse
    {
        abort_unless($submission->assignment->cohort_id === $this->cohort()->id, 404);
        abort_unless(Storage::disk('local')->exists($submission->file_path), 404);
        Audit::record('submission.downloaded', $submission);

        return Storage::disk('local')->download($submission->file_path, 'submission-'.$submission->id.'.'.pathinfo($submission->file_path, PATHINFO_EXTENSION));
    }

    private function cohort(): Cohort
    {
        return Cohort::current() ?? abort(404);
    }
}
