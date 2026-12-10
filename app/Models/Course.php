<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Course extends Model
{
    protected $guarded = ['*'];

    protected function casts(): array
    {
        return ['kit_visible' => 'boolean', 'position' => 'integer', 'report_sent_at' => 'datetime'];
    }

    /**
     * @return HasMany<Meeting, $this>
     */
    public function meetings(): HasMany
    {
        return $this->hasMany(Meeting::class)->orderBy('starts_at');
    }
}
