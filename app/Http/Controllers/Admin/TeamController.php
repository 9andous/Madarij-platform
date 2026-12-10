<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Team accounts (المستخدمون والأدوار): the administration adds committee
 * members, supervisors, reviewers and administrators, changes their roles
 * and disables them. Applicants create their own accounts by signing in.
 */
class TeamController extends Controller
{
    public function index(): View
    {
        return view('admin.team', [
            'team' => User::query()->where('role', '!=', Role::Applicant->value)->orderBy('role')->orderBy('name')->get(),
            'roles' => array_filter(Role::cases(), fn (Role $r) => $r->isTeam()),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email:rfc', 'max:190'],
            'role' => ['required', Rule::in($this->teamRoleValues())],
        ]);

        $email = strtolower(trim($data['email']));
        if (User::query()->where('email', $email)->exists()) {
            throw ValidationException::withMessages(['email' => 'هذا البريد مستعمل في حساب قائم.']);
        }

        $user = new User(['name' => $data['name'], 'email' => $email]);
        $user->forceFill(['role' => Role::from($data['role']), 'is_active' => true])->save();

        Audit::record('user.team_created', $user, ['role' => $data['role']]);

        return back()->with('status', 'أُضيف الحساب. يدخل صاحبه ببريده، ويربط تطبيق المصادقة عند أول دخول.');
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        abort_unless($user->role->isTeam(), 404);

        $data = $request->validate([
            'role' => ['required', Rule::in($this->teamRoleValues())],
            'active' => ['required', 'boolean'],
        ]);

        try {
            if ($user->role->value !== $data['role']) {
                $user->assignRole(Role::from($data['role']), $request->user());
            }
            if ($user->is_active && ! $request->boolean('active')) {
                $user->deactivate($request->user());
            } elseif (! $user->is_active && $request->boolean('active')) {
                $user->activate($request->user());
            }
        } catch (AuthorizationException $e) {
            throw ValidationException::withMessages(['team' => $e->getMessage()]);
        }

        return back()->with('status', 'حُفظ التعديل.');
    }

    /**
     * @return list<string>
     */
    private function teamRoleValues(): array
    {
        return array_values(array_map(fn (Role $r) => $r->value, array_filter(Role::cases(), fn (Role $r) => $r->isTeam())));
    }
}
