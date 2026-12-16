<?php

namespace Tests\Feature\Rbac;

use App\Domain\Fleet\Models\CrewMember;
use App\Domain\Identity\Auth\TokenIssuer;
use App\Domain\Identity\Models\Role;
use App\Models\User;
use Database\Seeders\DmsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\LegacyGrants;
use Tests\TestCase;

/**
 * T-050 ability matrix for the `/field/*` routes (T-073; the rows were `pending` before). Each field route: the listed
 * field roles reach it with a `field` token and the bound X-Device-Id; every web role with a `web` token is 403
 * (`abilities:field`); anonymous, a wrong device id and a deactivated user are 401 `SESSION_EXPIRED`.
 */
class FieldRouteRbacMatrixTest extends TestCase
{
    use RefreshDatabase;

    private const DEVICE = '3f2b8c1e-5d4a-4e7b-9c10-2a6f8e1d9b01';

    /** @return array<string, array{0: string}> */
    public static function routes(): array
    {
        return array_map(fn ($k) => [$k], array_combine(array_keys(RbacMatrix::fieldRoutes()), array_keys(RbacMatrix::fieldRoutes())));
    }

    #[DataProvider('routes')]
    public function test_field_route_per_principal(string $key): void
    {
        $this->seed(DmsSeeder::class);
        [$method, $path] = explode(' ', $key, 2);
        $uri = '/api/v1'.preg_replace_callback('/\{\w+\}/', fn () => (string) Str::uuid(), $path);
        $allowedRoles = RbacMatrix::fieldRoutes()[$key]['roles'];

        foreach ([Role::DRIVER, Role::HELPER, Role::SUPER_ADMIN, Role::MANAGER, Role::SUPERVISOR, Role::DIST_ADMIN] as $role) {
            $user = $this->user($role);
            if (in_array($role, Role::FIELD, true)) {
                CrewMember::factory()->create(['user_id' => $user->id, 'is_active' => true]);
            }
            $web = TokenIssuer::issueWeb($user)->plainTextToken;
            $this->assertSame(403, $this->hit($method, $uri, $web, self::DEVICE)->getStatusCode(), "{$key}: web token of {$role} must be 403");

            $field = TokenIssuer::issueField($user, 'matrix');
            $field->accessToken->forceFill(['device_id' => self::DEVICE])->save();
            $status = $this->hit($method, $uri, $field->plainTextToken, self::DEVICE)->getStatusCode();
            if (in_array($role, $allowedRoles, true)) {
                $this->assertContains($status, [200, 201, 204, 422, ...(RbacMatrix::fieldRoutes()[$key]['reach'] ?? [])], "{$key}: field token of {$role} must reach the action, got {$status}");
            } else {
                // A user who is not a Driver or Helper with an active crew record has no field session (T-073 review F2).
                $this->assertSame(401, $status, "{$key}: {$role} is not eligible for the field app, got {$status}");
            }
            $this->assertSame(401, $this->hit($method, $uri, $field->plainTextToken, (string) Str::uuid())->getStatusCode(), "{$key}: wrong device is 401");
            $this->assertSame(401, $this->hit($method, $uri, $field->plainTextToken, null)->getStatusCode(), "{$key}: no device header is 401");
        }

        $this->assertSame(401, $this->hit($method, $uri, null, self::DEVICE)->getStatusCode(), "{$key}: anonymous is 401");

        $inactive = $this->user(Role::DRIVER, false);
        $token = TokenIssuer::issueField($inactive, 'matrix');
        $token->accessToken->forceFill(['device_id' => self::DEVICE])->save();
        $this->assertSame(401, $this->hit($method, $uri, $token->plainTextToken, self::DEVICE)->getStatusCode(), "{$key}: deactivated user is 401");
    }

    private function user(string $role, bool $active = true): User
    {
        $user = User::factory()->create(['is_active' => $active]);
        LegacyGrants::attach($user, Role::where('code', $role)->firstOrFail());

        return $user;
    }

    private function hit(string $method, string $uri, ?string $token, ?string $device): TestResponse
    {
        $this->app['auth']->forgetGuards();
        $headers = array_filter(['Authorization' => $token ? 'Bearer '.$token : null, 'X-Device-Id' => $device]);

        return $this->json($method, $uri, [], $headers);
    }
}
