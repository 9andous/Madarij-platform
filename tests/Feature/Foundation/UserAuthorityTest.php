<?php

namespace Tests\Feature\Foundation;

use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class UserAuthorityTest extends TestCase
{
    use RefreshDatabase;

    public function test_role_and_status_are_not_mass_assignable(): void
    {
        $user = User::create([
            'name' => 'متقدمة تجريبية',
            'email' => 'applicant@example.test',
            'role' => Role::Admin->value,
            'is_active' => false,
        ]);

        $user->refresh();

        $this->assertSame(Role::Applicant, $user->role);
        $this->assertTrue($user->is_active);
    }

    public function test_admin_can_change_another_users_role_and_it_is_audited(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->create();

        $this->actingAs($admin);
        $user->assignRole(Role::Committee, $admin);

        $this->assertSame(Role::Committee, $user->fresh()->role);

        $log = AuditLog::query()->where('action', 'user.role_changed')->sole();
        $this->assertSame($admin->id, $log->actor_id);
        $this->assertSame($user->id, $log->subject_id);
        $this->assertEquals(['from' => 'applicant', 'to' => 'committee'], $log->metadata);
    }

    public function test_nobody_can_change_their_own_role(): void
    {
        $admin = User::factory()->admin()->create();

        $this->expectException(AuthorizationException::class);

        $admin->assignRole(Role::Applicant, $admin);
    }

    public function test_non_admin_cannot_change_roles(): void
    {
        $committee = User::factory()->committee()->create();
        $user = User::factory()->create();

        $this->expectException(AuthorizationException::class);

        $user->assignRole(Role::Admin, $committee);
    }

    public function test_deactivation_ends_all_sessions(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->create();

        DB::table('sessions')->insert([
            'id' => 'test-session',
            'user_id' => $user->id,
            'payload' => '',
            'last_activity' => now()->timestamp,
        ]);
        $token = $user->remember_token;

        $user->deactivate($admin);

        $this->assertFalse($user->fresh()->is_active);
        $this->assertDatabaseMissing('sessions', ['user_id' => $user->id]);
        $this->assertNotSame($token, $user->fresh()->remember_token);
        $this->assertDatabaseHas('audit_logs', ['action' => 'user.deactivated', 'subject_id' => $user->id]);
    }
}
