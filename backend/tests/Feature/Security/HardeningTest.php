<?php

namespace Tests\Feature\Security;

use App\Domain\Audit\Models\AuditLog;
use App\Domain\Field\Events\Services\FieldEventProcessor;
use App\Domain\Identity\Auth\TokenIssuer;
use App\Domain\Planning\Changes\Http\StorePlanChangeRequest;
use App\Domain\Planning\Http\Requests\PlanRequest;
use App\Http\Middleware\SecurityHeaders;
use App\Support\Errors\SecurityDeniedLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Route;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route as RouteFacade;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Mockery;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\IntakeFixtures;
use Tests\TestCase;

/**
 * T-086 hardening bundle: SR-75 headers, SEC-05/ST-92 mutation throttles, SEC-06 jsonb key allow-list,
 * ST-91 mass assignment, SR-40 new audit events, SEC-10 `security.denied`.
 */
class HardeningTest extends TestCase
{
    use IntakeFixtures, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpIntake();
    }

    // ----- SR-75 headers -----

    public function test_api_responses_carry_the_baseline_headers_and_no_store(): void
    {
        $this->actingAs($this->manager)->getJson('/api/v1/auth/me')->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('Referrer-Policy', 'no-referrer')
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertHeaderMissing('Strict-Transport-Security');
    }

    public function test_error_responses_carry_the_headers_too(): void
    {
        $this->getJson('/api/v1/requests')->assertUnauthorized()->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Cache-Control', 'no-store, private');
    }

    public function test_api_responses_forbid_rendering_and_framing(): void
    {
        $this->actingAs($this->manager)->getJson('/api/v1/auth/me')->assertHeader('Content-Security-Policy', SecurityHeaders::API_CSP);
    }

    /** S5-01 / ST-48: the web server sends the ADR-0006 D1 policy for the SPA and /app/, and no location drops it. */
    public function test_the_web_server_sends_the_adr_0006_csp_everywhere(): void
    {
        $conf = file_get_contents(base_path('../deploy/gcp/nginx.conf'));
        $csp = "default-src 'self'; script-src 'self'; object-src 'none'; base-uri 'none'; form-action 'self'; img-src 'self' blob: data:; connect-src 'self'; frame-ancestors 'none'";

        $this->assertStringContainsString("add_header Content-Security-Policy \"{$csp}\" always;", $conf);
        // A location-level add_header would silently drop every server-level header for that location.
        preg_match_all('/^\s*location\b[^{]*\{[^}]*\}/m', $conf, $locations);
        $this->assertGreaterThan(5, count($locations[0]), 'nginx locations not found');
        foreach ($locations[0] as $block) {
            $this->assertStringNotContainsString('add_header', $block, "location overrides the server headers: {$block}");
        }
    }

    public function test_hsts_only_over_https_in_production(): void
    {
        $middleware = new SecurityHeaders;
        $next = fn () => new Response('ok');
        $https = Request::create('https://dms.example.test/api/v1/x');

        $this->assertFalse($middleware->handle($https, $next)->headers->has('Strict-Transport-Security'), 'not outside production');

        $this->app['env'] = 'production';
        try {
            $this->assertSame(SecurityHeaders::HSTS, $middleware->handle($https, $next)->headers->get('Strict-Transport-Security'));
            $this->assertFalse($middleware->handle(Request::create('http://dms.example.test/api/v1/x'), $next)->headers->has('Strict-Transport-Security'), 'never over http');
        } finally {
            $this->app['env'] = 'testing';
        }
    }

    // ----- SEC-05 / ST-92 -----

    public function test_every_api_mutation_route_is_throttled(): void
    {
        $missing = collect(RouteFacade::getRoutes()->getRoutes())
            ->filter(fn (Route $r) => str_starts_with($r->uri(), 'api/') && array_intersect($r->methods(), ['POST', 'PUT', 'PATCH', 'DELETE']) !== [])
            ->reject(fn (Route $r) => collect($r->gatherMiddleware())->contains(fn ($m) => is_string($m) && (str_starts_with($m, 'throttle') || str_contains($m, 'ThrottleRequests'))))
            ->map(fn (Route $r) => implode('|', $r->methods()).' '.$r->uri())
            ->values()->all();

        $this->assertSame([], $missing, "Mutation routes without a throttle (SEC-05):\n".implode("\n", $missing));
    }

    /** T086-03: unprefixed throttles count per route; one route's traffic never spends another route's budget. */
    public function test_unprefixed_throttles_do_not_share_one_counter_per_user(): void
    {
        $this->actingAs($this->manager);
        for ($i = 0; $i < 30; $i++) {
            $this->getJson('/api/v1/trips')->assertOk(); // throttle:60,1
        }
        $this->getJson('/api/v1/reports/kpis')->assertOk(); // throttle:30,1 — a shared counter would already be at 30
    }

    // ----- SEC-06 -----

    /** @return array<string, array{0: class-string, 1: string, 2: array<string, mixed>}> */
    public static function jsonShapes(): array
    {
        $line = ['request_item_id' => (string) Str::uuid(), 'qty' => 1, 'note' => 'x'];

        return [
            'plan planned_qty' => [PlanRequest::class, 'shipments.0.planned_qty.0', ['shipments' => [['planned_qty' => [$line]]]]],
            'plan crew' => [PlanRequest::class, 'trips.0.crew.0', ['trips' => [['crew' => [['crew_member_id' => (string) Str::uuid(), 'role' => 'driver', 'pay' => 1]]]]]],
            'plan stops' => [PlanRequest::class, 'trips.0.stops.0', ['trips' => [['stops' => [['role' => 'pickup', 'label' => 'A', 'script' => '<x>']]]]]],
            'change planned_qty' => [StorePlanChangeRequest::class, 'shipments.0.planned_qty.0', ['shipments' => [['planned_qty' => [$line]]]]],
            'change new trip stops' => [StorePlanChangeRequest::class, 'new_trips.0.stops.0', ['new_trips' => [['stops' => [['role' => 'pickup', 'label' => 'A', 'extra' => 1]]]]]],
        ];
    }

    /**
     * @param  class-string  $formRequest
     * @param  array<string, mixed>  $data
     */
    #[DataProvider('jsonShapes')]
    public function test_jsonb_items_refuse_unknown_keys(string $formRequest, string $path, array $data): void
    {
        $request = $formRequest::create('/', 'POST', $data);
        $request->setRouteResolver(fn () => null);
        $rules = Arr::where($request->rules(), fn ($rule, $key) => str_ends_with($path, '.0') && $key === preg_replace('/\.\d+/', '.*', $path));
        $this->assertNotEmpty($rules, "no item rule for {$path}");

        $errors = Validator::make($data, $rules)->errors();
        $this->assertTrue($errors->has($path), "{$path} accepted an unknown key");
    }

    /** S5-03: field event payloads keep only the keys their type defines, top level and per item. */
    public function test_field_event_payloads_drop_unknown_keys(): void
    {
        $stop = (string) Str::uuid();
        $this->assertSame(
            ['stop_id' => $stop, 'result' => 'partial', 'items' => [['request_item_id' => 'i1', 'actual_qty' => 2]]],
            FieldEventProcessor::storablePayload('stop.complete', ['stop_id' => $stop, 'result' => 'partial', 'html' => '<img>', 'items' => [['request_item_id' => 'i1', 'actual_qty' => 2, 'x' => 1]]]),
        );
        $this->assertSame(['stop_id' => $stop, 'kind' => 'photo', 'upload_id' => 'u'], FieldEventProcessor::storablePayload('evidence.attach', ['stop_id' => $stop, 'kind' => 'photo', 'upload_id' => 'u', 'client_upload_id' => 'c']));
        $this->assertSame([], FieldEventProcessor::storablePayload('trip.start', ['anything' => 'x']));
        $this->assertSame([], FieldEventProcessor::storablePayload('stop.arrive', 'not an array'));
    }

    // ----- ST-91 mass assignment -----

    public function test_vehicle_update_ignores_protected_fields(): void
    {
        $id = $this->actingAs($this->supervisor)->postJson('/api/v1/vehicles', [
            'plate_no' => 'B 1234 MA', 'type' => 'Truk', 'ownership' => 'own', 'capacity_weight_kg' => 1000, 'eligible_cargo' => ['general'],
        ])->assertCreated()->json('data.id');

        $this->patchJson("/api/v1/vehicles/{$id}", [
            'type' => 'Truk Box', 'status' => 'downtime', 'created_by' => $this->manager->id, 'id' => (string) Str::uuid(), 'deleted_at' => now()->toIso8601String(),
        ])->assertOk()->assertJsonPath('data.type', 'Truk Box')->assertJsonPath('data.status', 'available')->assertJsonPath('data.id', $id);
    }

    public function test_user_update_cannot_raise_privileges_through_the_body(): void
    {
        $target = $this->userWithRoles(['dist_admin']);
        $this->actingAs($this->superAdmin)->patchJson("/api/v1/admin/users/{$target->id}", [
            'name' => 'Nama Baru', 'is_primary_super_admin' => true, 'must_change_password' => false, 'roles' => ['super_admin'], 'username' => 'root',
        ])->assertOk();

        $fresh = $target->fresh();
        $this->assertSame('Nama Baru', $fresh->name);
        $this->assertFalse((bool) $fresh->is_primary_super_admin);
        $this->assertNotSame('root', $fresh->username);
        $this->assertSame(['dist_admin'], $fresh->roles()->pluck('code')->all());
    }

    // ----- SR-40 new §8.1 events -----

    public function test_logout_is_audited_without_the_token(): void
    {
        $token = TokenIssuer::issueWeb($this->manager, 'test')->plainTextToken;
        $this->withToken($token)->postJson('/api/v1/auth/logout')->assertOk();

        $row = AuditLog::query()->where('action', 'auth.logout')->sole();
        $this->assertSame($this->manager->id, $row->actor_user_id);
        $this->assertStringNotContainsString(explode('|', $token)[1], json_encode($row->after));
    }

    // ----- SEC-10 security.denied -----

    public function test_a_refusal_is_logged_as_security_denied_and_rate_limited(): void
    {
        $channel = Mockery::mock();
        $channel->shouldReceive('warning')->times(SecurityDeniedLog::PER_MINUTE)->withArgs(fn ($msg, $ctx) => $msg === 'security.denied'
            && $ctx['code'] === 'FORBIDDEN' && $ctx['actor_id'] === $this->supervisor->id && $ctx['route'] === 'api/v1/admin/users' && ! isset($ctx['token']));
        Log::shouldReceive('channel')->with('security')->andReturn($channel);
        Log::shouldReceive('shareContext')->andReturnNull();

        for ($i = 0; $i < SecurityDeniedLog::PER_MINUTE + 3; $i++) {
            $this->actingAs($this->supervisor)->getJson('/api/v1/admin/users')->assertForbidden();
        }
    }

    public function test_the_forced_password_change_is_not_a_security_event(): void
    {
        Log::spy();

        $user = $this->userWithRoles(['manager']);
        $user->forceFill(['must_change_password' => true])->save();
        $this->actingAs($user)->getJson('/api/v1/requests')->assertForbidden()->assertJsonPath('error.code', 'PASSWORD_CHANGE_REQUIRED');

        Log::shouldNotHaveReceived('channel', ['security']);
    }
}
