<?php

namespace Tests\Feature\Rbac;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * T-090 gap register for SECURITY-PLAN 5.1 routes that are in the plan but not built (RbacMatrix::pending()).
 * Deny by absence holds meanwhile (nothing is served, so nothing can be reached by a wrong role). This test stays
 * incomplete, with the finding id, until the last of them is registered; RouteRbacMatrixTest then forces promotion
 * of each row into the enforced matrix. It fails if a pending route is registered but this list was not emptied.
 */
class PendingRouteGapsTest extends TestCase
{
    use RefreshDatabase;

    public function test_f_090_01_planned_routes_that_do_not_exist_yet(): void
    {
        $registered = [];
        foreach (Route::getRoutes() as $route) {
            foreach ($route->methods() as $method) {
                $registered[] = $method.' /'.preg_replace('#^api/v1/?#', '', preg_replace('/\{\w+\}/', '{}', $route->uri()));
            }
        }

        $absent = [];
        foreach (array_keys(RbacMatrix::pending()) as $key) {
            if (! in_array(preg_replace('/\{\w+\}/', '{}', $key), $registered, true)) {
                $absent[] = $key;
            }
        }

        $this->assertSame([], array_values(array_diff(array_keys(RbacMatrix::pending()), $absent)), 'A pending route now exists: promote its row (RouteRbacMatrixTest names it).');
        if ($absent !== []) {
            $this->markTestIncomplete('F-090-01: SECURITY-PLAN 5.1 routes not built, no RBAC row enforced yet: '.implode('; ', $absent));
        }
    }
}
