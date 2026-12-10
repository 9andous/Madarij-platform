<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Cohort;
use App\Models\Faq;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Public content the administration manages: the FAQ and the programme
 * guide (الدليل الإرشادي), downloadable by everyone.
 */
class ContentController extends Controller
{
    public function index(): View
    {
        return view('admin.content', ['faqs' => Faq::query()->orderBy('position')->orderBy('id')->get(), 'cohort' => Cohort::current()]);
    }

    public function storeFaq(Request $request): RedirectResponse
    {
        $data = $request->validate(['question' => ['required', 'string', 'max:300'], 'answer' => ['required', 'string', 'max:3000']]);

        if (! Faq::query()->exists()) {
            foreach ((array) config('madarij.faq') as $i => $item) {
                (new Faq)->forceFill(['question' => $item['q'], 'answer' => $item['a'], 'position' => $i + 1])->save();
            }
        }

        $faq = new Faq;
        $faq->forceFill($data + ['position' => (int) Faq::query()->max('position') + 1])->save();
        Audit::record('faq.created', $faq);

        return back()->with('status', 'أُضيف السؤال.');
    }

    public function deleteFaq(Faq $faq): RedirectResponse
    {
        Audit::record('faq.deleted', $faq);
        $faq->delete();

        return back()->with('status', 'حُذف السؤال.');
    }

    public function uploadGuide(Request $request): RedirectResponse
    {
        $cohort = Cohort::current() ?? abort(404);
        $request->validate(['guide' => ['required', 'file', 'max:51200', 'mimes:pdf']]);

        if ($cohort->guide_path) {
            Storage::disk('local')->delete($cohort->guide_path);
        }
        $cohort->forceFill(['guide_path' => $request->file('guide')->store('guides', 'local')])->save();
        Audit::record('cohort.guide_uploaded', $cohort);

        return back()->with('status', 'رُفع الدليل الإرشادي.');
    }

    public function guide(): StreamedResponse
    {
        $path = Cohort::current()?->guide_path;
        abort_if($path === null || ! Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->download($path, 'madarij-guide.pdf');
    }
}
