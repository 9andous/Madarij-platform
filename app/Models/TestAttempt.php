<?php

namespace App\Models;

use App\Support\Audit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

/**
 * One pass-test attempt per application (rule ق-06): a fixed random order,
 * a hard deadline kept by the server, and scoring on the server only.
 */
class TestAttempt extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'question_ids' => 'array',
            'started_at' => 'datetime',
            'deadline_at' => 'datetime',
            'finished_at' => 'datetime',
            'score' => 'integer',
        ];
    }

    public function isFinished(): bool
    {
        return $this->finished_at !== null;
    }

    public function isExpired(): bool
    {
        return now()->greaterThanOrEqualTo($this->deadline_at);
    }

    public function secondsLeft(): int
    {
        return max(0, (int) now()->diffInSeconds($this->deadline_at, false));
    }

    /**
     * Close the attempt and score it. Safe to call more than once.
     */
    public function finish(): void
    {
        $closed = DB::transaction(function () {
            $attempt = static::query()->whereKey($this->id)->lockForUpdate()->firstOrFail();

            if ($attempt->isFinished()) {
                $this->setRawAttributes($attempt->getAttributes(), true);

                return false;
            }

            $score = $attempt->answers()
                ->join('test_questions', 'test_questions.id', '=', 'test_answers.test_question_id')
                ->whereColumn('test_answers.answer', 'test_questions.answer')
                ->count();

            $attempt->forceFill([
                'finished_at' => min(now(), $attempt->deadline_at),
                'score' => $score,
            ])->save();

            $this->setRawAttributes($attempt->getAttributes(), true);

            return true;
        });

        if ($closed) {
            Audit::record('test.finished', $this);
        }
    }

    /**
     * @return BelongsTo<Application, $this>
     */
    public function application(): BelongsTo
    {
        return $this->belongsTo(Application::class);
    }

    /**
     * @return HasMany<TestAnswer, $this>
     */
    public function answers(): HasMany
    {
        return $this->hasMany(TestAnswer::class);
    }
}
