<?php

namespace App\Http\Controllers\Screening;

use App\Http\Controllers\Controller;
use App\Mail\MeasurementOpenedMail;
use App\Models\Application;
use App\Models\Cohort;
use App\Support\Audit;
use App\Support\Measurement\Results;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Pre and post results for the committee and the administration only
 * (rule ق-24); the administration opens the post measurement.
 */
class MeasurementResultsController extends Controller
{
    public function index(Request $request): View
    {
        $cohort = $this->cohort();
        $results = Results::for($cohort);
        $search = trim((string) $request->query('q', ''));
        if ($search !== '') {
            $results['people'] = array_values(array_filter($results['people'], fn ($p) => str_contains((string) $p['name'], $search)));
        }

        return view('measure.results', ['cohort' => $cohort, 'results' => $results, 'search' => $search]);
    }

    public function openPost(Request $request): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403);
        $cohort = $this->cohort();
        abort_unless($cohort->isScreeningApproved(), 409);

        if ($cohort->post_measure_opened_at === null) {
            $cohort->forceFill(['post_measure_opened_at' => now()])->save();
            Audit::record('measurement.post_opened', $cohort);

            Application::query()->where('cohort_id', $cohort->id)->where('selection', Application::SELECTION_TRAINEE)->with('user')
                ->each(fn (Application $a) => Mail::to($a->user->email)->queue(new MeasurementOpenedMail('post')));
        }

        return back()->with('status', 'فُتح القياس البعدي، وأُبلغت المتدربات.');
    }

    public function export(): StreamedResponse
    {
        $cohort = $this->cohort();
        $results = Results::for($cohort);
        $skills = (array) config('madarij.measure.skills');
        Audit::record('measurement.exported', $cohort);

        return response()->streamDownload(function () use ($results, $skills) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['المهارة', 'متوسط القبلي', 'متوسط البعدي', 'الفرق']);
            foreach ($results['skills'] as $row) {
                fputcsv($out, [self::cell($row['skill']), $row['pre'], $row['post'], $row['diff']]);
            }
            fputcsv($out, []);
            $head = ['رقم الطلب', 'الاسم'];
            foreach ($skills as $i => $skill) {
                $head[] = 'قبلي '.($i + 1);
                $head[] = 'بعدي '.($i + 1);
            }
            fputcsv($out, $head);
            foreach ($results['people'] as $p) {
                $line = [$p['reference'], self::cell((string) $p['name'])];
                foreach (array_keys($skills) as $i) {
                    $line[] = $p['pre'][(string) ($i + 1)] ?? '';
                    $line[] = $p['post'][(string) ($i + 1)] ?? '';
                }
                fputcsv($out, $line);
            }
            fclose($out);
        }, 'measurement-results.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Neutralise spreadsheet formulas in exported text (security plan 4.4).
     */
    private static function cell(string $value): string
    {
        return preg_match('/^[=+\-@\t\r]/', $value) ? "'".$value : $value;
    }

    private function cohort(): Cohort
    {
        return Cohort::current() ?? abort(404);
    }
}
