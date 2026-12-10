<?php

namespace Tests\Feature\Auth;

use App\Mail\LoginCodeMail;
use App\Models\User;
use App\Support\Auth\Totp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class TwoFactorTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        config(['madarij.auth.team_two_factor' => true]);
    }

    private function passEmailStep(User $user): void
    {
        $this->post('/login', ['email' => $user->email]);

        $code = null;
        Mail::assertSent(LoginCodeMail::class, function (LoginCodeMail $mail) use (&$code) {
            $code = $mail->code;

            return true;
        });

        $this->post('/login/verify', ['code' => $code]);
    }

    public function test_team_member_without_second_factor_must_set_it_up(): void
    {
        $admin = User::factory()->admin()->create();

        $this->passEmailStep($admin);

        $this->assertGuest();
        $this->get('/two-factor/setup')->assertOk()->assertSee('تفعيل التحقق بخطوتين');

        $secret = session('two_factor.setup_secret');
        $this->post('/two-factor/setup', ['code' => Totp::code($secret, time())])
            ->assertOk()
            ->assertSee('رموز الاسترداد');

        $this->assertAuthenticatedAs($admin);
        $admin->refresh();
        $this->assertTrue($admin->hasTwoFactor());
        $this->assertCount(8, $admin->two_factor_recovery_codes);
        $this->assertDatabaseHas('audit_logs', ['action' => 'auth.two_factor_enabled', 'subject_id' => $admin->id]);
    }

    public function test_wrong_setup_code_does_not_enable_or_sign_in(): void
    {
        $admin = User::factory()->admin()->create();

        $this->passEmailStep($admin);
        $this->get('/two-factor/setup');

        $this->post('/two-factor/setup', ['code' => '000000'])->assertSessionHasErrors('code');

        $this->assertGuest();
        $this->assertFalse($admin->fresh()->hasTwoFactor());
    }

    public function test_challenge_accepts_a_valid_code_once(): void
    {
        $secret = Totp::generateSecret();
        $admin = User::factory()->admin()->create();
        $admin->confirmTwoFactor($secret, 0);

        $this->passEmailStep($admin);
        $this->assertGuest();

        $code = Totp::code($secret, time());
        $this->post('/two-factor/challenge', ['code' => $code])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($admin);

        // Replaying the same code in a new sign-in fails.
        $this->post('/logout');
        $this->travel(61)->seconds();
        $this->passEmailStep($admin);
        $this->post('/two-factor/challenge', ['code' => $code])->assertSessionHasErrors('code');
        $this->assertGuest();
    }

    public function test_recovery_code_works_once(): void
    {
        $admin = User::factory()->admin()->create();
        $codes = $admin->confirmTwoFactor(Totp::generateSecret(), 0);

        $this->passEmailStep($admin);
        $this->post('/two-factor/challenge', ['recovery_code' => $codes[0]])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($admin);

        $this->post('/logout');
        $this->travel(61)->seconds();
        $this->passEmailStep($admin);
        $this->post('/two-factor/challenge', ['recovery_code' => $codes[0]])->assertSessionHasErrors('code');
        $this->assertGuest();
    }

    public function test_second_factor_pages_need_the_email_step_first(): void
    {
        $this->get('/two-factor/challenge')->assertRedirect('/login');
        $this->get('/two-factor/setup')->assertRedirect('/login');
    }

    public function test_applicants_skip_the_second_factor(): void
    {
        $applicant = User::factory()->create();

        $this->passEmailStep($applicant);

        $this->assertAuthenticatedAs($applicant);
    }
}
