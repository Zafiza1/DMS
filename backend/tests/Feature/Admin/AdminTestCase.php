<?php

namespace Tests\Feature\Admin;

use App\Domain\Identity\Models\Role;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Shared helpers for the T-053 role administration tests. Users come from the factory; roles from RbacSeeder. */
abstract class AdminTestCase extends TestCase
{
    use RefreshDatabase;

    /** Four-eyes on privileged user administration (`admin.four_eyes`, off by default since APR-0018). */
    protected bool $fourEyes = false;

    protected function setUp(): void
    {
        parent::setUp();
        config(['admin.four_eyes' => $this->fourEyes]);
        $this->seed(RbacSeeder::class);
    }

    protected function userWith(string ...$roles): User
    {
        $user = User::factory()->create();
        foreach ($roles as $code) {
            $user->roles()->attach(Role::where('code', $code)->firstOrFail()->id);
        }

        return $user;
    }

    /** Two of each privileged role. */
    protected function withTwoOfEach(): array
    {
        return [
            'sa' => [$this->userWith(Role::SUPER_ADMIN), $this->userWith(Role::SUPER_ADMIN)],
            'mg' => [$this->userWith(Role::MANAGER), $this->userWith(Role::MANAGER)],
        ];
    }

    protected function as(User $user): static
    {
        $this->app['auth']->forgetGuards();

        return $this->actingAs($user);
    }

    /** @return list<string> */
    protected function codes(User $user): array
    {
        return $user->roles()->pluck('roles.code')->sort()->values()->all();
    }

    protected function closeSetupMode(): void
    {
        $signer = User::factory()->create(); // role-less: closing must not change any head-count
        DB::table('setup_mode_closures')->insert([
            'id' => 1, 'closed_at' => now(), 'manager_signoff_id' => $signer->id, 'super_admin_signoff_id' => $signer->id,
            'super_admin_count' => 2, 'manager_count' => 2,
        ]);
    }
}
