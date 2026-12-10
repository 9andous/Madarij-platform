<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Audit;
use App\Support\Auth\Totp;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;

/**
 * Mandatory second factor for team accounts (access matrix). Reached only
 * after a valid email code, which stores the pending user id in the session.
 */
class TwoFactorController extends Controller
{
    public function showChallenge(Request $request): View|RedirectResponse
    {
        $user = $this->pendingUser($request);

        if ($user === null || ! $user->hasTwoFactor()) {
            return redirect()->route('login');
        }

        return view('auth.two-factor-challenge');
    }

    public function challenge(Request $request): RedirectResponse
    {
        $user = $this->pendingUser($request);

        if ($user === null || ! $user->hasTwoFactor()) {
            return redirect()->route('login');
        }

        $data = $request->validate([
            'code' => ['nullable', 'string', 'max:10'],
            'recovery_code' => ['nullable', 'string', 'max:20'],
        ]);

        $key = 'two-factor:'.$user->id;

        if (RateLimiter::tooManyAttempts($key, 5)) {
            return back()->withErrors(['code' => 'محاولات كثيرة. انتظري ربع ساعة ثم حاولي.']);
        }

        if (! empty($data['recovery_code'])) {
            if ($user->useRecoveryCode($data['recovery_code'])) {
                Audit::record('auth.recovery_code_used', $user);

                return $this->finish($request, $user, $key);
            }
        } elseif (! empty($data['code'])) {
            $step = Totp::verify($user->two_factor_secret, trim($data['code']), null, $user->two_factor_last_step);

            if ($step !== null) {
                $user->forceFill(['two_factor_last_step' => $step])->save();

                return $this->finish($request, $user, $key);
            }
        }

        RateLimiter::hit($key, 900);

        return back()->withErrors(['code' => 'الرمز غير صحيح.']);
    }

    public function showSetup(Request $request): View|RedirectResponse
    {
        $user = $this->pendingUser($request);

        if ($user === null || $user->hasTwoFactor()) {
            return redirect()->route('login');
        }

        $secret = $request->session()->get('two_factor.setup_secret');

        if ($secret === null) {
            $secret = Totp::generateSecret();
            $request->session()->put('two_factor.setup_secret', $secret);
        }

        return view('auth.two-factor-setup', [
            'secret' => trim(chunk_split($secret, 4, ' ')),
            'uri' => Totp::uri($secret, $user->email),
        ]);
    }

    public function setup(Request $request): View|RedirectResponse
    {
        $user = $this->pendingUser($request);
        $secret = $request->session()->get('two_factor.setup_secret');

        if ($user === null || $user->hasTwoFactor() || $secret === null) {
            return redirect()->route('login');
        }

        $data = $request->validate(['code' => ['required', 'string', 'max:10']]);

        $key = 'two-factor:'.$user->id;

        if (RateLimiter::tooManyAttempts($key, 5)) {
            return back()->withErrors(['code' => 'محاولات كثيرة. انتظري ربع ساعة ثم حاولي.']);
        }

        $step = Totp::verify($secret, trim($data['code']));

        if ($step === null) {
            RateLimiter::hit($key, 900);

            return back()->withErrors(['code' => 'الرمز غير صحيح. تأكدي من ضبط وقت الجهاز.']);
        }

        $codes = $user->confirmTwoFactor($secret, $step);
        $request->session()->forget('two_factor.setup_secret');

        Audit::record('auth.two_factor_enabled', $user);

        $this->finish($request, $user, $key);

        return view('auth.recovery-codes', ['codes' => $codes]);
    }

    private function finish(Request $request, User $user, string $key): RedirectResponse
    {
        RateLimiter::clear($key);
        $request->session()->forget('two_factor.user_id');

        return EmailLoginController::completeLogin($request, $user);
    }

    private function pendingUser(Request $request): ?User
    {
        $id = $request->session()->get('two_factor.user_id');

        $user = $id ? User::query()->find($id) : null;

        return $user !== null && $user->is_active && $user->role->isTeam() ? $user : null;
    }
}
