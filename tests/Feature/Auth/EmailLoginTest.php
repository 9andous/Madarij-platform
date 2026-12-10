<?php

namespace Tests\Feature\Auth;

use App\Enums\Role;
use App\Mail\LoginCodeMail;
use App\Models\LoginCode;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class EmailLoginTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
    }

    private function requestCode(string $email = 'applicant@example.test'): ?string
    {
        $this->post('/login', ['email' => $email]);

        $code = null;
        Mail::assertSent(LoginCodeMail::class, function (LoginCodeMail $mail) use (&$code) {
            $code = $mail->code;

            return true;
        });

        return $code;
    }

    public function test_login_page_renders(): void
    {
        $this->get('/login')->assertOk()->assertSee('الدخول إلى منصة مدارج');
    }

    public function test_requesting_a_code_mails_it_and_stores_only_a_hash(): void
    {
        $response = $this->post('/login', ['email' => 'Applicant@Example.test']);

        $response->assertRedirect('/login/verify');
        Mail::assertSent(LoginCodeMail::class, fn (LoginCodeMail $mail) => $mail->hasTo('applicant@example.test'));

        $record = LoginCode::query()->sole();
        $this->assertSame(64, strlen($record->code_hash));
        $this->assertDoesNotMatchRegularExpression('/^\d{6}$/', $record->code_hash);
    }

    public function test_correct_code_creates_the_applicant_and_signs_in(): void
    {
        $code = $this->requestCode();

        $this->post('/login/verify', ['code' => $code])->assertRedirect('/dashboard');

        $user = User::query()->where('email', 'applicant@example.test')->sole();
        $this->assertAuthenticatedAs($user);
        $this->assertSame(Role::Applicant, $user->role);
        $this->assertDatabaseHas('audit_logs', ['action' => 'auth.login', 'subject_id' => $user->id]);
    }

    public function test_code_works_only_once(): void
    {
        $code = $this->requestCode();

        $this->post('/login/verify', ['code' => $code]);
        $this->post('/logout');

        $this->withSession(['login.email' => 'applicant@example.test'])
            ->post('/login/verify', ['code' => $code])
            ->assertSessionHasErrors('code');
        $this->assertGuest();
    }

    public function test_five_wrong_guesses_burn_the_code(): void
    {
        $code = $this->requestCode();
        $wrong = $code === '000000' ? '111111' : '000000';

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login/verify', ['code' => $wrong])->assertSessionHasErrors('code');
        }

        $this->post('/login/verify', ['code' => $code])->assertSessionHasErrors('code');
        $this->assertGuest();
    }

    public function test_expired_code_is_rejected(): void
    {
        $code = $this->requestCode();

        $this->travel(11)->minutes();

        $this->post('/login/verify', ['code' => $code])->assertSessionHasErrors('code');
        $this->assertGuest();
    }

    public function test_throttled_resend_says_how_long_to_wait_and_a_lost_step_says_so(): void
    {
        $this->freezeTime();
        $this->requestCode();

        $this->post('/login', ['email' => 'applicant@example.test'])->assertSessionHasErrors(['email' => 'أرسلنا رمزاً قبل قليل. انتظري 60 ثانية ثم اطلبي رمزاً جديداً، أو استعملي الرمز الذي وصلكِ.']);

        $this->flushSession();
        $this->post('/login/verify', ['code' => '123456'])->assertRedirect('/login')->assertSessionHasErrors('email');
    }

    public function test_resend_is_throttled_and_a_new_code_retires_the_old_one(): void
    {
        $old = $this->requestCode();

        $this->post('/login', ['email' => 'applicant@example.test'])->assertSessionHasErrors('email');
        Mail::assertSentCount(1);

        $this->travel(61)->seconds();
        $this->post('/login', ['email' => 'applicant@example.test']);
        Mail::assertSentCount(2);

        $new = null;
        Mail::assertSent(LoginCodeMail::class, function (LoginCodeMail $mail) use (&$new) {
            $new = $mail->code;

            return true;
        });

        if ($old !== $new) {
            $this->post('/login/verify', ['code' => $old])->assertSessionHasErrors('code');
        }
        $this->post('/login/verify', ['code' => $new])->assertRedirect('/dashboard');
    }

    public function test_inactive_account_cannot_sign_in(): void
    {
        User::factory()->inactive()->create(['email' => 'applicant@example.test']);

        $code = $this->requestCode();

        $this->post('/login/verify', ['code' => $code])->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_dashboard_requires_sign_in_and_logout_ends_it(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');

        $user = User::factory()->create();
        $this->actingAs($user)->post('/logout')->assertRedirect('/');
        $this->assertGuest();
    }
}
