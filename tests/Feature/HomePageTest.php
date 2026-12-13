<?php

namespace Tests\Feature;

use App\Models\Cohort;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomePageTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_page_renders_in_arabic_right_to_left(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('<html lang="ar" dir="rtl">', false);
        $response->assertSee('برنامج «مدارج» لإعداد الباحثات');
        $response->assertSee('رئاسة الشؤون الدينية بالمسجد الحرام والمسجد النبوي');
    }

    public function test_home_page_shows_program_content_from_config(): void
    {
        $response = $this->get('/');

        $response->assertSee('مهارات كتابة المقدمة والخاتمة والملاحق');
        $response->assertSee('10,000');
        $response->assertSee('مقعداً لموظفات الرئاسة');
        $response->assertSee('mailto:wdlr@prh.gov.sa', false);
    }

    public function test_seat_distribution_adds_up_to_two_hundred(): void
    {
        $total = collect(config('madarij.seats'))->sum('count');

        $this->assertSame(200, $total);
    }

    public function test_home_page_loads_nothing_from_third_party_origins(): void
    {
        $html = $this->get('/')->getContent();

        $this->assertDoesNotMatchRegularExpression('/<(script|link|img|iframe)[^>]+(src|href)="https?:\/\/(?!localhost)/i', $html);
        $this->assertStringNotContainsString('fonts.bunny.net', $html);
        $this->assertStringNotContainsString('fonts.googleapis.com', $html);
    }

    public function test_home_page_has_no_inline_style_attributes(): void
    {
        $html = $this->get('/')->getContent();

        $this->assertDoesNotMatchRegularExpression('/\sstyle="/i', $html);
    }

    public function test_security_headers_are_set(): void
    {
        $response = $this->get('/');

        $csp = $response->headers->get('Content-Security-Policy');

        $this->assertNotNull($csp);
        $this->assertStringContainsString("default-src 'self'", $csp);
        $this->assertStringContainsString("frame-ancestors 'none'", $csp);
        $this->assertStringContainsString("object-src 'none'", $csp);
        $this->assertMatchesRegularExpression("/script-src 'self' 'nonce-[A-Za-z0-9+\/=_-]+'/", $csp);
        $this->assertStringNotContainsString('unsafe-inline', $csp);
        $this->assertStringNotContainsString('unsafe-eval', $csp);

        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('X-Frame-Options', 'DENY');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->assertHeaderMissing('Strict-Transport-Security');
    }

    public function test_hsts_is_sent_over_https(): void
    {
        $response = $this->get('https://localhost/');

        $response->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
    }

    public function test_call_to_action_follows_the_cohort_dates(): void
    {
        $this->get('/')->assertSee('يُعلن موعد فتحه هنا قريباً')->assertDontSee('انتهى التقديم');

        $cohort = Cohort::factory()->create([
            'application_opens_at' => now()->addDay(),
            'application_closes_at' => now()->addDays(8),
        ]);
        $cohort->makeCurrent();
        $this->get('/')->assertSee('يُفتح التسجيل في');

        $cohort->forceFill(['application_opens_at' => now()->subDay()])->save();
        $this->get('/')->assertSee('التقديم مفتوح حتى')->assertSee('href="'.route('apply').'"', false);

        $cohort->forceFill(['application_closes_at' => now()->subMinute()])->save();
        $this->get('/')->assertSee('انتهى التقديم');
    }

    public function test_privacy_page_is_public_and_linked(): void
    {
        $this->get('/privacy')->assertOk()->assertSee('الخصوصية وشروط الاستخدام')->assertSee('مسودة بانتظار اعتماد');
        $this->get('/')->assertSee(route('privacy'), false);

        config(['madarij.privacy_approved' => true]);
        $this->get('/privacy')->assertDontSee('مسودة بانتظار اعتماد');
    }

    public function test_security_headers_reach_error_pages_and_health(): void
    {
        foreach (['/no-such-page', '/up'] as $path) {
            $response = $this->get($path);
            $response->assertHeader('Content-Security-Policy');
            $response->assertHeader('X-Frame-Options', 'DENY');
            $response->assertHeader('Cross-Origin-Resource-Policy', 'same-origin');
            $response->assertHeader('X-XSS-Protection', '0');
        }
    }

    public function test_header_offers_sign_out_only_when_signed_in(): void
    {
        $this->get('/login')->assertSee(route('home').'#about')->assertSee('سجّلي الآن')->assertDontSee('خروج');
        $this->actingAs(User::factory()->create())->get('/')->assertSee('خروج')->assertDontSee('سجّلي الآن');
    }
}
