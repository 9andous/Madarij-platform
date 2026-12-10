<?php

namespace App\Support\Attendance;

use App\Models\Attendance;
use App\Models\Cohort;
use App\Models\Meeting;

/**
 * Attendance rate (rule ق-14): meetings attended over meetings held, against
 * the 90% threshold, with a warning when one more absence would drop below.
 */
final class Rate
{
    /**
     * @return array{held: int, attended: int, planned: int, percent: ?float, state: string}
     */
    public static function for(Cohort $cohort, int $userId): array
    {
        $meetings = Meeting::query()->whereHas('course', fn ($q) => $q->where('cohort_id', $cohort->id))->get();
        $held = $meetings->filter(fn (Meeting $m) => $m->isHeld());
        $attended = Attendance::query()->where('user_id', $userId)->whereIn('meeting_id', $held->pluck('id'))->count();

        $planned = $meetings->count();
        $threshold = (int) config('madarij.attendance.threshold');
        $allowed = (int) floor($planned * (100 - $threshold) / 100);
        $absences = $held->count() - $attended;

        $state = match (true) {
            $held->isEmpty() => 'none',
            $absences > $allowed => 'below',
            $absences === $allowed && $held->count() < $planned => 'warning',
            default => 'ok',
        };

        return [
            'held' => $held->count(),
            'attended' => $attended,
            'planned' => $planned,
            'percent' => $held->isEmpty() ? null : round($attended / $held->count() * 100, 2),
            'state' => $state,
        ];
    }
}
