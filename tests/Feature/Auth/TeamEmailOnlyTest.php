<?php

namespace Tests\Feature\Auth;

use App\Mail\LoginCodeMail;
use App\Mail\TeamSignInAlertMail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class TeamEmailOnlyTest extends TestCase
{
    use RefreshDatabase;

    private function signIn(User $user): void
    {
        $this->post('/login', ['email' => $user->email]);

        $code = null;
        Mail::assertSent(LoginCodeMail::class, function (LoginCodeMail $mail) use (&$code) {
            $code = $mail->code;

            return true;
        });

        $this->post('/login/verify', ['code' => $code])->assertRedirect(route('dashboard'));
    }

    public function test_team_member_signs_in_with_the_email_code_and_gets_an_alert(): void
    {
        Mail::fake();
        config(['madarij.auth.team_two_factor' => false]);
        $admin = User::factory()->admin()->create();

        $this->signIn($admin);

        $this->assertAuthenticatedAs($admin);
        Mail::assertQueued(TeamSignInAlertMail::class, fn ($m) => $m->hasTo($admin->email));
    }

    public function test_applicants_get_no_sign_in_alert(): void
    {
        Mail::fake();
        $applicant = User::factory()->create();

        $this->signIn($applicant);

        Mail::assertNotQueued(TeamSignInAlertMail::class);
    }

    public function test_other_admins_are_copied_and_team_sessions_expire_when_idle(): void
    {
        Mail::fake();
        config(['madarij.auth.team_two_factor' => false]);
        $other = User::factory()->admin()->create();
        $committee = User::factory()->committee()->create();

        $this->signIn($committee);
        Mail::assertQueued(TeamSignInAlertMail::class, fn ($m) => $m->hasTo($committee->email) && $m->hasBcc($other->email));

        $this->get('/dashboard')->assertOk();
        $this->travel(31)->minutes();
        $this->get('/dashboard')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_code_emails_have_a_daily_ceiling_per_address(): void
    {
        Mail::fake();
        config(['madarij.auth.sends_per_hour' => 100]);

        for ($i = 0; $i < 10; $i++) {
            $this->post('/login', ['email' => 'many@example.test']);
            $this->travel(61)->seconds();
        }
        $this->post('/login', ['email' => 'many@example.test'])->assertSessionHasErrors('email');

        Mail::assertSentCount(10);
    }

    public function test_team_sessions_end_after_eight_hours_even_when_active(): void
    {
        Mail::fake();
        config(['madarij.auth.team_two_factor' => false]);
        $admin = User::factory()->admin()->create();
        $this->signIn($admin);

        for ($i = 0; $i < 16; $i++) {
            $this->travel(29)->minutes();
            $this->get('/dashboard')->assertOk();
        }
        $this->travel(29)->minutes();
        $this->get('/dashboard')->assertRedirect(route('login'));
    }

    public function test_turnstile_is_required_once_configured(): void
    {
        Mail::fake();
        config(['madarij.turnstile.site_key' => 'site', 'madarij.turnstile.secret' => 'secret']);
        Http::fake(['challenges.cloudflare.com/*' => Http::response(['success' => true])]);

        $this->get('/login')->assertSee('cf-turnstile', false);
        $this->post('/login', ['email' => 'a@example.test'])->assertSessionHasErrors('email');
        Mail::assertNothingSent();

        $this->post('/login', ['email' => 'a@example.test', 'cf-turnstile-response' => 'token'])->assertRedirect(route('login.verify'));
        Mail::assertSentCount(1);
    }
}
