<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\Cohort;
use App\Models\TestQuestion;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Eloquent\Factories\Sequence;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Demo data for local development and tests only: fake people, fake
     * emails on the reserved example.test domain. Never run in production.
     */
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            $this->command?->error('البذور التجريبية للتطوير فقط.');

            return;
        }

        $cohort = Cohort::factory()->create();
        $cohort->makeCurrent();
        TestQuestion::factory()->count((int) config('madarij.test.question_count'))
            ->sequence(fn (Sequence $s) => ['answer' => $s->index % 2 === 0, 'statement' => 'عبارة تجريبية رقم '.($s->index + 1).' (جوابها '.($s->index % 2 === 0 ? 'صح' : 'خطأ').')'])
            ->create(['cohort_id' => $cohort->id]);

        foreach ([Role::Admin, Role::Committee, Role::Supervisor, Role::Reviewer] as $role) {
            User::factory()->role($role)->create([
                'name' => 'حساب تجريبي — '.$role->label(),
                'email' => $role->value.'@example.test',
            ]);
        }

        User::factory()->count(5)->create();
    }
}
