<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A blind review: five criteria scored 1 to 5, a recommendation and notes.
 */
class Review extends Model
{
    public const RECOMMENDATIONS = ['nominate' => 'يُرشَّح للنشر', 'revise' => 'صالح بعد تعديلات', 'return' => 'يُعاد للباحثة'];

    protected $guarded = ['*'];

    protected function casts(): array
    {
        return ['scores' => 'array', 'submitted_at' => 'datetime'];
    }

    /**
     * @return BelongsTo<Research, $this>
     */
    public function research(): BelongsTo
    {
        return $this->belongsTo(Research::class);
    }
}
