<?php

namespace Tests\Feature\Admin;

use App\Mail\ApplicationReceivedMail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NoticeTemplateTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_overrides_a_notice_and_can_return_to_the_original(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post('/admin/notices', ['key' => 'application_received', 'subject' => 'وصلنا طلبكِ {reference}', 'body' => 'شكراً، رقم طلبكِ {reference}.'])->assertRedirect();

        $mail = new ApplicationReceivedMail('MD-1448-0007');
        $mail->assertHasSubject('وصلنا طلبكِ MD-1448-0007');
        $mail->assertSeeInText('شكراً، رقم طلبكِ MD-1448-0007.');

        $this->actingAs($admin)->post('/admin/notices', ['key' => 'application_received', 'subject' => '', 'body' => '']);
        (new ApplicationReceivedMail('MD-1448-0007'))->assertHasSubject('استلمنا طلبكِ في برنامج مدارج');
    }

    public function test_only_editable_keys_and_only_the_administration(): void
    {
        $this->actingAs(User::factory()->admin()->create())->post('/admin/notices', ['key' => 'login_code', 'subject' => 'س', 'body' => 'ن'])->assertSessionHasErrors('key');
        $this->actingAs(User::factory()->committee()->create())->get('/admin/notices')->assertForbidden();
    }
}
