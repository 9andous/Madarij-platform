<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Attendance exists only together with the course and trainer evaluation
 * (rule ق-26): one row per trainee per meeting, written in one step.
 */
class Attendance extends Model
{
    protected $guarded = ['*'];

    protected function casts(): array
    {
        return ['ratings' => 'array'];
    }

    /**
     * @return BelongsTo<Meeting, $this>
     */
    public function meeting(): BelongsTo
    {
        return $this->belongsTo(Meeting::class);
    }
}
