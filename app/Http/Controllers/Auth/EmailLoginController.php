<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Mail\TeamSignInAlertMail;
use App\Models\User;
use App\Support\Audit;
use App\Support\Auth\LoginCodes;
use App\Support\Auth\Turnstile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;

/**
 * Passwordless sign-in: a six-digit code sent by email (security plan 4.1).
 * Applicants create their account on first sign-in; team accounts continue
 * to the mandatory second factor.
 */
class EmailLoginController extends Controller
{
    private const GENERIC_ERROR = 'تعذّر إتمام الطلب الآن. حاولي بعد قليل.';

    public function show(): View
    {
        return view('auth.login');
    }

    public function send(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'string', 'email:rfc', 'max:190'],
        ], [], ['email' => 'البريد الإلكتروني']);

        $token = $request->input('cf-turnstile-response');
        if (! Turnstile::passes(is_string($token) ? $token : null, $request->ip())) {
            return back()->withInput()->withErrors(['email' => 'تعذّر التحقق من أنكِ لستِ برنامجاً آلياً. أعيدي المحاولة.']);
        }

        $email = strtolower(trim($data['email']));
        $network = self::network((string) $request->ip());
        $team = User::query()->where('email', $email)->where('role', '!=', 'applicant')->where('is_active', true)->exists();
        $ipKey = 'login-send-ip:'.$network;
        $emailKey = 'login-send:'.hash('sha256', $email);
        $resendKey = 'login-resend:'.hash('sha256', $email);
        $dayKey = 'login-send-day:'.hash('sha256', $email);
        $ipDayKey = 'login-send-ip-day:'.$network;
        $globalKey = 'login-send-global';

        // Team accounts are not held back by the site-wide or daily ceilings,
        // so a flood cannot lock the administration out.
        if (! $team && RateLimiter::tooManyAttempts($globalKey, (int) config('madarij.auth.global_sends_per_hour'))) {
            Audit::record('auth.global_send_cap_reached');

            return back()->withInput()->withErrors(['email' => self::GENERIC_ERROR]);
        }

        if (RateLimiter::tooManyAttempts($ipKey, (int) config('madarij.auth.ip_requests_per_hour'))
            || RateLimiter::tooManyAttempts($ipDayKey, (int) config('madarij.auth.ip_requests_per_day'))
            || RateLimiter::tooManyAttempts($emailKey, $team ? (int) config('madarij.auth.team_sends_per_hour') : (int) config('madarij.auth.sends_per_hour'))
            || (! $team && RateLimiter::tooManyAttempts($dayKey, (int) config('madarij.auth.sends_per_day')))
            || RateLimiter::tooManyAttempts($resendKey, 1)) {
            $wait = RateLimiter::tooManyAttempts($resendKey, 1) ? RateLimiter::availableIn($resendKey) : 0;
            $message = $wait > 0 && $wait <= 300 ? 'أرسلنا رمزاً قبل قليل. انتظري '.$wait.' ثانية ثم اطلبي رمزاً جديداً، أو استعملي الرمز الذي وصلكِ.' : self::GENERIC_ERROR;

            return back()->withInput()->withErrors(['email' => $message]);
        }

        RateLimiter::hit($ipKey, 3600);
        RateLimiter::hit($ipDayKey, 86400);
        RateLimiter::hit($emailKey, 3600);
        RateLimiter::hit($dayKey, 86400);
        if (! $team) {
            RateLimiter::hit($globalKey, 3600);
        }
        RateLimiter::hit($resendKey, (int) config('madarij.auth.resend_seconds'));

        LoginCodes::send($email);

        $request->session()->put('login.email', $email);

        return redirect()->route('login.verify')
            ->with('status', 'أرسلنا رمز الدخول إلى بريدكِ. تحققي من صندوق الوارد والرسائل غير المرغوبة.');
    }

    public function showVerify(Request $request): View|RedirectResponse
    {
        if (! $request->session()->has('login.email')) {
            return redirect()->route('login');
        }

        return view('auth.verify', ['email' => $request->session()->get('login.email')]);
    }

    public function verify(Request $request): RedirectResponse
    {
        $email = $request->session()->get('login.email');

        if ($email === null) {
            return redirect()->route('login')->withErrors(['email' => 'انتهت خطوة الدخول. اكتبي بريدكِ لنرسل رمزاً جديداً.']);
        }

        $data = $request->validate([
            'code' => ['required', 'string', 'max:10'],
        ], [], ['code' => 'رمز الدخول']);

        $ipKey = 'login-verify-ip:'.self::network((string) $request->ip());

        if (RateLimiter::tooManyAttempts($ipKey, 30)) {
            Audit::record('auth.verify_blocked');

            return back()->withErrors(['code' => self::GENERIC_ERROR]);
        }

        if (! LoginCodes::verify($email, trim($data['code']))) {
            RateLimiter::hit($ipKey, 3600);
            Audit::record('auth.code_failed');

            return back()->withErrors(['code' => 'الرمز غير صحيح أو انتهت صلاحيته. اطلبي رمزاً جديداً إن لزم.']);
        }

        $request->session()->forget('login.email');

        $user = User::query()->firstOrCreate(['email' => $email], ['name' => '']);

        if (! $user->is_active) {
            return redirect()->route('login')->withErrors(['email' => 'هذا الحساب معطّل. تواصلي مع إدارة البرنامج.']);
        }

        if ($user->role->isTeam() && config('madarij.auth.team_two_factor')) {
            $request->session()->put('two_factor.user_id', $user->id);

            return redirect()->route($user->hasTwoFactor() ? 'two-factor.challenge' : 'two-factor.setup');
        }

        return self::completeLogin($request, $user);
    }

    public function logout(Request $request): RedirectResponse
    {
        Audit::record('auth.logout', $request->user());

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }

    /**
     * IPv6 visitors are counted by their /64 network, which one household or
     * one attacker usually holds whole.
     */
    private static function network(string $ip): string
    {
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {
            $bytes = (string) inet_pton($ip);
            // IPv4-mapped addresses (::ffff:a.b.c.d in any spelling) count as IPv4.
            if (substr($bytes, 0, 12) === str_repeat("\0", 10)."\xff\xff") {
                return (string) inet_ntop(substr($bytes, 12));
            }

            return bin2hex(substr((string) inet_pton($ip), 0, 8)).'::/64';
        }

        return $ip;
    }

    public static function completeLogin(Request $request, User $user): RedirectResponse
    {
        Auth::login($user);
        $request->session()->regenerate();
        $request->session()->put('auth.started_at', now()->getTimestamp());

        Audit::record('auth.login', $user, ['role' => $user->role->value]);

        if ($user->role->isTeam()) {
            // The alert also goes to the other administrators, since the
            // exception assumes the signed-in mailbox itself may be compromised.
            $when = now()->timezone('Asia/Riyadh')->format('Y-m-d H:i');
            $others = User::query()->where('role', 'admin')->where('is_active', true)->whereKeyNot($user->id)->pluck('email')->all();
            Mail::to($user->email)->bcc($others)->queue(new TeamSignInAlertMail($when, $user->email));
        }

        return redirect()->intended(route('dashboard'));
    }
}
