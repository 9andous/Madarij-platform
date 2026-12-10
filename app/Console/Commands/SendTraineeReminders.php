<?php

namespace App\Console\Commands;

use App\Mail\ResearchNoticeMail;
use App\Models\Application;
use App\Models\Cohort;
use App\Models\Measurement;
use App\Models\Meeting;
use App\Support\Attendance\Rate;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

/**
 * Notification 9: one email when a trainee reaches the one-absence warning.
 * Notification 18: a day before the first meeting, remind trainees who have
 * not sent the pre measurement. And within three days before the ceremony,
 * remind trainees who have not sent the post measurement. Each once per trainee.
 */
class SendTraineeReminders extends Command
{
    protected $signature = 'madarij:trainee-reminders';

    protected $description = 'تنبيه الاقتراب من حد الحضور وتذكير القياسين القبلي والبعدي';

    public function handle(): int
    {
        $cohort = Cohort::current();
        if ($cohort === null || ! $cohort->isScreeningApproved()) {
            return self::SUCCESS;
        }

        $trainees = Application::query()->where('cohort_id', $cohort->id)->where('selection', Application::SELECTION_TRAINEE)->with('user')->get();

        foreach ($trainees->whereNull('attendance_warned_at') as $application) {
            if (Rate::for($cohort, $application->user_id)['state'] === 'warning') {
                $application->forceFill(['attendance_warned_at' => now()])->save();
                Mail::to($application->user->email)->queue(new ResearchNoticeMail('تنبيه: اقتربتِ من حد الحضور', ['نسبة حضوركِ في برنامج «مدارج» قريبة من حد 90%، وغياب واحد آخر ينزل بكِ عنه. تجدين التفاصيل في «رحلتي».']));
            }
        }

        $first = Meeting::query()->whereHas('course', fn ($q) => $q->where('cohort_id', $cohort->id))->orderBy('starts_at')->first();
        if ($first !== null && $first->starts_at->isFuture() && $first->starts_at->lte(now()->addDay())) {
            $done = Measurement::query()->where('cohort_id', $cohort->id)->where('kind', 'pre')->whereNotNull('submitted_at')->pluck('user_id')->all();
            foreach ($trainees->whereNull('pre_measure_reminded_at')->whereNotIn('user_id', $done) as $application) {
                $application->forceFill(['pre_measure_reminded_at' => now()])->save();
                Mail::to($application->user->email)->queue(new ResearchNoticeMail('تذكير: القياس القبلي قبل اللقاء الأول', ['يبدأ اللقاء الأول غداً. أكملي القياس القبلي لمهارات البحث قبله، في دقائق، من «رحلتي».']));
            }
        }

        $ceremony = $cohort->ceremony_at;
        if ($cohort->post_measure_opened_at !== null && $ceremony !== null && $ceremony->isFuture() && $ceremony->lte(now()->addDays(3))) {
            $done = Measurement::query()->where('cohort_id', $cohort->id)->where('kind', 'post')->whereNotNull('submitted_at')->pluck('user_id')->all();
            foreach ($trainees->whereNull('post_measure_reminded_at')->whereNotIn('user_id', $done) as $application) {
                $application->forceFill(['post_measure_reminded_at' => now()])->save();
                Mail::to($application->user->email)->queue(new ResearchNoticeMail('تذكير: القياس البعدي قبل حفل التكريم', ['يقترب حفل تكريم برنامج «مدارج». أكملي القياس البعدي لمهارات البحث قبله من «رحلتي»، فهو يقيس أثر البرنامج عليكِ.']));
            }
        }

        return self::SUCCESS;
    }
}
