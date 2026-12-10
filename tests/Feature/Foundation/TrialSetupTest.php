<?php

namespace Tests\Feature\Foundation;

use App\Enums\Role;
use App\Models\Cohort;
use App\Models\TestQuestion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TrialSetupTest extends TestCase
{
    use RefreshDatabase;

    public function test_refuses_outside_the_trial_environment(): void
    {
        config(['madarij.trial.admin_email' => 'admin@example.test']);

        $this->artisan('madarij:trial-setup')->assertFailed();

        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('cohorts', 0);
    }

    public function test_prepares_fake_data_once(): void
    {
        $this->app['env'] = 'staging';
        config(['madarij.trial.admin_email' => 'Admin@Example.test', 'madarij.trial.committee_email' => 'committee@example.test']);

        $this->artisan('madarij:trial-setup')->assertSuccessful();
        $this->artisan('madarij:trial-setup')->assertSuccessful();

        $this->assertSame(Role::Admin, User::query()->where('email', 'admin@example.test')->sole()->role);
        $this->assertSame(Role::Committee, User::query()->where('email', 'committee@example.test')->sole()->role);
        $this->assertTrue(Cohort::current()->isApplicationWindowOpen());
        $this->assertSame(40, TestQuestion::query()->count());
    }

    public function test_trial_banner_only_in_staging(): void
    {
        $this->get('/')->assertDontSee('نسخة تجريبية للاختبار فقط');

        $this->app['env'] = 'staging';
        $this->get('/')->assertSee('نسخة تجريبية للاختبار فقط')->assertSee('noindex', false);
    }
}
