<?php

namespace App\Http\Controllers\Reviewer;

use App\Http\Controllers\Controller;
use App\Models\Review;
use App\Support\Audit;
use App\Support\Research\Files;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Blind review (rule ق-18, scenario 18): the reviewer sees only the code and
 * the approved version, never the researcher's name or details.
 */
class ReviewController extends Controller
{
    public function index(Request $request): View
    {
        return view('research.reviewer-index', [
            'reviews' => Review::query()->where('reviewer_id', $request->user()->id)
                ->whereHas('research', fn ($q) => $q->whereIn('status', ['under_review', 'nominated', 'winner']))->with('research')->get(),
        ]);
    }

    public function show(Request $request, Review $review): View
    {
        $this->ensureMine($request, $review);

        return view('research.reviewer-show', [
            'review' => $review,
            'code' => $review->research->code,
            'version' => $review->research->versions()->where('decision', 'approved')->reorder('number', 'desc')->first(),
            'criteria' => config('madarij.research.criteria'),
        ]);
    }

    public function submit(Request $request, Review $review): RedirectResponse
    {
        $this->ensureMine($request, $review);
        abort_if($review->submitted_at !== null, 409);
        abort_unless($review->research->status === 'under_review', 409);

        $count = count((array) config('madarij.research.criteria'));
        $rules = ['recommendation' => ['required', Rule::in(array_keys(Review::RECOMMENDATIONS))], 'notes' => ['nullable', 'string', 'max:5000']];
        for ($i = 1; $i <= $count; $i++) {
            $rules["scores.$i"] = ['required', 'integer', 'between:1,5'];
        }
        $data = $request->validate($rules);

        $review->forceFill(['scores' => array_map('intval', $data['scores']), 'recommendation' => $data['recommendation'], 'notes' => $data['notes'] ?? null, 'submitted_at' => now()])->save();
        Audit::record('review.submitted', $review);

        return redirect()->route('reviews.index')->with('status', 'أُرسل التحكيم. شكراً لك.');
    }

    public function download(Request $request, Review $review): StreamedResponse
    {
        $this->ensureMine($request, $review);
        $version = $review->research->versions()->where('decision', 'approved')->reorder('number', 'desc')->first() ?? abort(404);

        return Files::download($version);
    }

    private function ensureMine(Request $request, Review $review): void
    {
        abort_unless($review->reviewer_id === $request->user()->id && in_array($review->research->status, ['under_review', 'nominated', 'winner'], true), 404);
    }
}
