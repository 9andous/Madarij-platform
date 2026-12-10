<?php

namespace App\Console\Commands;

use App\Mail\AssignmentMail;
use App\Mail\ResearchNoticeMail;
use App\Models\Application;
use App\Models\Assignment;
use App\Models\Cohort;
use App\Models\Research;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;

/**
 * Notification 8: a day before an assignment is due, remind the trainees
 * who have not submitted it. Once per assignment.
 */
class SendAssignmentReminders extends Command
{
    protected $signature = 'madarij:assignment-reminders';

    protected $description = 'تذكير من لم ترسل التكليف قبل موعده بيوم';

    public function handle(): int
    {
        $cohort = Cohort::current();
        if ($cohort === null) {
            return self::SUCCESS;
        }

        $due = Assignment::query()->where('cohort_id', $cohort->id)->whereNull('reminded_at')
            ->whereBetween('due_at', [now(), now()->addDay()])->with('submissions')->get();

        foreach ($due as $assignment) {
            $assignment->forceFill(['reminded_at' => now()])->save();
            $done = $assignment->submissions->pluck('user_id')->all();
            $when = $assignment->due_at->timezone('Asia/Riyadh')->format('Y-m-d H:i');

            Application::query()->where('cohort_id', $cohort->id)->where('selection', Application::SELECTION_TRAINEE)
                ->whereNotIn('user_id', $done)->with('user')
                ->each(fn (Application $a) => Mail::to($a->user->email)->queue(new AssignmentMail($assignment->title, $when, true)));
        }

        $this->remindResearch($cohort);

        return self::SUCCESS;
    }

    /**
     * Notification 11: a day before the research is due, remind the trainees
     * who have not uploaded it. Once per cohort.
     */
    private function remindResearch(Cohort $cohort): void
    {
        $due = $cohort->research_due_at;
        if ($due === null || $due->isPast() || $due->gt(now()->addDay()) || ! Cache::add('research-reminder-'.$cohort->id, true, now()->addDays(2))) {
            return;
        }

        $done = Research::query()->where('cohort_id', $cohort->id)->pluck('user_id')->all();
        $when = $due->timezone('Asia/Riyadh')->format('Y-m-d H:i');
        Application::query()->where('cohort_id', $cohort->id)->where('selection', Application::SELECTION_TRAINEE)
            ->whereNotIn('user_id', $done)->with('user')
            ->each(fn (Application $a) => Mail::to($a->user->email)->queue(new ResearchNoticeMail('تذكير بموعد رفع البحث', ["آخر موعد لرفع بحثكِ كاملاً في برنامج «مدارج» هو {$when} بتوقيت مكة المكرمة، ويُرفع مرة واحدة من «بحثي»."])));
    }
}
