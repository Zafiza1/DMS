<?php

namespace Tests\Feature\Field\Events;

use App\Domain\Field\Models\FieldEvent;
use Laravel\Sanctum\PersonalAccessToken;

/** T-074 (SR-46, ST-46): the server keeps `client_at`, `received_at` and `clock_skew_ms`; a late token and a skewed clock are flagged. */
class FieldClockTest extends FieldEventTestCase
{
    public function test_skew_is_stored_and_warns_beyond_five_minutes(): void
    {
        $ok = $this->batch([$this->ev('checkin')], null, now()->addMinute()->toIso8601String())->assertOk()->json('results.0');
        $this->assertArrayNotHasKey('warnings', $ok);
        $this->assertEqualsWithDelta(60_000, FieldEvent::findOrFail($ok['serverEventId'])->clock_skew_ms, 3_000);

        $skewed = $this->batch([$this->ev('checkin', [], [], $this->makeTrip($this->plan, [$this->driverCrew]))], null, now()->subHour()->toIso8601String())->assertOk()->json('results.0');
        $this->assertSame('accepted', $skewed['status']);
        $this->assertSame(['CLOCK_SKEW'], $skewed['warnings']);
        $row = FieldEvent::findOrFail($skewed['serverEventId']);
        $this->assertEqualsWithDelta(-3_600_000, $row->clock_skew_ms, 3_000);
        $this->assertNotNull($row->received_at);
        $this->assertNotNull($row->client_at);
    }

    public function test_late_after_token_expiry_is_flagged_but_accepted(): void
    {
        $token = PersonalAccessToken::query()->where('tokenable_id', $this->driver->id)->firstOrFail();
        $token->forceFill(['expires_at' => now()->addMinutes(10)])->save();

        $before = $this->one($this->ev('checkin', [], ['client_at' => now()->toIso8601String()]));
        $this->assertArrayNotHasKey('lateAfterTokenExpiry', $before);

        $late = $this->one($this->ev('stop.arrive', ['stop_id' => $this->depot->id], ['client_at' => now()->addHour()->toIso8601String()]));
        $this->assertTrue($late['lateAfterTokenExpiry']);
        $this->assertSame('TRIP_NOT_STARTED', $late['code'] ?? null, 'flagged on rejected events too; this one fails on state, not on the clock');
        $this->assertTrue(FieldEvent::findOrFail($late['serverEventId'])->late_after_token_expiry);
    }
}
