<?php

namespace Tests\Feature\Readiness;

use App\Domain\Audit\Models\AuditLog;
use App\Domain\Identity\Models\Role;
use App\Domain\Readiness\Models\ChecklistItem;
use App\Domain\Readiness\Models\ChecklistItemChange;
use Database\Seeders\DmsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\ReadinessScenario;
use Tests\TestCase;

/** SOD-18 (T-067): the critical flag is proposed by a Supervisor and confirmed by another person who is a Manager. */
class ChecklistTemplateTest extends TestCase
{
    use ReadinessScenario, RefreshDatabase;

    private const URL = '/api/v1/readiness/checklist-template';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DmsSeeder::class);
    }

    private function propose(array $item = ['key' => 'p3k', 'critical' => true]): string
    {
        return $this->actingAs($this->user(Role::SUPERVISOR))->putJson(self::URL, ['items' => [$item]])
            ->assertStatus(202)->assertJsonPath('status', 'pending_manager_confirmation')->json('changeId');
    }

    public function test_critical_change_pending(): void
    {
        $changeId = $this->propose();

        $this->assertFalse((bool) ChecklistItem::where('item_key', 'p3k')->value('critical'), 'nothing applied yet');
        $change = ChecklistItemChange::findOrFail($changeId);
        $this->assertSame('pending', $change->status);
        $this->assertSame(['critical' => true], $change->proposed);
        $this->actingAs($this->user(Role::DIST_ADMIN))->getJson(self::URL)->assertOk()->assertJsonPath('data.pendingChanges.0.changeId', $changeId);

        // A second critical edit of the same item waits for the first decision.
        $this->actingAs($this->user(Role::SUPERVISOR))->putJson(self::URL, ['items' => [['key' => 'p3k', 'critical' => true]]])
            ->assertStatus(409)->assertJsonPath('error.code', 'CRITICAL_CHANGE_NEEDS_MANAGER');
    }

    public function test_label_edit_immediate(): void
    {
        $this->actingAs($this->user(Role::SUPERVISOR))->putJson(self::URL, ['items' => [['key' => 'p3k', 'label' => 'Kotak P3K lengkap', 'sort_order' => 85]]])
            ->assertOk()->assertJsonPath('data.changes', []);

        $item = ChecklistItem::where('item_key', 'p3k')->firstOrFail();
        $this->assertSame('Kotak P3K lengkap', $item->label);
        $this->assertSame(85, $item->sort_order);
        $this->assertSame(0, ChecklistItemChange::count());
    }

    public function test_manager_confirms(): void
    {
        $changeId = $this->propose();
        $manager = $this->extraManager();

        $this->actingAs($manager)->postJson(self::URL."/changes/{$changeId}/confirm")->assertOk()->assertJsonPath('data.status', 'confirmed');

        $this->assertTrue((bool) ChecklistItem::where('item_key', 'p3k')->value('critical'));
        $change = ChecklistItemChange::findOrFail($changeId);
        $this->assertSame($manager->id, $change->decided_by);
        $this->actingAs($manager)->postJson(self::URL."/changes/{$changeId}/confirm")->assertStatus(409); // decided once
    }

    public function test_proposer_cannot_confirm(): void
    {
        $proposer = $this->user(Role::SUPERVISOR);
        $proposer->roles()->attach(Role::where('code', Role::MANAGER)->firstOrFail());
        $changeId = $this->actingAs($proposer)->putJson(self::URL, ['items' => [['key' => 'p3k', 'critical' => true]]])->assertStatus(202)->json('changeId');

        $this->actingAs($proposer->fresh())->postJson(self::URL."/changes/{$changeId}/confirm")->assertForbidden()->assertJsonPath('error.code', 'SOD_OWN_CHANGE_REQUEST');
        $this->assertSame('pending', ChecklistItemChange::findOrFail($changeId)->status);
        $this->assertFalse((bool) ChecklistItem::where('item_key', 'p3k')->value('critical'));
    }

    public function test_super_admin_refused(): void
    {
        $changeId = $this->propose();
        $admin = $this->user(Role::SUPER_ADMIN);

        $this->actingAs($admin)->putJson(self::URL, ['items' => [['key' => 'p3k', 'critical' => true]]])->assertForbidden();
        $this->actingAs($admin)->postJson(self::URL."/changes/{$changeId}/confirm")->assertForbidden();
        $this->assertSame('pending', ChecklistItemChange::findOrFail($changeId)->status);
        // Supervisor alone cannot weaken the gate either.
        $this->actingAs($this->user(Role::SUPERVISOR))->postJson(self::URL."/changes/{$changeId}/confirm")->assertForbidden();
    }

    public function test_weakening_the_gate_waits_too(): void
    {
        $this->actingAs($this->user(Role::SUPERVISOR))->putJson(self::URL, ['items' => [['key' => 'brakes', 'critical' => false], ['key' => 'tyres', 'is_active' => false]]])
            ->assertStatus(202);

        $this->assertTrue((bool) ChecklistItem::where('item_key', 'brakes')->value('critical'));
        $this->assertTrue((bool) ChecklistItem::where('item_key', 'tyres')->value('is_active'));
        $this->assertSame(['deactivate', 'update'], ChecklistItemChange::orderBy('kind')->pluck('kind')->all());
    }

    public function test_new_item_takes_the_default_and_a_critical_one_waits(): void
    {
        $this->actingAs($this->user(Role::SUPERVISOR))->putJson(self::URL, ['items' => [['key' => 'horn', 'label' => 'Klakson']]])->assertOk();
        $this->assertFalse((bool) ChecklistItem::where('item_key', 'horn')->value('critical'), 'checklist_critical_default is false');

        $changeId = $this->propose(['key' => 'mirror', 'label' => 'Spion', 'critical' => true]);
        $this->assertNull(ChecklistItem::where('item_key', 'mirror')->first());
        $this->actingAs($this->extraManager())->postJson(self::URL."/changes/{$changeId}/confirm")->assertOk();
        $this->assertTrue((bool) ChecklistItem::where('item_key', 'mirror')->value('critical'));
    }

    public function test_audited(): void
    {
        $supervisor = $this->user(Role::SUPERVISOR);
        $this->actingAs($supervisor)->putJson(self::URL, ['items' => [['key' => 'p3k', 'label' => 'P3K lengkap']]])->assertOk();
        $changeId = $this->actingAs($supervisor)->putJson(self::URL, ['items' => [['key' => 'p3k', 'critical' => true]]])->assertStatus(202)->json('changeId');
        $manager = $this->extraManager();
        $this->actingAs($manager)->postJson(self::URL."/changes/{$changeId}/confirm")->assertOk();

        $this->assertSame(2, AuditLog::where('action', 'readiness.template_changed')->where('actor_user_id', $supervisor->id)->count());
        $confirmed = AuditLog::where('action', 'readiness.template_critical_confirmed')->firstOrFail();
        $this->assertSame($manager->id, $confirmed->actor_user_id);
        $this->assertSame($supervisor->id, $confirmed->after['requested_by']);
        $this->assertTrue($confirmed->after['critical']);
    }

    public function test_driver_and_helper_do_not_read_the_template_through_readiness_view(): void
    {
        foreach ([Role::DRIVER, Role::HELPER] as $role) {
            $this->actingAs($this->user($role))->getJson(self::URL)->assertForbidden();
        }
    }
}
