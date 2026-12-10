<?php

namespace App\Console\Commands;

use App\Mail\TestReminderMail;
use App\Models\Application;
use App\Models\Cohort;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

/**
 * Notification 3: a day before the test closes, remind applicants who
 * submitted but have not finished the test. Each applicant once.
 */
class SendTestReminders extends Command
{
    protected $signature = 'madarij:test-reminders';

    protected $description = 'تذكير من أرسلت طلبها ولم تؤدِّ الاختبار قبل إغلاقه بيوم';

    public function handle(): int
    {
        $cohort = Cohort::current();
        $closes = $cohort?->test_closes_at ?? $cohort?->application_closes_at;

        if ($closes === null || $closes->isPast() || $closes->gt(now()->addDay())) {
            return self::SUCCESS;
        }

        $sent = 0;
        Application::query()
            ->where('cohort_id', $cohort->id)
            ->where('status', Application::STATUS_SUBMITTED)
            ->whereNull('test_reminded_at')
            ->whereDoesntHave('attempt', fn ($q) => $q->whereNotNull('finished_at'))
            ->with('user')
            ->each(function (Application $application) use (&$sent) {
                $application->forceFill(['test_reminded_at' => now()])->save();
                Mail::to($application->user->email)->queue(new TestReminderMail($application->reference));
                $sent++;
            });

        $this->info("أُرسل {$sent} تذكيراً.");

        return self::SUCCESS;
    }
}
