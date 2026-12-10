<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * An applicant's form for one cohort. Editable only while a draft
 * (no change after submission).
 */
class Application extends Model
{
    public const STATUS_DRAFT = 'draft';

    public const STATUS_SUBMITTED = 'submitted';

    public const SELECTION_TRAINEE = 'trainee';

    public const SELECTION_REGRETTED = 'regretted';

    public const SELECTION_WITHDRAWN = 'withdrawn';

    public const QUALIFICATIONS = ['phd' => 'دكتوراه', 'masters' => 'ماجستير', 'bachelor' => 'بكالوريوس'];

    public const GRADES = ['excellent' => 'ممتاز', 'very_good_high' => 'جيد جداً مرتفع'];

    public const SPECIALIZATIONS = ['sharia' => 'تخصص شرعي', 'other' => 'تخصص آخر'];

    public const EMPLOYMENT = ['employed' => 'موظفة', 'unemployed' => 'غير موظفة'];

    public const FIELDS = [
        'creed' => 'موضوعات عقدية',
        'fiqh' => 'موضوعات فقهية وأصولية',
        'quran_hadith' => 'موضوعات قرآنية وحديثية',
        'dawah' => 'موضوعات دعوية وتربوية',
        'contemporary' => 'قضايا فكرية ومعاصرة',
    ];

    /** Fields the applicant may fill; everything else is set by the server. */
    public const FILLABLE_BY_APPLICANT = [
        'full_name', 'age', 'mobile', 'mobile_alt', 'qualification', 'wrote_research', 'grade',
        'specialization', 'prior_courses', 'employment', 'presidency_employee', 'field', 'topic_idea',
        'presidency_need', 'pledge_attendance', 'pledge_commitment', 'pledge_conduct', 'pledge_data',
    ];

    protected $guarded = ['*'];

    protected $hidden = ['national_id', 'national_id_hash'];

    protected function casts(): array
    {
        return [
            'national_id' => 'encrypted',
            'mobile' => 'encrypted',
            'mobile_alt' => 'encrypted',
            'age' => 'integer',
            'wrote_research' => 'boolean',
            'prior_courses' => 'boolean',
            'presidency_employee' => 'boolean',
            'pledge_attendance' => 'boolean',
            'pledge_commitment' => 'boolean',
            'pledge_conduct' => 'boolean',
            'pledge_data' => 'boolean',
            'meets_requirements' => 'boolean',
            'submitted_at' => 'datetime',
            'screening_score' => 'decimal:2',
            'score_breakdown' => 'array',
            'excluded_at' => 'datetime',
            'withdrawn_at' => 'datetime',
            'attendance_warned_at' => 'datetime',
            'pre_measure_reminded_at' => 'datetime',
            'post_measure_reminded_at' => 'datetime',
        ];
    }

    public static function hashNationalId(string $id): string
    {
        return hash_hmac('sha256', 'national-id|'.$id, (string) config('app.key'));
    }

    public function setNationalId(string $id): void
    {
        $this->forceFill(['national_id' => $id, 'national_id_hash' => self::hashNationalId($id)]);
    }

    public function maskedNationalId(): ?string
    {
        return $this->national_id ? '••••••'.substr($this->national_id, -4) : null;
    }

    public function isDraft(): bool
    {
        return $this->status === self::STATUS_DRAFT;
    }

    /**
     * Rules ق-03 and ق-05 (ق-02 and ق-04 are enforced by the form itself).
     */
    public function computeMeetsRequirements(): bool
    {
        $qualified = in_array($this->qualification, ['phd', 'masters'], true)
            || ($this->qualification === 'bachelor' && $this->wrote_research === true);

        $specialized = $this->specialization === 'sharia' || $this->presidency_employee === true;

        return $qualified && $specialized;
    }

    public function isExcluded(): bool
    {
        return $this->excluded_at !== null;
    }

    /**
     * @return HasOne<TestAttempt, $this>
     */
    public function attempt(): HasOne
    {
        return $this->hasOne(TestAttempt::class);
    }

    /**
     * @return BelongsTo<Cohort, $this>
     */
    public function cohort(): BelongsTo
    {
        return $this->belongsTo(Cohort::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
