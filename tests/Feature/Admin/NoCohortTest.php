<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NoCohortTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_is_sent_to_cohort_settings_when_there_is_no_cohort(): void
    {
        $admin = User::factory()->admin()->create();

        foreach (['/admin/courses', '/admin/assignments'] as $path) {
            $this->actingAs($admin)->get($path)
                ->assertRedirect(route('admin.cohort'))
                ->assertSessionHas('status');
        }

        $this->actingAs($admin)->followingRedirects()->get('/admin/courses')
            ->assertOk()->assertSee('لا توجد دفعة حالية بعد');
    }

    public function test_committee_is_sent_home_with_a_message_when_there_is_no_cohort(): void
    {
        $this->actingAs(User::factory()->committee()->create())->followingRedirects()->get('/screening')
            ->assertOk()->assertSee('يُتاح هذا القسم بعد أن تنشئ الإدارة الدفعة');
    }
}
