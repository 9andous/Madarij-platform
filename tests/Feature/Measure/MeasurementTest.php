<?php

namespace Tests\Feature\Measure;

use App\Mail\MeasurementOpenedMail;
use App\Models\Application;
use App\Models\Cohort;
use App\Models\Measurement;
use App\Models\User;
use App\Support\Measurement\Results;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class MeasurementTest extends TestCase
{
    use RefreshDatabase;

    private Cohort $cohort;

    private int $seq = 0;

    protected function setUp(): void
    {
        parent::setUp();

        $this->cohort = Cohort::factory()->create(['screening_approved_at' => now()]);
        $this->cohort->makeCurrent();
    }

    private function trainee(string $selection = Application::SELECTION_TRAINEE): User
    {
        $this->seq++;
        $user = User::factory()->create();
        (new Application)->forceFill([
            'cohort_id' => $this->cohort->id, 'user_id' => $user->id, 'status' => Application::STATUS_SUBMITTED,
            'reference' => sprintf('MD-1448-%04d', $this->seq), 'full_name' => 'متدربة '.$this->seq,
            'submitted_at' => now(), 'selection' => $selection,
        ])->save();

        return $user;
    }

    private function all(int $value): array
    {
        return array_fill_keys(range(1, 12), $value);
    }

    public function test_only_trainees_take_the_measurement(): void
    {
        $this->actingAs($this->trainee(Application::SELECTION_REGRETTED))->get('/measure/pre')->assertForbidden();
        $this->actingAs($this->trainee())->get('/measure/pre')->assertOk()->assertSee('المهارة 12 من 12');
    }

    public function test_sending_with_a_missing_skill_is_refused_and_points_to_it(): void
    {
        $user = $this->trainee();
        $ratings = $this->all(3);
        unset($ratings[7]);

        $this->actingAs($user)->post('/measure/pre', ['ratings' => $ratings])
            ->assertRedirect(route('measure.show', 'pre').'#skill-7')
            ->assertSessionHasErrors('skill_7');
        $this->assertFalse(Measurement::query()->sole()->isSubmitted());
    }

    public function test_autosave_keeps_ratings_and_sending_is_final(): void
    {
        $user = $this->trainee();

        $this->actingAs($user)->postJson('/measure/pre/autosave', ['ratings' => ['1' => 4, '2' => 9]])->assertOk();
        $this->assertSame(['1' => 4], Measurement::query()->sole()->ratings);

        $this->actingAs($user)->post('/measure/pre', ['ratings' => $this->all(2)])->assertRedirect(route('measure.show', 'pre'));
        $this->assertTrue(Measurement::query()->sole()->isSubmitted());

        $this->actingAs($user)->postJson('/measure/pre/autosave', ['ratings' => ['1' => 5]])->assertStatus(409);
        $this->assertSame(2, Measurement::query()->sole()->ratings['1']);
    }

    public function test_post_waits_for_the_administration_and_shows_the_same_skills(): void
    {
        $user = $this->trainee();
        $this->actingAs($user)->get('/measure/post')->assertForbidden();

        Mail::fake();
        $this->actingAs(User::factory()->admin()->create())->post('/measurements/open-post')->assertRedirect();
        Mail::assertQueued(MeasurementOpenedMail::class, fn ($m) => $m->kind === 'post' && $m->hasTo($user->email));

        $page = $this->actingAs($user)->get('/measure/post')->assertOk();
        foreach (config('madarij.measure.skills') as $skill) {
            $page->assertSee($skill);
        }
    }

    public function test_pre_closes_when_post_opens_but_a_sent_one_stays_readable(): void
    {
        $sent = $this->trainee();
        $late = $this->trainee();
        $this->actingAs($sent)->post('/measure/pre', ['ratings' => $this->all(2)]);
        $this->cohort->forceFill(['post_measure_opened_at' => now()])->save();

        $this->actingAs($sent)->get('/measure/pre')->assertOk();
        $this->actingAs($late)->get('/measure/pre')->assertForbidden();
        $this->actingAs($late)->post('/measure/pre', ['ratings' => $this->all(1)])->assertForbidden();
        $this->actingAs($late)->postJson('/measure/pre/autosave', ['ratings' => ['1' => 1]])->assertForbidden();
        $this->actingAs($late)->get('/journey')->assertOk()->assertDontSee('أكملي القياس القبلي');
        $this->assertSame(1, Measurement::query()->count());
    }

    public function test_an_autosave_in_flight_cannot_overwrite_a_sent_form(): void
    {
        $user = $this->trainee();
        $this->actingAs($user)->postJson('/measure/pre/autosave', ['ratings' => $this->all(2)])->assertOk();

        // The form is sent right after the autosave has loaded the draft.
        $raced = false;
        Measurement::retrieved(function (Measurement $m) use (&$raced) {
            if (! $raced) {
                $raced = true;
                Measurement::query()->toBase()->where('id', $m->id)->update(['submitted_at' => now()]);
            }
        });
        $this->actingAs($user)->postJson('/measure/pre/autosave', ['ratings' => ['1' => 5]])->assertStatus(409);

        $this->assertTrue($raced);
        $this->assertSame(2, Measurement::query()->sole()->ratings['1']);
    }

    public function test_averages_and_difference_for_those_who_completed_both(): void
    {
        foreach ([[2, 4], [3, 4], [4, 5]] as [$pre, $post]) {
            $user = $this->trainee();
            foreach (['pre' => $pre, 'post' => $post] as $kind => $value) {
                (new Measurement)->forceFill(['cohort_id' => $this->cohort->id, 'user_id' => $user->id, 'kind' => $kind, 'ratings' => $this->all($value), 'submitted_at' => now()])->save();
            }
        }
        $this->trainee();

        $results = Results::for($this->cohort);

        $this->assertSame(3.0, $results['skills'][0]['pre']);
        $this->assertSame(4.33, $results['skills'][0]['post']);
        $this->assertSame(1.33, $results['skills'][0]['diff']);
        $this->assertSame(3, $results['both']);
        $this->assertSame(4, $results['trainees']);
    }

    public function test_results_are_for_the_committee_and_the_administration_only(): void
    {
        $this->actingAs($this->trainee())->get('/measurements')->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => 'supervisor']))->get('/measurements')->assertForbidden();
        $this->actingAs(User::factory()->committee()->create())->get('/measurements')->assertOk();
        $this->actingAs(User::factory()->committee()->create())->post('/measurements/open-post')->assertForbidden();
        $this->actingAs(User::factory()->committee()->create())->get('/measurements/export')->assertForbidden();
        $this->actingAs(User::factory()->admin()->create())->get('/measurements/export')->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
    }
}
