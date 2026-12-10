<?php

namespace App\Support;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;

class Audit
{
    /**
     * Metadata keys that must never reach the audit log.
     */
    private const FORBIDDEN_KEYS = [
        'national_id', 'id_number', 'password', 'code', 'otp', 'token', 'secret', 'email', 'phone', 'mobile',
    ];

    /**
     * @param  array<string, mixed>  $metadata
     */
    public static function record(string $action, ?Model $subject = null, array $metadata = []): AuditLog
    {
        $request = request();
        $ip = $request?->ip();

        return AuditLog::query()->create([
            'actor_id' => auth()->id(),
            'action' => $action,
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'metadata' => self::clean($metadata) ?: null,
            'ip_hash' => $ip ? hash_hmac('sha256', $ip, (string) config('app.key')) : null,
        ]);
    }

    /**
     * @param  array<string, mixed>  $metadata
     * @return array<string, mixed>
     */
    private static function clean(array $metadata): array
    {
        return Arr::where(
            $metadata,
            fn ($value, $key) => ! in_array(strtolower((string) $key), self::FORBIDDEN_KEYS, true),
        );
    }
}
