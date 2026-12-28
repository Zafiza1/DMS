<?php

namespace Tests\Feature\Admin;

use App\Domain\Field\Assist\Http\Middleware\EnforceAssistToken;
use App\Domain\Identity\Auth\TokenIssuer;
use App\Domain\Identity\Models\Role;
use App\Domain\Integrations\Erp\DeliveryStatus\RequireErpStatusKey;
use Illuminate\Support\Facades\Route;

/** T-053 (deferred from T-051): role change revokes tokens; `abilities:web` on every office route. */
class RoleRemovedTokenTest extends AdminTestCase
{
    private function bearer(string $token): static
    {
        $this->app['auth']->forgetGuards();

        return $this->withHeader('Authorization', 'Bearer '.$token);
    }

    public function test_removing_a_role_revokes_tokens_and_the_old_token_is_401(): void
    {
        $sa = $this->userWith(Role::SUPER_ADMIN);
        $target = $this->userWith(Role::SUPERVISOR);
        $token = TokenIssuer::issueWeb($target)->plainTextToken;
        $this->bearer($token)->getJson('/api/v1/auth/me')->assertOk();

        $this->as($sa)->postJson("/api/v1/admin/users/{$target->id}/roles", ['add' => ['dist_admin'], 'remove' => ['supervisor'], 'reason' => 'alasan ok'])->assertOk();
        $this->assertSame(0, $target->tokens()->count());
        $this->bearer($token)->getJson('/api/v1/auth/me')->assertUnauthorized();
    }

    public function test_field_and_wildcard_tokens_get_403_on_office_routes(): void
    {
        $sa = $this->userWith(Role::SUPER_ADMIN);
        $field = TokenIssuer::issueField($sa, 'dev')->plainTextToken;
        $star = $sa->createToken('x', ['*'], now()->addHour())->plainTextToken;
        $web = TokenIssuer::issueWeb($sa)->plainTextToken;

        foreach (['/api/v1/admin/users', '/api/v1/admin/roles', '/api/v1/locations', '/api/v1/requests', '/api/v1/vehicles', '/api/v1/plans', '/api/v1/request-types'] as $path) {
            $this->bearer($field)->getJson($path)->assertForbidden()->assertJsonPath('error.code', 'FORBIDDEN');
            $this->bearer($star)->getJson($path)->assertForbidden();
        }
        $this->bearer($web)->getJson('/api/v1/admin/users')->assertOk();
        // /auth/me stays open to a field token only through device binding (T-073 review F8): no device, no answer.
        $this->bearer($field)->getJson('/api/v1/auth/me')->assertUnauthorized();
        $this->bearer($web)->getJson('/api/v1/auth/me')->assertOk();
    }

    public function test_every_authenticated_office_route_carries_abilities_web(): void
    {
        $missing = [];
        foreach (Route::getRoutes() as $route) {
            $uri = $route->uri();
            if (! str_starts_with($uri, 'api/v1/') || in_array($uri, ['api/v1/auth/login', 'api/v1/auth/logout', 'api/v1/auth/me'], true)) {
                continue;
            }
            // Read by the ERP with its own key and no user (owner decision 2026-12-28): the key check is what must be there.
            if ($uri === 'api/v1/erp/delivery-status') {
                $this->assertContains(RequireErpStatusKey::class, $route->gatherMiddleware());

                continue;
            }
            if ($uri === 'api/v1/auth/field-login') {
                continue; // public (T-073)
            }
            if ($uri === 'api/v1/auth/field-assist') {
                continue; // public: the Supervisor's own credentials are in the body (T-076, SECURITY-PLAN 4.6)
            }
            if (str_starts_with($uri, 'api/v1/field/assist/')) {
                // SECURITY-PLAN 4.2/4.6: `field-assist` reaches only its two routes, so these take exactly that ability (not `field`).
                $mw = $route->gatherMiddleware();
                if (! in_array('abilities:field-assist', $mw, true) || ! in_array(EnforceAssistToken::class, $mw, true)) {
                    $missing[] = $route->methods()[0].' '.$uri;
                }

                continue;
            }
            $required = str_starts_with($uri, 'api/v1/field/') ? 'abilities:field' : 'abilities:web'; // T-073: field routes take exactly `field`
            if (! in_array($required, $route->gatherMiddleware(), true)) {
                $missing[] = $route->methods()[0].' '.$uri;
            }
        }
        $this->assertSame([], $missing, 'office routes without abilities:web (T-050 route matrix asserts this too)');
    }
}
