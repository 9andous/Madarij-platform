<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A trainee's pre or post self-assessment: twelve skills rated 1 to 5
 * (requirements «القياس القبلي والبعدي»). Saved as she goes, sent once.
 */
class Measurement extends Model
{
    public const KINDS = ['pre' => 'القياس القبلي', 'post' => 'القياس البعدي'];

    protected $guarded = ['*'];

    protected function casts(): array
    {
        return ['ratings' => 'array', 'submitted_at' => 'datetime'];
    }

    public function isSubmitted(): bool
    {
        return $this->submitted_at !== null;
    }

    /**
     * Index (1-based) of the first skill without a rating, or null.
     */
    public function firstMissing(): ?int
    {
        foreach (array_keys((array) config('madarij.measure.skills')) as $i) {
            $n = $i + 1;
            $value = $this->ratings[(string) $n] ?? null;
            if (! is_int($value) || $value < 1 || $value > 5) {
                return $n;
            }
        }

        return null;
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
