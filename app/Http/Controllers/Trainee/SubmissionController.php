<?php

namespace App\Http\Controllers\Trainee;

use App\Http\Controllers\Controller;
use App\Models\Assignment;
use App\Models\Cohort;
use App\Models\Submission;
use App\Support\Audit;
use App\Support\Research\Scrub;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class SubmissionController extends Controller
{
    public function store(Request $request, Assignment $assignment): RedirectResponse
    {
        abort_if($request->user()->traineeApplication() === null, 403);
        abort_unless($assignment->cohort_id === Cohort::current()?->id, 404);

        $request->validate(['file' => ['required', 'file', 'max:'.config('madarij.uploads.max_kb'), 'mimes:pdf,docx', function (string $attribute, mixed $file, Closure $fail): void {
            if ($file instanceof UploadedFile && Scrub::type($file) === 'pdf' && Scrub::hasActiveContent($file->getRealPath())) {
                $fail('الملف يحوي محتوى نشطاً، أو تعذّرت قراءته. احفظيه PDF من جديد ثم ارفعيه.');
            }
        }]]);

        $submission = Submission::query()->where('assignment_id', $assignment->id)->where('user_id', $request->user()->id)->first() ?? new Submission;
        if ($submission->exists) {
            Storage::disk('local')->delete($submission->file_path);
        }

        $submission->forceFill([
            'assignment_id' => $assignment->id,
            'user_id' => $request->user()->id,
            'file_path' => $request->file('file')->store('submissions', 'local'),
            'submitted_at' => now(),
            'is_late' => now()->greaterThan($assignment->due_at),
        ])->save();
        Audit::record('submission.uploaded', $submission, ['late' => $submission->is_late]);

        return redirect()->route('journey')->with('status', $submission->is_late ? 'استُلم الملف، وعُلّم «متأخر».' : 'استُلم الملف.');
    }
}
