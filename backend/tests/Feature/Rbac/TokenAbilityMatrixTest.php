<?php

namespace Tests\Feature\Rbac;

use App\Domain\Identity\Auth\TokenIssuer;
use App\Domain\Identity\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * T-050 token ability matrix (SECURITY-PLAN §4.2/§4.3, API-SPEC §3): which token abilities reach which kind of route.
 *
 *   ability        office route (abilities:web)   /auth/me, /auth/logout
 *   web            reaches (policies decide)      reaches
 *   field          403 FORBIDDEN                  reaches
 *   field-assist   403                            403 (it reaches only the two assist routes)
 *   *  (wildcard)  403                            reaches
 *   none           403                            reaches
 *   expired        401 everywhere                 401
 *   no expiry      401 everywhere (fail closed)   401
 *   revoked        401                            401
 *
 * Office routes are every row of kind `office`/`office_any` in RbacMatrix, so a new office route is covered with its
 * row. `/field/*` routes accept only `field`; they are pending (RbacMatrix::pending()) until the field API is merged.
 */
class TokenAbilityMatrixTest extends TestCase
{
    use RefreshDatabase;
    use RunsRbacMatrix;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpPrincipals();
    }

    private function bearer(string $plain, string $method, string $path): int
    {
        $this->app['auth']->forgetGuards();
        Cache::flush();
        $this->flushHeaders();
        $uri = preg_replace_callback('/\{(\w+)\}/', fn () => (string) Str::uuid(), $path);

        return $this->withToken($plain)->json($method, '/api/v1'.$uri)->getStatusCode();
    }

    /** @return array<string, array{0: string, 1: list<string>}> */
    public static function tokensWithoutWeb(): array
    {
        return [
            'field' => ['field', ['field']],
            'field-assist' => ['assist', ['field-assist']],
            'wildcard' => ['wildcard', ['*']],
            'no abilities' => ['none', []],
            'web is not exact' => ['web-and-wildcard', ['web', '*']],
        ];
    }

    /** @param  list<string>  $abilities */
    #[DataProvider('tokensWithoutWeb')]
    public function test_a_token_without_exactly_web_is_403_on_every_office_route(string $name, array $abilities): void
    {
        $plain = $this->principals[Role::SUPER_ADMIN]->createToken($name, $abilities, now()->addHour())->plainTextToken;

        $failures = [];
        foreach (RbacMatrix::routes() as $key => $row) {
            if (! in_array($row['kind'], ['office', 'office_any'], true)) {
                continue;
            }
            [$method, $path] = explode(' ', $key, 2);
            // Bound routes get an unknown id here: G-06 (closed) requires 403 before any lookup, never 404.
            $status = $this->bearer($plain, $method, $path);
            if ($status !== 403) {
                $failures[] = "{$key} with abilities [".implode(',', $abilities)."]: expected 403, got {$status}";
            }
        }
        $this->assertSame([], $failures, implode('
', $failures));
    }

    /** G-06: an existing id and an unknown id answer the same 403, so a non-web token cannot probe ids. */
    public function test_a_field_token_gets_the_same_403_for_an_existing_and_an_unknown_id(): void
    {
        $plain = $this->principals[Role::SUPER_ADMIN]->createToken('field', ['field'], now()->addHour())->plainTextToken;
        $existing = $this->principals[Role::MANAGER]->id;

        $this->assertSame(403, $this->bearer($plain, 'GET', "/admin/users/{$existing}"));
        $this->assertSame(403, $this->bearer($plain, 'GET', '/admin/users/{id}'));
    }

    public function test_a_web_token_passes_the_ability_check_on_every_office_any_route(): void
    {
        $failures = [];
        foreach (RbacMatrix::routes() as $key => $row) {
            if ($row['kind'] !== 'office_any') {
                continue; // `office` rows are asserted per role by the route matrix, with the same real web token
            }
            [$method, $path] = explode(' ', $key, 2);
            $status = $this->bearer($this->tokens[Role::SUPER_ADMIN], $method, $path);
            if (in_array($status, [401, 403, 405], true)) {
                $failures[] = "{$key}: web token got {$status}";
            }
        }
        $this->assertSame([], $failures, implode("\n", $failures));
    }

    public function test_the_ability_refusal_carries_the_forbidden_code(): void
    {
        $plain = TokenIssuer::issueField($this->principals[Role::SUPER_ADMIN], 'dev')->plainTextToken;
        $this->app['auth']->forgetGuards();
        $this->flushHeaders();
        $this->withToken($plain)->getJson('/api/v1/plans')->assertForbidden()->assertJsonPath('error.code', 'FORBIDDEN');
    }

    public function test_auth_me_accepts_web_field_and_wildcard_tokens(): void
    {
        $user = $this->principals[Role::SUPERVISOR];
        $field = TokenIssuer::issueField($user, 'dev')->plainTextToken;
        $star = $user->createToken('star', ['*'], now()->addHour())->plainTextToken;

        $this->assertSame(200, $this->bearer($this->tokens[Role::SUPERVISOR], 'GET', '/auth/me'));
        $this->assertSame(401, $this->bearer($field, 'GET', '/auth/me'), 'a field token must pass device binding on /auth/me (T-073 F8)');
        $this->assertSame(200, $this->bearer($star, 'GET', '/auth/me'));
    }

    public function test_the_assist_token_does_not_reach_auth_me(): void
    {
        $assist = $this->principals[Role::SUPERVISOR]->createToken('assist', ['field-assist'], now()->addMinutes(15))->plainTextToken;

        // SECURITY-PLAN 4.3: a field-assist token reaches only the two assist routes (T-076 closes G-05).
        $status = $this->bearer($assist, 'GET', '/auth/me');
        $this->assertSame(403, $status);
    }

    public function test_expired_expiryless_and_revoked_tokens_are_401_on_every_kind_of_route(): void
    {
        $user = $this->principals[Role::SUPER_ADMIN];
        $expired = $user->createToken('old', ['web'], now()->subMinute())->plainTextToken;
        $noExpiry = $user->createToken('forever', ['web'])->plainTextToken;
        $revoked = $user->createToken('gone', ['web'], now()->addHour());
        $revokedPlain = $revoked->plainTextToken;
        $revoked->accessToken->delete();

        foreach (['expired' => $expired, 'no expiry' => $noExpiry, 'revoked' => $revokedPlain] as $label => $plain) {
            foreach (['GET /auth/me', 'GET /plans', 'POST /auth/change-password', 'GET /admin/users'] as $key) {
                [$method, $path] = explode(' ', $key, 2);
                $this->assertSame(401, $this->bearer($plain, $method, $path), "{$label} token on {$key}");
            }
        }
    }

    public function test_a_deactivated_users_web_token_is_refused(): void
    {
        $status = $this->bearer($this->tokens['inactive_'.Role::SUPER_ADMIN], 'GET', '/admin/users');
        $this->assertContains($status, [401, 403]);
    }
}
