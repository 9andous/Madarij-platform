<?php

namespace App\Models;

use App\Enums\Role;
use Database\Factories\CohortFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Carbon;

#[Fillable(['name', 'hijri_year', 'application_opens_at', 'application_closes_at', 'application_cap', 'test_closes_at'])]
class Cohort extends Model
{
    /** @use HasFactory<CohortFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'application_opens_at' => 'datetime',
            'application_closes_at' => 'datetime',
            'application_cap' => 'integer',
            'test_closes_at' => 'datetime',
            'is_current' => 'boolean',
            'screening' => 'array',
            'screening_approved_at' => 'datetime',
            'post_measure_opened_at' => 'datetime',
            'ceremony_at' => 'datetime',
            'research_due_at' => 'datetime',
        ];
    }

    public static function current(): ?self
    {
        return static::query()->where('is_current', true)->latest('id')->first();
    }

    /**
     * The current cohort for a team page. Without one, the page cannot work:
     * admins go to the cohort settings to create it, others to their home,
     * each with a message, instead of a bare "not found".
     */
    public static function currentOrRedirect(): self
    {
        $admin = auth()->user()?->role === Role::Admin;

        return static::current() ?? throw new HttpResponseException(
            redirect()->route($admin ? 'admin.cohort' : 'dashboard')->with('status', $admin
                ? 'لا توجد دفعة حالية بعد. أنشئي الدفعة هنا أولاً، ثم تعمل بقية الأقسام.'
                : 'لا توجد دفعة حالية بعد. يُتاح هذا القسم بعد أن تنشئ الإدارة الدفعة.')
        );
    }

    /**
     * Mark this cohort as the only current one.
     */
    public function makeCurrent(): void
    {
        static::query()->whereKeyNot($this->getKey())->update(['is_current' => false]);

        $this->forceFill(['is_current' => true])->save();
    }

    /**
     * Whether the application window is open at the given moment. The cap is
     * checked separately against submitted applications (rule ق-05).
     */
    public function isApplicationWindowOpen(?Carbon $at = null): bool
    {
        $at ??= now();

        return $this->application_opens_at !== null
            && $this->application_closes_at !== null
            && $at->greaterThanOrEqualTo($this->application_opens_at)
            && $at->lessThan($this->application_closes_at);
    }

    /**
     * Excluded applications free their place, so fake ones cannot hold the cap.
     */
    public function isApplicationCapReached(): bool
    {
        return Application::query()
            ->where('cohort_id', $this->id)
            ->where('status', Application::STATUS_SUBMITTED)
            ->whereNull('excluded_at')
            ->count() >= $this->application_cap;
    }

    public function isScreeningApproved(): bool
    {
        return $this->screening_approved_at !== null;
    }

    public function isResearchClosed(): bool
    {
        return $this->research_due_at !== null && $this->research_due_at->isPast();
    }

    /**
     * The pass test is open after submission until test_closes_at, when set.
     */
    public function isTestOpen(): bool
    {
        // No new attempts once the results are approved (review of 7 Dec 2026).
        return ! $this->isScreeningApproved() && ($this->test_closes_at === null || now()->lessThan($this->test_closes_at));
    }
}
