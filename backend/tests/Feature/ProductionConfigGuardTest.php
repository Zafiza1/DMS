<?php

namespace Tests\Feature;

use App\Providers\AppServiceProvider;
use RuntimeException;
use Tests\TestCase;

/** S3 security review F3 (RC-3): the application refuses to boot with APP_ENV=production and APP_DEBUG=true. */
class ProductionConfigGuardTest extends TestCase
{
    public function test_production_with_debug_on_refuses_to_boot(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('APP_DEBUG must be false when APP_ENV=production');

        AppServiceProvider::refuseDebugInProduction(isProduction: true, debug: true);
    }

    public function test_the_provider_boot_applies_the_guard(): void
    {
        $this->app->detectEnvironment(fn () => 'production');
        config(['app.debug' => true]);

        try {
            (new AppServiceProvider($this->app))->boot();
            $this->fail('boot() accepted production with debug on');
        } catch (RuntimeException $e) {
            $this->assertSame('APP_DEBUG must be false when APP_ENV=production', $e->getMessage());
        } finally {
            $this->app->detectEnvironment(fn () => 'testing');
        }
    }

    public function test_production_without_debug_and_other_environments_boot(): void
    {
        AppServiceProvider::refuseDebugInProduction(isProduction: true, debug: false);
        AppServiceProvider::refuseDebugInProduction(isProduction: false, debug: true);

        $this->addToAssertionCount(2);
    }
}
