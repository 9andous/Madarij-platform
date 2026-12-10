<?php

namespace App\Support\Measurement;

use App\Models\Application;
use App\Models\Cohort;
use App\Models\Measurement;

/**
 * Pre and post results: average per skill over those who completed both
 * (requirements, «الحساب»), two decimals, and the difference.
 */
final class Results
{
    /**
     * @return array{trainees: int, pre_done: int, post_done: int, both: int, skills: list<array{skill: string, pre: ?float, post: ?float, diff: ?float}>, improvement: ?float, people: list<array<string, mixed>>}
     */
    public static function for(Cohort $cohort): array
    {
        $skills = (array) config('madarij.measure.skills');
        $trainees = Application::query()->where('cohort_id', $cohort->id)->where('selection', Application::SELECTION_TRAINEE)->get();
        $submitted = Measurement::query()->where('cohort_id', $cohort->id)->whereNotNull('submitted_at')->get()->groupBy('user_id');

        $both = [];
        $people = [];
        foreach ($trainees as $application) {
            $mine = $submitted->get($application->user_id, collect())->keyBy('kind');
            $people[] = ['name' => $application->full_name, 'reference' => $application->reference, 'pre' => $mine->get('pre')?->ratings, 'post' => $mine->get('post')?->ratings];
            if ($mine->has('pre') && $mine->has('post')) {
                $both[] = [$mine->get('pre')->ratings, $mine->get('post')->ratings];
            }
        }

        $rows = [];
        foreach ($skills as $i => $skill) {
            $key = (string) ($i + 1);
            $pre = $both === [] ? null : round(array_sum(array_map(fn ($m) => (int) $m[0][$key], $both)) / count($both), 2);
            $post = $both === [] ? null : round(array_sum(array_map(fn ($m) => (int) $m[1][$key], $both)) / count($both), 2);
            $rows[] = ['skill' => (string) $skill, 'pre' => $pre, 'post' => $post, 'diff' => ($pre === null || $post === null) ? null : round($post - $pre, 2)];
        }

        $diffs = array_values(array_filter(array_column($rows, 'diff'), fn ($d) => $d !== null));

        return [
            'trainees' => $trainees->count(),
            'pre_done' => $submitted->filter(fn ($g) => $g->contains('kind', 'pre'))->count(),
            'post_done' => $submitted->filter(fn ($g) => $g->contains('kind', 'post'))->count(),
            'both' => count($both),
            'skills' => $rows,
            'improvement' => $diffs === [] ? null : round(array_sum($diffs) / count($diffs), 2),
            'people' => $people,
        ];
    }
}
