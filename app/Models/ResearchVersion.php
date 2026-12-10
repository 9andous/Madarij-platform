<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ResearchVersion extends Model
{
    protected $guarded = ['*'];

    protected function casts(): array
    {
        return ['decided_at' => 'datetime', 'number' => 'integer'];
    }

    /**
     * @return BelongsTo<Research, $this>
     */
    public function research(): BelongsTo
    {
        return $this->belongsTo(Research::class);
    }
}
