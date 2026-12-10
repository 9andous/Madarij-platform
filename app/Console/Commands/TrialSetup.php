<?php

namespace App\Console\Commands;

use App\Enums\Role;
use App\Models\Cohort;
use App\Models\TestQuestion;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

/**
 * Prepares the trial copy (APP_ENV=staging) with fake data only: an admin and
 * a committee account from configured emails, an open cohort and forty
 * placeholder questions. Safwan chose this for the trial on 6 December 2026
 * because the free host has no shell for the interactive admin command.
 * It refuses to run in any other environment.
 */
class TrialSetup extends Command
{
    protected $signature = 'madarij:trial-setup';

    protected $description = 'تهيئة النسخة التجريبية ببيانات وهمية (بيئة staging فقط)';

    public function handle(): int
    {
        if (! app()->environment('staging')) {
            $this->error('هذا الأمر للنسخة التجريبية وحدها.');

            return self::FAILURE;
        }

        foreach (['admin' => Role::Admin, 'committee' => Role::Committee] as $key => $role) {
            $email = strtolower(trim((string) config("madarij.trial.{$key}_email")));

            if ($email === '' || Validator::make(['e' => $email], ['e' => 'email:rfc'])->fails()) {
                continue;
            }

            $user = User::query()->firstOrNew(['email' => $email]);

            if (! $user->exists) {
                $user->name = $role->label().' (تجريبي)';
                $user->forceFill(['role' => $role, 'is_active' => true])->save();
                Audit::record('user.trial_created', $user, ['role' => $role->value]);
            }
        }

        $cohort = Cohort::current();

        if ($cohort === null) {
            $cohort = Cohort::query()->create([
                'name' => 'الدفعة التجريبية',
                'hijri_year' => '1448',
                'application_opens_at' => now()->subHour(),
                'application_closes_at' => now()->addDays(7),
                'application_cap' => 300,
            ]);
            $cohort->makeCurrent();
        }

        if (! TestQuestion::query()->where('cohort_id', $cohort->id)->exists()) {
            foreach (range(1, 40) as $n) {
                TestQuestion::query()->create([
                    'cohort_id' => $cohort->id,
                    'statement' => "عبارة تجريبية رقم {$n} (جوابها ".($n % 2 ? 'صح' : 'خطأ').')',
                    'answer' => $n % 2 === 1,
                ]);
            }
        }

        $this->info('النسخة التجريبية جاهزة.');

        return self::SUCCESS;
    }
}
