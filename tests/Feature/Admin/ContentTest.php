<?php

namespace Tests\Feature\Admin;

use App\Models\Cohort;
use App\Models\Faq;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ContentTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_manages_the_faq_shown_on_the_home_page(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post('/admin/content/faq', ['question' => 'هل يوجد حد للعمر؟', 'answer' => 'لا يوجد حد.'])->assertRedirect();

        $this->assertSame(count(config('madarij.faq')) + 1, Faq::query()->count());
        $this->get('/')->assertSee('هل يوجد حد للعمر؟')->assertSee(config('madarij.faq')[0]['q']);
        $this->actingAs(User::factory()->committee()->create())->get('/admin/content')->assertForbidden();
    }

    public function test_guide_upload_and_public_download(): void
    {
        Storage::fake('local');
        $cohort = Cohort::factory()->create();
        $cohort->makeCurrent();

        $this->get('/guide')->assertNotFound();
        $this->actingAs(User::factory()->admin()->create())->post('/admin/content/guide', ['guide' => UploadedFile::fake()->create('g.pdf', 100, 'application/pdf')])->assertRedirect();

        auth()->logout();
        $this->get('/')->assertSee('تنزيل الدليل الإرشادي');
        $this->get('/guide')->assertOk();
    }
}
