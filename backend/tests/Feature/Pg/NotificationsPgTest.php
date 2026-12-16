<?php

namespace Tests\Feature\Pg;

use App\Domain\Notifications\Services\Notifier;
use App\Models\User;
use Database\Seeders\DmsSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Group;
use Tests\Support\PgTestCase;

/** T-010: the notification endpoints on PostgreSQL (uuid ids, text `data`, grants of the app role). */
#[Group('pgsql')]
class NotificationsPgTest extends PgTestCase
{
    use DatabaseTransactions;

    public function test_list_read_and_read_all_work_on_postgres(): void
    {
        $this->seed(DmsSeeder::class);
        $me = User::where('email', 'supervisor@dms.local')->firstOrFail();
        app(Notifier::class)->toUsers('request.submitted', ['entity_type' => 'request', 'entity_id' => (string) Str::uuid(), 'code' => 'DR-9'], [$me->id]);
        app(Notifier::class)->toUsers('plan.approved', ['entity_type' => 'plan', 'entity_id' => (string) Str::uuid(), 'code' => 'PLN-9'], [$me->id]);

        $this->actingAs($me)->getJson('/api/v1/notifications?unread=1')->assertOk()->assertJsonCount(2, 'data')->assertJsonPath('meta.unreadCount', 2);
        $id = $me->notifications()->first()->id;
        $this->actingAs($me)->postJson("/api/v1/notifications/{$id}/read")->assertOk();
        $this->actingAs($me)->postJson('/api/v1/notifications/'.Str::uuid().'/read')->assertNotFound();
        $this->actingAs($me)->getJson('/api/v1/notifications/unread-count')->assertJsonPath('data.unreadCount', 1);
        $this->actingAs($me)->postJson('/api/v1/notifications/read-all')->assertOk()->assertJsonPath('data.updated', 1);
    }
}
