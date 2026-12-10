<?php

namespace Tests\Feature\Foundation;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CreateAdminCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_creates_an_admin_interactively(): void
    {
        $this->artisan('madarij:create-admin')
            ->expectsQuestion('الاسم', 'إدارة تجريبية')
            ->expectsQuestion('البريد الإلكتروني', 'Admin@Example.test')
            ->assertSuccessful();

        $user = User::query()->where('email', 'admin@example.test')->sole();

        $this->assertSame(Role::Admin, $user->role);
        $this->assertNull($user->password);
        $this->assertDatabaseHas('audit_logs', ['action' => 'user.admin_created_cli', 'subject_id' => $user->id]);
    }

    public function test_rejects_an_invalid_or_duplicate_email(): void
    {
        User::factory()->create(['email' => 'taken@example.test']);

        $this->artisan('madarij:create-admin')
            ->expectsQuestion('الاسم', 'إدارة تجريبية')
            ->expectsQuestion('البريد الإلكتروني', 'taken@example.test')
            ->assertFailed();

        $this->assertSame(0, User::query()->where('role', Role::Admin->value)->count());
    }

    public function test_empty_answers_create_nothing(): void
    {
        $this->artisan('madarij:create-admin')
            ->expectsQuestion('الاسم', '')
            ->expectsQuestion('البريد الإلكتروني', '')
            ->assertFailed();

        $this->assertSame(0, User::query()->count());
    }
}
