<?php

namespace Tests\Feature\Erp;

use App\Domain\Identity\Models\Role;
use App\Domain\Integrations\Erp\ErpAdapterResolver;
use App\Domain\Integrations\Erp\Security\ErpMockGuard;
use App\Models\User;
use App\Support\Errors\ApiProblem;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** T-071, ADR-0005 D9 and T-070 review F6: the mock driver is refused in production (fail closed). */
class ErpMockGuardTest extends TestCase
{
    use RefreshDatabase;

    private function production(array $erp = []): void
    {
        $this->app['env'] = 'production';
        config(array_merge(['erp.driver' => 'mock', 'erp.allow_mock_in_production' => false], $erp));
    }

    public function test_mock_in_production_is_refused_with_403(): void
    {
        $this->seed(RbacSeeder::class);
        $user = User::factory()->create();
        $user->roles()->attach(Role::where('code', Role::SUPER_ADMIN)->firstOrFail()->id);
        $this->production();

        $this->actingAs($user)->postJson('/api/v1/integrations/erp/connection/test')
            ->assertForbidden()->assertJsonPath('error.code', 'ERP_MOCK_IN_PRODUCTION');
    }

    public function test_the_resolver_refuses_the_mock_too_and_an_unset_driver_counts_as_mock(): void
    {
        $this->production();
        $this->assertTrue(ErpMockGuard::violated());
        $this->expectException(ApiProblem::class);
        $this->expectExceptionMessage('Mode contoh (mock) tidak diizinkan di produksi');

        app(ErpAdapterResolver::class)->make('ERP-A');
    }

    public function test_the_explicit_demo_switch_and_other_environments_allow_it(): void
    {
        $this->production(['erp.allow_mock_in_production' => true]);
        $this->assertFalse(ErpMockGuard::violated());
        $this->assertNotNull(app(ErpAdapterResolver::class)->make('ERP-A'));

        foreach (['local', 'testing', 'staging'] as $env) {
            $this->app['env'] = $env;
            config(['erp.allow_mock_in_production' => false]);
            $this->assertFalse(ErpMockGuard::violated(), $env);
        }
    }

    public function test_only_a_literal_true_opens_the_switch_and_the_default_is_closed(): void
    {
        $this->assertFalse(config('erp.allow_mock_in_production'));
        $this->production(['erp.allow_mock_in_production' => 'yes']);
        $this->assertTrue(ErpMockGuard::violated());
    }
}
