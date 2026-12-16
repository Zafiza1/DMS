<?php

namespace Tests\Feature\Notifications;

use App\Domain\Identity\Models\Role;
use App\Domain\Notifications\Services\Notifier;
use App\Models\User;
use Database\Seeders\DmsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/** T-010: the caller's own notification list, unread filter, read, read-all and the count. */
class NotificationApiTest extends TestCase
{
    use RefreshDatabase;

    private User $me;

    private User $other;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DmsSeeder::class);
        $this->me = User::where('email', 'supervisor@dms.local')->firstOrFail();
        $this->other = User::where('email', 'manager@dms.local')->firstOrFail();
        $notifier = app(Notifier::class);
        foreach (['DR-1', 'DR-2', 'DR-3'] as $code) {
            $notifier->toUsers('request.submitted', ['entity_type' => 'request', 'entity_id' => (string) Str::uuid(), 'code' => $code], [$this->me->id, $this->other->id]);
        }
    }

    public function test_list_is_own_newest_first_with_indonesian_text_and_count(): void
    {
        $response = $this->actingAs($this->me)->getJson('/api/v1/notifications?per_page=2')->assertOk()
            ->assertJsonCount(2, 'data')->assertJsonPath('meta.unreadCount', 3)->assertJsonPath('data.0.event', 'request.submitted');
        $this->assertStringContainsString('menunggu validasi Anda', $response->json('data.0.message'));
        $this->assertSame(3, $response->json('meta.total'));
        $this->assertNull($response->json('data.0.readAt'));
    }

    public function test_mark_read_and_unread_filter_and_count(): void
    {
        $first = $this->me->notifications()->first();
        $this->actingAs($this->me)->postJson("/api/v1/notifications/{$first->id}/read")->assertOk()->assertJsonPath('data.id', $first->id);
        $this->assertNotNull($first->fresh()->read_at);

        $this->actingAs($this->me)->getJson('/api/v1/notifications?unread=1')->assertOk()->assertJsonCount(2, 'data');
        $this->actingAs($this->me)->getJson('/api/v1/notifications/unread-count')->assertOk()->assertJsonPath('data.unreadCount', 2);
    }

    public function test_cannot_read_someone_elses_notification(): void
    {
        $theirs = $this->other->notifications()->first();
        $this->actingAs($this->me)->postJson("/api/v1/notifications/{$theirs->id}/read")->assertNotFound();
        $this->assertNull($theirs->fresh()->read_at);
        $this->actingAs($this->me)->postJson('/api/v1/notifications/not-a-uuid/read')->assertNotFound();
    }

    public function test_read_all_only_touches_the_callers_rows(): void
    {
        $this->actingAs($this->me)->postJson('/api/v1/notifications/read-all')->assertOk()
            ->assertJsonPath('data.updated', 3)->assertJsonPath('data.unreadCount', 0);
        $this->assertSame(0, $this->me->unreadNotifications()->count());
        $this->assertSame(3, $this->other->unreadNotifications()->count());
    }

    public function test_notifier_skips_actor_inactive_users_and_duplicates(): void
    {
        $notifier = app(Notifier::class);
        $this->other->update(['is_active' => false]);
        $this->assertSame(1, $notifier->toUsers('request.validated', ['code' => 'X'], [$this->me->id, $this->me->id, $this->other->id, null]));
        $this->assertSame(0, $notifier->toUsers('request.validated', ['code' => 'X'], [$this->me->id], $this->me->id));
        $this->assertSame(0, $notifier->toRoles('plan.submitted', ['code' => 'P'], [Role::MANAGER], $this->me->id));
    }

    public function test_requires_authentication(): void
    {
        $this->getJson('/api/v1/notifications')->assertUnauthorized();
    }
}
