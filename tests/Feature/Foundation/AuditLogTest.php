<?php

namespace Tests\Feature\Foundation;

use App\Models\AuditLog;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Tests\TestCase;

class AuditLogTest extends TestCase
{
    use RefreshDatabase;

    public function test_record_keeps_actor_subject_and_a_hashed_address(): void
    {
        $actor = User::factory()->admin()->create();
        $subject = User::factory()->create();

        $this->actingAs($actor);
        $log = Audit::record('test.action', $subject, ['result' => 'ok']);

        $this->assertSame($actor->id, $log->actor_id);
        $this->assertSame($subject->getMorphClass(), $log->subject_type);
        $this->assertSame($subject->id, $log->subject_id);
        $this->assertSame(['result' => 'ok'], $log->metadata);
        $this->assertNotNull($log->ip_hash);
        $this->assertSame(64, strlen($log->ip_hash));
        $this->assertStringNotContainsString('127.0.0.1', (string) $log->ip_hash);
    }

    public function test_sensitive_keys_never_reach_the_log(): void
    {
        $log = Audit::record('test.action', null, [
            'national_id' => '1000000000',
            'Email' => 'someone@example.test',
            'code' => '123456',
            'kept' => 'yes',
        ]);

        $this->assertSame(['kept' => 'yes'], $log->fresh()->metadata);
    }

    public function test_entries_cannot_be_changed_or_deleted(): void
    {
        $log = Audit::record('test.action');

        try {
            $log->update(['action' => 'tampered']);
            $this->fail('An audit entry was updated.');
        } catch (LogicException) {
            // expected
        }

        $this->expectException(LogicException::class);
        $log->delete();
    }

    public function test_entries_survive_in_the_database(): void
    {
        Audit::record('test.action');

        $this->assertSame(1, AuditLog::query()->count());
    }
}
