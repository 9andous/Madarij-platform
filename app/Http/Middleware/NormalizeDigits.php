<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Phones with an Arabic keyboard type ٠١٢٣ (or ۰۱۲۳). For fields that must
 * be digits, turn them into 0123 and drop spaces before validation, so a
 * correct login code or ID number is never refused for its script.
 */
class NormalizeDigits
{
    private const FIELDS = ['code', 'national_id', 'mobile', 'mobile_alt', 'age'];

    public function handle(Request $request, Closure $next): Response
    {
        $changes = [];
        foreach (self::FIELDS as $field) {
            $value = $request->input($field);
            if (is_string($value)) {
                $changes[$field] = self::latin($value);
            }
        }

        if ($changes !== []) {
            $request->merge($changes);
        }

        return $next($request);
    }

    public static function latin(string $value): string
    {
        $value = strtr($value, [
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
        ]);

        return (string) preg_replace('/\s+/u', '', $value);
    }
}
