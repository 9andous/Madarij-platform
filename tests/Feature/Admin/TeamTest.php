<?php

namespace Tests\Feature\Admin;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TeamTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_the_administration_manages_the_team(): void
    {
        $this->actingAs(User::factory()->committee()->create())->get('/admin/team')->assertForbidden();
        $this->actingAs(User::factory()->create())->get('/admin/team')->assertForbidden();
        $this->actingAs(User::factory()->admin()->create())->get('/admin/team')->assertOk();
    }

    public function test_adding_a_committee_member(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post('/admin/team', ['name' => 'عضوة اللجنة', 'email' => 'Member@Example.test', 'role' => 'committee'])->assertSessionHasNoErrors();

        $member = User::query()->where('email', 'member@example.test')->sole();
        $this->assertSame(Role::Committee, $member->role);
        $this->assertDatabaseHas('audit_logs', ['action' => 'user.team_created', 'subject_id' => $member->id]);
    }

    public function test_cannot_add_an_applicant_role_or_reuse_an_email(): void
    {
        $admin = User::factory()->admin()->create();
        User::factory()->create(['email' => 'taken@example.test']);

        $this->actingAs($admin)->post('/admin/team', ['name' => 'س', 'email' => 'new@example.test', 'role' => 'applicant'])->assertSessionHasErrors('role');
        $this->actingAs($admin)->post('/admin/team', ['name' => 'س', 'email' => 'taken@example.test', 'role' => 'committee'])->assertSessionHasErrors('email');
    }

    public function test_changing_role_and_disabling_then_enabling(): void
    {
        $admin = User::factory()->admin()->create();
        $member = User::factory()->committee()->create();

        $this->actingAs($admin)->post("/admin/team/{$member->id}", ['role' => 'reviewer', 'active' => '0'])->assertSessionHasNoErrors();
        $member->refresh();
        $this->assertSame(Role::Reviewer, $member->role);
        $this->assertFalse($member->is_active);

        $this->actingAs($admin)->post("/admin/team/{$member->id}", ['role' => 'reviewer', 'active' => '1'])->assertSessionHasNoErrors();
        $this->assertTrue($member->fresh()->is_active);
    }

    public function test_an_admin_cannot_change_their_own_account(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post("/admin/team/{$admin->id}", ['role' => 'committee', 'active' => '1'])->assertSessionHasErrors('team');
        $this->assertSame(Role::Admin, $admin->fresh()->role);
    }

    public function test_applicant_accounts_are_not_managed_here(): void
    {
        $admin = User::factory()->admin()->create();
        $applicant = User::factory()->create();

        $this->actingAs($admin)->post("/admin/team/{$applicant->id}", ['role' => 'committee', 'active' => '1'])->assertNotFound();
    }
}
