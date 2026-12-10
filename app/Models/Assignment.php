<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * An assignment or the research plan (rule ق-15): uploaded by a due date,
 * not graded; a late upload is accepted and marked late.
 */
class Assignment extends Model
{
    public const KINDS = ['assignment' => 'تكليف', 'plan' => 'الخطة البحثية'];

    protected $guarded = ['*'];

    protected function casts(): array
    {
        return ['due_at' => 'datetime', 'reminded_at' => 'datetime'];
    }

    /**
     * @return HasMany<Submission, $this>
     */
    public function submissions(): HasMany
    {
        return $this->hasMany(Submission::class);
    }
}
