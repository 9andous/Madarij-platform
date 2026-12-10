<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A trainee's research. Stage three: one final upload, no supervision
 * (ق-16). The committee picks ten (ق-17); only those get supervision and
 * blind review (ق-18); the committee nominates and picks three winners (ق-19).
 * The code identifies it to reviewers without the researcher's name.
 */
class Research extends Model
{
    public const STATUSES = [
        'submitted' => 'رفعت البحث',
        'top10' => 'ضمن العشرة',
        'under_review' => 'قيد التحكيم',
        'nominated' => 'مرشحة للنشر',
        'winner' => 'فائزة',
    ];

    protected $table = 'researches';

    protected $guarded = ['*'];

    protected function casts(): array
    {
        return ['selected_at' => 'datetime'];
    }

    public function inTopTen(): bool
    {
        return $this->status !== 'submitted';
    }

    /**
     * @return HasMany<ResearchVersion, $this>
     */
    public function versions(): HasMany
    {
        return $this->hasMany(ResearchVersion::class)->orderBy('number');
    }

    /**
     * @return HasMany<SupervisionNote, $this>
     */
    public function notes(): HasMany
    {
        return $this->hasMany(SupervisionNote::class)->latest();
    }

    /**
     * @return HasMany<SupervisionSession, $this>
     */
    public function sessions(): HasMany
    {
        return $this->hasMany(SupervisionSession::class)->orderBy('starts_at');
    }

    /**
     * @return HasMany<Review, $this>
     */
    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function latestVersion(): ?ResearchVersion
    {
        return $this->versions()->reorder('number', 'desc')->first();
    }
}
