<?php

namespace Tests\Feature\Admin;

use App\Domain\Fleet\Models\CrewMember;
use App\Domain\Identity\Admin\Services\RoleChangeService;
use App\Domain\Identity\Models\Role;
use App\Models\User;

/** QA-01: content, filters, escaping and paging of `GET /admin/users`, `GET /admin/users/{id}` and `GET /admin/role-changes`. */
class AdminListsTest extends AdminTestCase
{
    /** These cases cover the four-eyes mode (DMS_ADMIN_FOUR_EYES=true, APR-0018). */
    protected bool $fourEyes = true;

    private User $sa;

    private function person(string $name, string $email, ?string $role, bool $active = true): User
    {
        $user = User::factory()->create(['name' => $name, 'email' => $email, 'is_active' => $active]);
        if ($role !== null) {
            $user->roles()->attach(Role::where('code', $role)->firstOrFail()->id);
        }

        return $user;
    }

    /** @return list<string> ids of the `data` rows, in response order */
    private function ids(string $url): array
    {
        return collect($this->as($this->sa)->getJson($url)->assertOk()->json('data'))->pluck('id')->all();
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->sa = $this->person('Zed Admin', 'zed@example.test', Role::SUPER_ADMIN);
    }

    public function test_user_list_filters_by_role_active_and_q(): void
    {
        $ani = $this->person('Ani Supervisor', 'ani@example.test', Role::SUPERVISOR);
        $budi = $this->person('Budi Dist', 'budi@example.test', Role::DIST_ADMIN, false);
        $cici = $this->person('Cici Driver', 'cici@example.test', Role::DRIVER);

        $this->assertSame([$cici->id], $this->ids('/api/v1/admin/users?role=driver'));
        $this->assertSame([$budi->id, $cici->id], $this->ids('/api/v1/admin/users?role=driver,dist_admin'), 'comma list, ordered by name');
        $this->assertSame([$budi->id], $this->ids('/api/v1/admin/users?active=false'));
        $this->assertSame([$budi->id], $this->ids('/api/v1/admin/users?active=0'));
        $this->assertSame([$ani->id, $cici->id, $this->sa->id], $this->ids('/api/v1/admin/users?active=true'));
        $this->assertSame([$budi->id], $this->ids('/api/v1/admin/users?role=dist_admin&active=false'));
        $this->assertSame([], $this->ids('/api/v1/admin/users?role=dist_admin&active=true'), 'filters combine with AND');

        $this->assertSame([$ani->id], $this->ids('/api/v1/admin/users?q=ANI+sup'), 'q matches the name, case-insensitively');
        $this->assertSame([$cici->id], $this->ids('/api/v1/admin/users?q=cici@example'), 'q matches the e-mail');
        $this->assertSame([], $this->ids('/api/v1/admin/users?q=no-such-person'));
        $this->assertCount(4, $this->ids('/api/v1/admin/users'), 'no filter lists everyone');
    }

    public function test_q_escapes_like_wildcards(): void
    {
        $literal = $this->person('Rate 50%_off', 'rate1@example.test', null);
        $this->person('Rate 50ab', 'rate2@example.test', null);

        $this->assertSame([$literal->id], $this->ids('/api/v1/admin/users?q=50%25_'), '% and _ are literal characters, not wildcards');
        $this->assertSame([$literal->id], $this->ids('/api/v1/admin/users?q=%25_off'));
    }

    public function test_user_list_pages_with_limit_and_cursor(): void
    {
        foreach (['Aa', 'Bb', 'Cc', 'Dd'] as $i => $name) {
            $this->person($name, "page{$i}@example.test", null);
        }
        $first = $this->as($this->sa)->getJson('/api/v1/admin/users?limit=2')->assertOk();
        $this->assertCount(2, $first->json('data'));
        $this->assertSame(['Aa', 'Bb'], collect($first->json('data'))->pluck('name')->all());
        $this->assertNotNull($first->json('meta.next_cursor'));
        $this->assertSame(2, $first->json('meta.per_page'));

        $second = $this->as($this->sa)->getJson('/api/v1/admin/users?limit=2&cursor='.$first->json('meta.next_cursor'))->assertOk();
        $this->assertSame(['Cc', 'Dd'], collect($second->json('data'))->pluck('name')->all());

        $third = $this->as($this->sa)->getJson('/api/v1/admin/users?limit=2&cursor='.$second->json('meta.next_cursor'))->assertOk();
        $this->assertSame(['Zed Admin'], collect($third->json('data'))->pluck('name')->all());
        $this->assertNull($third->json('meta.next_cursor'));

        $this->as($this->sa)->getJson('/api/v1/admin/users?limit=0')->assertStatus(422);
        $this->as($this->sa)->getJson('/api/v1/admin/users?limit=101')->assertStatus(422);
    }

