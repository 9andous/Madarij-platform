<?php

namespace App\Support\Auth;

use App\Mail\LoginCodeMail;
use App\Models\LoginCode;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

final class LoginCodes
{
    /**
     * Issue a fresh code for the address and mail it. Earlier unused codes
     * for the address stop working.
     */
    public static function send(string $email): void
    {
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        DB::transaction(function () use ($email, $code) {
            LoginCode::query()->where('email', $email)->whereNull('consumed_at')->update(['consumed_at' => now()]);

            LoginCode::query()->create([
                'email' => $email,
                'code_hash' => LoginCode::hash($code),
                'expires_at' => now()->addMinutes((int) config('madarij.auth.code_ttl_minutes')),
            ]);
        });

        Mail::to($email)->send(new LoginCodeMail($code));
    }

    /**
     * Check a submitted code against the latest usable code for the address.
     * Every wrong guess counts against that code.
     */
    public static function verify(string $email, string $code): bool
    {
        return DB::transaction(function () use ($email, $code) {
            $record = LoginCode::query()
                ->where('email', $email)
                ->whereNull('consumed_at')
                ->latest('id')
                ->lockForUpdate()
                ->first();

            if ($record === null || ! $record->isUsable()) {
                return false;
            }

            if (! preg_match('/^\d{6}$/', $code) || ! hash_equals($record->code_hash, LoginCode::hash($code))) {
                $record->increment('attempts');

                return false;
            }

            $record->forceFill(['consumed_at' => now()])->save();

            return true;
        });
    }
}
