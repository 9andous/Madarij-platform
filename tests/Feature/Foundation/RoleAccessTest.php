<?php

namespace Tests\Feature\Foundation;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class RoleAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Route::middleware(['web', 'role:admin'])->get('/_test/admin', fn () => 'ok');
        Route::middleware(['web', 'role:committee,admin'])->get('/_test/screening', fn () => 'ok');
    }

    public function test_guest_is_denied(): void
    {
        $this->get('/_test/admin')->assertForbidden();
    }

    public function test_each_role_reaches_only_its_routes(): void
    {
        $expect = [
            Role::Applicant->value => [403, 403],
            Role::Committee->value => [403, 200],
            Role::Supervisor->value => [403, 403],
            Role::Reviewer->value => [403, 403],
            Role::Admin->value => [200, 200],
        ];

        foreach ($expect as $role => [$admin, $screening]) {
            $user = User::factory()->role(Role::from($role))->create();

            $this->actingAs($user)->get('/_test/admin')->assertStatus($admin);
            $this->actingAs($user)->get('/_test/screening')->assertStatus($screening);
        }
    }

    public function test_inactive_admin_is_denied(): void
    {
        $user = User::factory()->admin()->inactive()->create();

        $this->actingAs($user)->get('/_test/admin')->assertForbidden();
    }

    public function test_inactive_user_is_logged_out_on_any_web_request(): void
    {
        $user = User::factory()->inactive()->create();

        $this->actingAs($user)->get('/')->assertForbidden();

        $this->assertGuest();
    }
}
