<?php

namespace Tests\Feature\Rbac;

use App\Domain\Identity\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * T-050 route matrix (SR-65, ST-01, ST-03, ST-04; APR-0009 Impact "RBAC matrix over every route").
 *
 * 1. Coverage: every registered route has a row in RbacMatrix, every row names a registered route, and each row's
 *    kind agrees with the route's middleware. A route added without a row fails with the line to add.
 * 2. Status per principal: the six roles, the seven retired roles, deactivated users and anonymous callers call every
 *    route (groups other than `planning`; PlanningRbacMatrixTest runs those with exact success statuses):
 *    allowed roles reach the action, everyone else 403, anonymous 401.
 * 3. Object scope: an unknown id on a bound route is 404 for an allowed caller, never 403 or 500.
 *
 * CODE VERSUS PLAN FINDINGS (documented, production code untouched; each row is markTestIncomplete until fixed):
 *  G-01 decide / emergency-approve still served instead of 410 ENDPOINT_RETIRED (T-056).
 *  G-02 GET /request-types has no permission check; the plan allows super_admin and dist_admin only (T-056).
 *  G-03 dist_admin may cancel any own non-terminal request; the plan says own draft only (T-056).
 *  G-07 attachment download is a 500 for every role (TypeError: return type Response, StreamedResponse returned).
 *  G-05, G-06 are asserted in TokenAbilityMatrixTest.
 * See RbacMatrix::GAPS for the full text.
 */
class RouteRbacMatrixTest extends TestCase
{
    use RefreshDatabase;
    use RunsRbacMatrix;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpPrincipals();
    }

    public function test_every_route_has_a_matrix_row(): void
    {
        $registered = array_keys($this->registeredRouteKeys());
        $known = [...array_keys(RbacMatrix::routes()), ...array_keys(RbacMatrix::IGNORED_ROUTES)];

        $missing = array_values(array_diff($registered, $known, array_keys(RbacMatrix::pending())));
        $this->assertSame([], $missing, 'Routes without an RBAC matrix row: '.implode(', ', $missing)
            ."\nAdd one row per route to backend/tests/Feature/Rbac/RbacMatrix.php::routes() in the same change as the route "
            .'(permission code from SECURITY-PLAN 5.1, allowed roles, kind). A route nobody may call still needs a row.');
    }

    public function test_no_matrix_row_names_a_route_that_does_not_exist(): void
    {
        $registered = array_keys($this->registeredRouteKeys());
        $stale = array_values(array_diff(array_keys(RbacMatrix::routes()), $registered));
        $this->assertSame([], $stale, 'Matrix rows for routes that are gone (remove the row): '.implode(', ', $stale));
    }

    public function test_a_pending_row_is_promoted_as_soon_as_its_route_exists(): void
    {
        $registered = array_keys($this->registeredRouteKeys());
        $arrived = array_values(array_intersect(array_keys(RbacMatrix::pending()), $registered));
        $this->assertSame([], $arrived, 'Routes in RbacMatrix::pending() now exist: move each into routes() as an enforced row (with its fixtures and the 403/404 expectations noted there): '.implode(', ', $arrived));
    }

    public function test_row_kind_agrees_with_the_route_middleware(): void
    {
        $wrong = [];
        foreach (RbacMatrix::routes() as $key => $row) {
            $middleware = $this->registeredRouteKeys()[$key]->gatherMiddleware();
            $auth = in_array('auth:sanctum', $middleware, true);
            $web = in_array('abilities:web', $middleware, true);
            $ok = match ($row['kind']) {
                'public' => ! $auth && ! $web,
                'auth_any' => $auth && ! $web,
                'office_any', 'office' => $auth && $web,
                default => false,
            };
            if (! $ok) {
                $wrong[] = "{$key} is kind {$row['kind']} but has auth:sanctum=".var_export($auth, true).' abilities:web='.var_export($web, true);
            }
            $this->assertContains($row['group'], ['office', 'planning'], "{$key}: unknown group");
            $this->assertNotSame([], $row['cases'], "{$key}: a row needs at least one case");
        }
        $this->assertSame([], $wrong, implode("\n", $wrong));
    }

    public function test_known_gaps_are_all_registered_and_used(): void
    {
        $used = [];
        foreach (RbacMatrix::routes() as $row) {
            foreach ($row['cases'] as $case) {
                if ($case['gap'] !== null) {
                    $this->assertArrayHasKey($case['gap'], RbacMatrix::GAPS);
                    $used[$case['gap']] = true;
                }
            }
        }
        $this->assertSame([], array_values(array_diff(array_keys(RbacMatrix::GAPS), array_keys($used), RbacMatrix::GAPS_OUTSIDE_ROWS)), 'RbacMatrix::GAPS entries no row refers to');
    }

    /** @return array<string, array{0: string, 1: int}> */
    public static function cases(): array
    {
        $out = [];
        foreach (RbacMatrix::routes() as $key => $row) {
            if ($row['group'] !== 'office') {
                continue;
            }
            foreach ($row['cases'] as $i => $case) {
                $out["{$key} [{$case['label']}]"] = [$key, $i];
            }
        }

        return $out;
    }

    #[DataProvider('cases')]
    public function test_every_principal_gets_the_documented_status(string $key, int $caseIndex): void
    {
        $row = RbacMatrix::routes()[$key];
        $case = $row['cases'][$caseIndex];

        $this->assertMatrixCase($this->runCase($key, $row['kind'], $case), $case['gap']);
    }

    public function test_unknown_id_is_404_for_an_allowed_caller(): void
    {
        $checked = 0;
        foreach (RbacMatrix::routes() as $key => $row) {
            if (! str_contains($key, '{') || $row['kind'] !== 'office') {
                continue;
            }
            [$method, $path] = explode(' ', $key, 2);
            $uri = preg_replace_callback('/\{(\w+)\}/', fn () => (string) Str::uuid(), $path);
            $status = $this->callAs(Role::SUPER_ADMIN, $method, $uri)->getStatusCode();
            $this->assertSame(404, $status, "{$key} with an unknown id answered {$status}, expected 404");
            $checked++;
        }
        $this->assertGreaterThan(20, $checked);
    }
}
