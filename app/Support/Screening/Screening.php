<?php

namespace App\Support\Screening;

use App\Models\Application;
use App\Models\Cohort;
use App\Models\TestAttempt;

/**
 * Screening (requirements ق-07 to ق-13): the score out of a hundred, the
 * quotas, moving unfilled seats to the best scores elsewhere, and the tie
 * order. Pure calculation; approving the list is done by the controller.
 */
final class Screening
{
    /** Quota order: presidency staff first, then by qualification (ق-09). */
    public const CATEGORIES = [
        'presidency' => 'موظفات الرئاسة',
        'masters' => 'ماجستير',
        'bachelor' => 'بكالوريوس',
        'phd' => 'دكتوراه',
    ];

    public const REASONS = [
        'excluded' => 'استثنته اللجنة',
        'requirements' => 'شرط غير مستوفٍ',
        'no_test' => 'لم تؤدِّ الاختبار',
        'below_pass' => 'دون حد الاجتياز',
    ];

    private const QUALIFICATION_RANK = ['phd' => 3, 'masters' => 2, 'bachelor' => 1];

    private const GRADE_RANK = ['excellent' => 2, 'very_good_high' => 1];

    /**
     * @return array{trainees: int, pass_mark: int, quotas: array<string, int>, weights: array<string, mixed>}
     */
    public static function settings(Cohort $cohort): array
    {
        $settings = array_replace_recursive((array) config('madarij.screening'), (array) ($cohort->screening ?? []));
        $settings['weights'] = (array) config('madarij.screening.weights');

        return $settings;
    }

    public static function category(Application $application): string
    {
        return $application->presidency_employee === true ? 'presidency' : (string) $application->qualification;
    }

    /**
     * Rule ق-08. The test part scales the correct answers to the test weight.
     *
     * @return array{test: float, qualification: int, courses: int, grade: int, total: float}
     */
    public static function breakdown(Application $application, int $correct, int $questions, array $weights): array
    {
        $parts = [
            'test' => round($correct / max(1, $questions) * $weights['test'], 2),
            'qualification' => (int) ($weights['qualification'][$application->qualification] ?? 0),
            'courses' => $application->prior_courses === true ? (int) $weights['courses'] : 0,
            'grade' => (int) ($weights['grade'][$application->grade] ?? 0),
        ];
        $parts['total'] = round(array_sum($parts), 2);

        return $parts;
    }

    /**
     * Rule ق-13: the three qualification quotas scale with the trainee count,
     * the presidency quota stays fixed. Largest remainder keeps the sum exact.
     *
     * @param  array<string, int>  $base
     * @return array<string, int>
     */
    public static function proportionalQuotas(int $trainees, array $base): array
    {
        $fixed = (int) $base['presidency'];
        $keys = ['masters', 'bachelor', 'phd'];
        $baseSum = array_sum(array_map(fn ($k) => (int) $base[$k], $keys));
        $seats = max(0, $trainees - $fixed);

        $exact = [];
        foreach ($keys as $k) {
            $exact[$k] = $baseSum > 0 ? $seats * $base[$k] / $baseSum : 0;
        }

        $result = array_map(fn ($v) => (int) floor($v), $exact);
        $left = $seats - array_sum($result);
        $remainders = array_map(fn ($k) => $exact[$k] - $result[$k], array_combine($keys, $keys));
        arsort($remainders);
        foreach (array_keys($remainders) as $k) {
            if ($left-- <= 0) {
                break;
            }
            $result[$k]++;
        }

        return ['presidency' => $fixed] + $result;
    }

    /**
     * Rank every submitted application of the cohort and pick the trainees.
     *
     * @return array{rows: list<array<string, mixed>>, ties: list<int>, settings: array<string, mixed>, filled: array<string, int>}
     */
    public static function rank(Cohort $cohort): array
    {
        $settings = self::settings($cohort);

        $applications = Application::query()
            ->where('cohort_id', $cohort->id)
            ->where('status', Application::STATUS_SUBMITTED)
            ->with('attempt')
            ->get();

        $rows = [];
        foreach ($applications as $application) {
            $attempt = $application->attempt;

            // An attempt whose time ran out is scored now (scenario 9).
            if ($attempt instanceof TestAttempt && ! $attempt->isFinished() && $attempt->isExpired()) {
                $attempt->finish();
            }

            $correct = $attempt?->isFinished() ? (int) $attempt->score : null;
            $questions = $attempt ? count((array) $attempt->question_ids) : 0;

            $reason = match (true) {
                $application->isExcluded() => 'excluded',
                $application->meets_requirements !== true => 'requirements',
                $correct === null => 'no_test',
                $correct < $settings['pass_mark'] => 'below_pass',
                default => null,
            };

            $rows[] = [
                'application' => $application,
                'category' => self::category($application),
                'correct' => $correct,
                'breakdown' => $correct === null ? null : self::breakdown($application, $correct, $questions, $settings['weights']),
                'eligible' => $reason === null,
                'reason' => $reason,
                'seat' => null,
            ];
        }

        usort($rows, [self::class, 'compare']);

        $filled = array_fill_keys(array_keys(self::CATEGORIES), 0);
        $selected = 0;

        foreach (array_keys(self::CATEGORIES) as $category) {
            $quota = (int) ($settings['quotas'][$category] ?? 0);
            foreach ($rows as $i => $row) {
                if ($filled[$category] >= $quota) {
                    break;
                }
                if ($row['eligible'] && $row['category'] === $category) {
                    $rows[$i]['seat'] = 'quota';
                    $filled[$category]++;
                    $selected++;
                }
            }
        }

        // Rule ق-11: unfilled seats go to the highest scores across the rest.
        foreach ($rows as $i => $row) {
            if ($selected >= $settings['trainees']) {
                break;
            }
            if ($row['eligible'] && $row['seat'] === null) {
                $rows[$i]['seat'] = 'transfer';
                $selected++;
            }
        }

        return ['rows' => $rows, 'ties' => self::boundaryTies($rows), 'settings' => $settings, 'filled' => $filled];
    }

    /**
     * Rule ق-12: score, then qualification, grade, test, courses, and the
     * earlier submission.
     */
    private static function compare(array $a, array $b): int
    {
        $key = fn (array $r) => [
            $r['eligible'] ? 1 : 0,
            $r['breakdown']['total'] ?? -1,
            self::QUALIFICATION_RANK[$r['application']->qualification] ?? 0,
            self::GRADE_RANK[$r['application']->grade] ?? 0,
            $r['breakdown']['test'] ?? -1,
            $r['breakdown']['courses'] ?? -1,
        ];

        return ($key($b) <=> $key($a))
            ?: ($a['application']->submitted_at <=> $b['application']->submitted_at)
            ?: ($a['application']->id <=> $b['application']->id);
    }

    /**
     * Eligible applicants left out while someone with the same total got a
     * seat: the committee reviews these before approving (لوحة الفرز).
     *
     * @return list<int> application ids on both sides of the boundary
     */
    private static function boundaryTies(array $rows): array
    {
        $selectedTotals = [];
        foreach ($rows as $row) {
            if ($row['seat'] !== null) {
                $selectedTotals[(string) $row['breakdown']['total']][] = $row['application']->id;
            }
        }

        $ties = [];
        foreach ($rows as $row) {
            $total = (string) ($row['breakdown']['total'] ?? '');
            if ($row['eligible'] && $row['seat'] === null && isset($selectedTotals[$total])) {
                $ties = [...$ties, $row['application']->id, ...$selectedTotals[$total]];
            }
        }

        return array_values(array_unique($ties));
    }
}
