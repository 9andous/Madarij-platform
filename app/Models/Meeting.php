<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A Zoom meeting of a course. Attendance is recorded on the platform with a
 * four-digit code from the start of the meeting until a grace period after
 * its end (rules ق-25 and ق-27), unless the administration closes it.
 */
class Meeting extends Model
{
    protected $guarded = ['*'];

    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'ends_at' => 'datetime', 'closed_at' => 'datetime'];
    }

    public static function newCode(): string
    {
        return str_pad((string) random_int(0, 9999), 4, '0', STR_PAD_LEFT);
    }

    public function attendanceOpen(): bool
    {
        $grace = (int) config('madarij.attendance.grace_minutes');

        return $this->closed_at === null
            && now()->greaterThanOrEqualTo($this->starts_at)
            && now()->lessThanOrEqualTo($this->ends_at->copy()->addMinutes($grace));
    }

    /**
     * The Zoom link shows a quarter of an hour before the start until the end.
     */
    public function zoomVisible(): bool
    {
        return $this->zoom_url !== null
            && now()->greaterThanOrEqualTo($this->starts_at->copy()->subMinutes((int) config('madarij.attendance.zoom_lead_minutes')))
            && now()->lessThanOrEqualTo($this->ends_at);
    }

    public function isHeld(): bool
    {
        return $this->ends_at->isPast();
    }

    /**
     * @return BelongsTo<Course, $this>
     */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    /**
     * @return HasMany<Attendance, $this>
     */
    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }
}
