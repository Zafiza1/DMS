<?php

namespace Tests\Feature\Fleet;

use App\Domain\Audit\Models\AuditLog;
use App\Domain\Fleet\Crew\Events\CrewPiiRevealThresholdReached;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use PHPUnit\Framework\Attributes\DataProvider;

/** T-065, PC-03: masked by default, audited reveal, 30 per hour per user, alert above 20. */
class PiiRevealTest extends CrewTestCase
{
    public function test_masked_by_default(): void
    {
        $crew = $this->crew();

        $this->as('supervisor')->getJson("/api/v1/crew/{$crew->id}")->assertOk()
            ->assertJsonPath('data.idNumberMasked', '**** **** **** 0001')
            ->assertJsonPath('data.licenseNoMasked', '**** 7766');
        $this->assertSame(0, AuditLog::where('action', 'crew.pii_revealed')->count());
    }

    #[DataProvider('fields')]
    public function test_reveal_audited(string $field, string $expected): void
    {
        $crew = $this->crew();

        $this->as('superadmin')->postJson("/api/v1/crew/{$crew->id}/reveal", ['field' => $field])
            ->assertOk()->assertJsonPath('data.field', $field)->assertJsonPath('data.value', $expected)
            ->assertHeader('Cache-Control');

        $row = AuditLog::where('action', 'crew.pii_revealed')->sole();
        $this->assertSame($crew->id, $row->entity_id);
        $this->assertSame(['field' => $field], $row->after);
        $this->assertStringNotContainsString($expected, json_encode($row->toArray()), 'the audit row must not hold the value');
    }

    /** @return array<string, array{string, string}> */
    public static function fields(): array
    {
        return ['KTP' => ['id_number', self::KTP], 'SIM' => ['license_no', self::SIM]];
    }

    #[DataProvider('deniedRoles')]
    public function test_other_roles_cannot_reveal(string $role): void
    {
        $crew = $this->crew();

        $this->as($role)->postJson("/api/v1/crew/{$crew->id}/reveal", ['field' => 'id_number'])->assertForbidden();
        $this->assertSame(0, AuditLog::where('action', 'crew.pii_revealed')->count());
    }

    /** @return array<string, array{string}> */
    public static function deniedRoles(): array
    {
        return ['manager' => ['manager'], 'dist_admin' => ['distadmin'], 'driver' => ['driver']];
    }

    public function test_unknown_field_is_refused_and_not_counted_as_a_reveal(): void
    {
        $crew = $this->crew();

        $this->as('supervisor')->postJson("/api/v1/crew/{$crew->id}/reveal", ['field' => 'phone'])->assertUnprocessable();
        $this->as('supervisor')->postJson("/api/v1/crew/{$crew->id}/reveal", [])->assertUnprocessable();
        $this->assertSame(0, AuditLog::where('action', 'crew.pii_revealed')->count());
    }

    public function test_limit_30_per_hour(): void
    {
        Event::fake([CrewPiiRevealThresholdReached::class]);
        $crew = $this->crew();

        for ($i = 1; $i <= 30; $i++) {
            $this->as('supervisor')->postJson("/api/v1/crew/{$crew->id}/reveal", ['field' => 'id_number'])->assertOk();
        }

        $this->as('supervisor')->postJson("/api/v1/crew/{$crew->id}/reveal", ['field' => 'id_number'])
            ->assertStatus(429)->assertJsonPath('error.code', 'RATE_LIMITED')->assertHeader('Retry-After');
        $this->assertSame(30, AuditLog::where('action', 'crew.pii_revealed')->count());
        $this->as('supervisor')->postJson("/api/v1/crew/{$crew->id}/reveal", ['field' => 'id_number'])->assertStatus(429);
        $this->assertSame(1, AuditLog::where('action', 'crew.pii_reveal_refused')->count(), 'refusals are audited once per window');

        // The budget is per user: another Supervisor-level user is not affected.
        $this->as('superadmin')->postJson("/api/v1/crew/{$crew->id}/reveal", ['field' => 'id_number'])->assertOk();

        // The window slides: an hour later the user can reveal again.
        $this->travel(61)->minutes();
        $this->as('supervisor')->postJson("/api/v1/crew/{$crew->id}/reveal", ['field' => 'id_number'])->assertOk();
    }

    public function test_alert_event_above_20_once(): void
    {
        Event::fake([CrewPiiRevealThresholdReached::class]);
        $crew = $this->crew();

        for ($i = 1; $i <= 20; $i++) {
            $this->as('supervisor')->postJson("/api/v1/crew/{$crew->id}/reveal", ['field' => 'license_no'])->assertOk();
        }
        Event::assertNotDispatched(CrewPiiRevealThresholdReached::class);

        for ($i = 21; $i <= 25; $i++) {
            $this->as('supervisor')->postJson("/api/v1/crew/{$crew->id}/reveal", ['field' => 'license_no'])->assertOk();
        }
        Event::assertDispatchedTimes(CrewPiiRevealThresholdReached::class, 1);
        Event::assertDispatched(CrewPiiRevealThresholdReached::class, fn ($e) => $e->count === 21 && $e->windowSeconds === 3600);
        $this->assertSame(1, AuditLog::where('action', 'crew.pii_reveal_alert')->count());
    }

    public function test_list_has_no_ktp_sim(): void
    {
        $this->crew();
        $this->crew(['name' => 'Kedua', 'id_number' => '3171234567890002', 'license_no' => 'SIM-OTHER-1', 'user_id' => null]);

        foreach (['supervisor', 'superadmin'] as $role) {
            $body = $this->as($role)->getJson('/api/v1/crew')->assertOk()->assertJsonCount(2, 'data')->getContent();
            foreach (['id_number', 'idNumber', 'licenseNo', 'license_no', '0001', '7766', 'OTHER'] as $needle) {
                $this->assertStringNotContainsString($needle, $body, "list leaked {$needle}");
            }
        }
    }

    public function test_no_pii_in_audit_payloads_or_logs_when_crew_is_written_and_revealed(): void
    {
        Log::spy();
        $this->as('supervisor')->postJson('/api/v1/crew', [
            'name' => 'Sopir Audit', 'role' => 'driver', 'license_no' => self::SIM, 'license_class' => 'B2', 'id_number' => self::KTP, 'phone' => self::PHONE,
        ])->assertCreated();
        $id = $this->as('supervisor')->getJson('/api/v1/crew?q=audit')->json('data.0.id');
        $this->as('supervisor')->patchJson("/api/v1/crew/{$id}", ['id_number' => '3171234567890009', 'phone' => '0811999', 'license_no' => 'SIM-NEW-5544'])->assertOk();
        $this->as('supervisor')->postJson("/api/v1/crew/{$id}/reveal", ['field' => 'id_number'])->assertOk();

        $audit = json_encode(AuditLog::all()->toArray());
        foreach ([self::KTP, self::SIM, self::PHONE, '3171234567890009', '0811999', 'SIM-NEW-5544'] as $secret) {
            $this->assertStringNotContainsString($secret, $audit);
        }
        $this->assertStringContainsString('pii_fields', $audit);
        Log::shouldNotHaveReceived('warning');
        Log::shouldNotHaveReceived('error');
    }
}