    public function test_user_detail_and_list_rows_have_the_documented_fields_and_linked_crew_member(): void
    {
        $driver = $this->person('Dewi Driver', 'dewi@example.test', Role::DRIVER);
        $crew = CrewMember::factory()->create(['user_id' => $driver->id]);
        $plain = $this->person('Eka Plain', 'eka@example.test', Role::SUPERVISOR);

        $detail = $this->as($this->sa)->getJson("/api/v1/admin/users/{$driver->id}")->assertOk();
        $row = $detail->json('data');
        $this->assertEqualsCanonicalizing(
            ['id', 'name', 'username', 'email', 'phone', 'departmentId', 'isActive', 'isPrimarySuperAdmin', 'roles', 'permissions', 'linkedCrewMemberId', 'createdAt', 'updatedAt'],
            array_keys($row),
        );
        $this->assertSame('Dewi Driver', $row['name']);
        $this->assertSame('dewi@example.test', $row['email']);
        $this->assertTrue($row['isActive']);
        $this->assertSame(['driver'], $row['roles']);
        $this->assertSame($crew->id, $row['linkedCrewMemberId']);

        $this->assertNull($this->as($this->sa)->getJson("/api/v1/admin/users/{$plain->id}")->json('data.linkedCrewMemberId'));
        $listed = collect($this->as($this->sa)->getJson('/api/v1/admin/users?role=driver')->json('data'))->firstWhere('id', $driver->id);
        $this->assertSame($crew->id, $listed['linkedCrewMemberId']);
    }

    public function test_role_change_list_filters_by_status_and_reports_expiry(): void
    {
        $other = $this->userWith(Role::SUPER_ADMIN);
        $targetA = $this->person('Target A', 'ta@example.test', Role::SUPERVISOR);
        $targetB = $this->person('Target B', 'tb@example.test', Role::SUPERVISOR);
        $targetC = $this->person('Target C', 'tc@example.test', Role::SUPERVISOR);

        $post = fn (User $t, string $role) => $this->as($this->sa)->postJson("/api/v1/admin/users/{$t->id}/roles", ['add' => [$role], 'reason' => 'Penugasan baru'])->assertStatus(202)->json('changeId');
        $idA = $post($targetA, 'manager');
        $idB = $post($targetB, 'super_admin');
        $this->as($other)->postJson("/api/v1/admin/role-changes/{$idB}/reject")->assertOk();
        // overdue, the job has not run. expires_at is immutable under T-046's column guard, so the change is created in the past
        $this->travel(-(RoleChangeService::TTL_HOURS + 1))->hours();
        $idC = $post($targetC, 'manager');
        $this->travelBack();

        $listed = fn (string $q = '') => $this->as($this->sa)->getJson('/api/v1/admin/role-changes'.$q)->assertOk()->json('data');
        $this->assertEqualsCanonicalizing([$idA, $idC], collect($listed('?status=pending'))->pluck('id')->all());
        $this->assertSame([$idB], collect($listed('?status=rejected'))->pluck('id')->all());
        $this->assertSame([], $listed('?status=applied'));
        $this->assertEqualsCanonicalizing([$idA, $idB, $idC], collect($listed())->pluck('id')->all(), 'no filter lists every status');
        $this->as($this->sa)->getJson('/api/v1/admin/role-changes?status=bogus')->assertStatus(422);

        $rows = collect($listed('?status=pending'))->keyBy('id');
        $this->assertFalse($rows[$idA]['isExpired']);
        $this->assertTrue($rows[$idC]['isExpired'], 'a pending change past expires_at reports isExpired before the job runs');
        $this->assertFalse(collect($listed('?status=rejected'))->first()['isExpired'], 'a decided change is never "expired"');

        $row = $rows[$idA];
        $this->assertSame('roles', $row['changeType']);
        $this->assertSame($targetA->id, $row['targetUserId']);
        $this->assertSame('Target A', $row['targetName']);
        $this->assertSame($this->sa->id, $row['requestedBy']);
        $this->assertSame('Zed Admin', $row['requestedByName']);
        $this->assertSame(['manager'], $row['addRoles']);
        $this->assertSame([], $row['removeRoles']);
        $this->assertSame('pending', $row['status']);
        $this->assertTrue($row['requiresConfirmation']);

        $page = $this->as($this->sa)->getJson('/api/v1/admin/role-changes?limit=2')->assertOk();
        $this->assertCount(2, $page->json('data'));
        $this->assertNotNull($page->json('meta.next_cursor'));
        $rest = $this->as($this->sa)->getJson('/api/v1/admin/role-changes?limit=2&cursor='.$page->json('meta.next_cursor'))->assertOk();
        $this->assertCount(1, $rest->json('data'));
        $this->assertEqualsCanonicalizing([$idA, $idB, $idC], array_merge(collect($page->json('data'))->pluck('id')->all(), collect($rest->json('data'))->pluck('id')->all()));
    }
}
