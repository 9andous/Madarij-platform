<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\Cohort;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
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

        Cohort::factory()->create()->makeCurrent();

        foreach ([Role::Admin, Role::Committee, Role::Supervisor, Role::Reviewer] as $role) {
            User::factory()->role($role)->create([
                'name' => 'حساب تجريبي — '.$role->label(),
                'email' => $role->value.'@example.test',
            ]);
        }

        User::factory()->count(5)->create();
    }
}
