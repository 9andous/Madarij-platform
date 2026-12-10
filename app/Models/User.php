<?php

namespace App\Models;

use App\Enums\Role;
use App\Support\Audit;
use Database\Factories\UserFactory;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

// role and is_active are deliberately not fillable: they change only through
// assignRole() and deactivate(), which check authority and write the audit log.
#[Fillable(['name', 'email'])]
#[Hidden(['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Mirrors the column defaults so a freshly created model is complete.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'role' => 'applicant',
        'is_active' => true,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => Role::class,
            'is_active' => 'boolean',
            'two_factor_secret' => 'encrypted',
            'two_factor_recovery_codes' => 'encrypted:array',
            'two_factor_confirmed_at' => 'datetime',
            'two_factor_last_step' => 'integer',
        ];
    }

    public function hasRole(Role ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    /**
     * This user's accepted application in the current cohort, if any.
     */
    public function traineeApplication(): ?Application
    {
        $cohort = Cohort::current();

        return $cohort === null ? null : Application::query()
            ->where('cohort_id', $cohort->id)
            ->where('user_id', $this->id)
            ->where('selection', Application::SELECTION_TRAINEE)
            ->first();
    }

    public function isAdmin(): bool
    {
        return $this->is_active && $this->role === Role::Admin;
    }

    /**
     * Change this user's role. Only an active administrator may do it, and
     * nobody may change their own role. Ends the user's sessions.
     *
     * @throws AuthorizationException
     */
    public function assignRole(Role $role, User $by): void
    {
        if (! $by->isAdmin() || $by->is($this)) {
            throw new AuthorizationException('لا يملك هذا الحساب تغيير هذا الدور.');
        }

        $from = $this->role;

        $this->forceFill(['role' => $role])->save();
        $this->endAllSessions();

        Audit::record('user.role_changed', $this, ['from' => $from->value, 'to' => $role->value]);
    }

    /**
     * Disable the account and end all of its sessions at once.
     *
     * @throws AuthorizationException
     */
    public function deactivate(User $by): void
    {
        if (! $by->isAdmin() || $by->is($this)) {
            throw new AuthorizationException('لا يملك هذا الحساب تعطيل هذا الحساب.');
        }

        $this->forceFill(['is_active' => false])->save();
        $this->endAllSessions();

        Audit::record('user.deactivated', $this);
    }

    /**
     * Re-enable a disabled account. Same authority rules as deactivate().
     *
     * @throws AuthorizationException
     */
    public function activate(User $by): void
    {
        if (! $by->isAdmin() || $by->is($this)) {
            throw new AuthorizationException('لا يملك هذا الحساب تفعيل هذا الحساب.');
        }

        $this->forceFill(['is_active' => true])->save();

        Audit::record('user.activated', $this);
    }

    public function hasTwoFactor(): bool
    {
        return $this->two_factor_confirmed_at !== null && $this->two_factor_secret !== null;
    }

    /**
     * Confirm a new authenticator secret and return fresh recovery codes,
     * shown once; only their hashes are kept.
     *
     * @return list<string>
     */
    public function confirmTwoFactor(string $secret, int $step): array
    {
        $codes = [];
        for ($i = 0; $i < (int) config('madarij.auth.recovery_codes'); $i++) {
            $codes[] = strtolower(Str::random(5).'-'.Str::random(5));
        }

        $this->forceFill([
            'two_factor_secret' => $secret,
            'two_factor_confirmed_at' => now(),
            'two_factor_last_step' => $step,
            'two_factor_recovery_codes' => array_map(fn (string $code) => hash('sha256', $code), $codes),
        ])->save();

        return $codes;
    }

    /**
     * Spend one recovery code. Each code works once.
     */
    public function useRecoveryCode(string $code): bool
    {
        $hash = hash('sha256', strtolower(trim($code)));
        $remaining = $this->two_factor_recovery_codes ?? [];

        foreach ($remaining as $index => $stored) {
            if (hash_equals($stored, $hash)) {
                unset($remaining[$index]);
                $this->forceFill(['two_factor_recovery_codes' => array_values($remaining)])->save();

                return true;
            }
        }

        return false;
    }

    public function endAllSessions(): void
    {
        DB::table(config('session.table', 'sessions'))->where('user_id', $this->getKey())->delete();

        $this->forceFill(['remember_token' => Str::random(60)])->saveQuietly();
    }
}
