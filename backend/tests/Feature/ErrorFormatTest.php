<?php

namespace Tests\Feature;

use App\Domain\Locations\Exceptions\LocationProblem;
use App\Domain\Locations\Models\Location;
use App\Domain\Locations\Rules\SelectableLocation;
use App\Domain\Planning\Constraints\ConstraintRefusal;
use App\Domain\Planning\Constraints\ConstraintViolation;
use App\Models\User;
use Database\Seeders\DmsSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Tests\TestCase;

/** T-058: the standard error envelope of API-SPEC 4 (CR-09, NFR-009). */
class ErrorFormatTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DmsSeeder::class);
        Route::get('/api/v1/_t/conflict', fn () => throw new ConflictHttpException('Plan DP-1 is approved; only drafts are edited.'));
        Route::get('/api/v1/_t/sql', fn () => throw new QueryException('pgsql', 'select * from secret_table where password = ?', ['hunter2'], new \PDOException('SQLSTATE[42P01]: relation "secret_table" does not exist')));
        Route::get('/api/v1/_t/boom', fn () => throw new \RuntimeException('internal detail App\\Domain\\Planning\\Secret failed'));
        Route::get('/api/v1/_t/rules', function () {
            ConstraintRefusal::throw('Plan has errors', collect([
                ConstraintViolation::error('QTY_MISMATCH', 'qty differs', 'item', 'i-1', 'ITEM-1'),
                ConstraintViolation::warning('TIME_WINDOW_MISSED', 'late', 'stop'),
            ]));
        });
        Route::post('/api/v1/_t/validate', function (Request $request) {
            $request->validate([
                'name' => ['required', 'string', 'max:5'],
                'qty' => ['required', 'integer', 'min:1'],
                'location_id' => ['nullable', new SelectableLocation],
            ]);
        });
    }

    /** @return array<string, mixed> */
    private function assertEnvelope($response, int $status, string $code): array
    {
        $response->assertStatus($status);
        $body = $response->json();
        $this->assertIsArray($body['error'] ?? null, 'body has an error object');
        $this->assertSame($code, $body['error']['code']);
        $this->assertIsString($body['error']['message']);
        $this->assertNotSame('', $body['error']['message']);
        $this->assertIsArray($body['error']['details']);
        $this->assertSame($response->headers->get('X-Correlation-Id'), $body['error']['correlationId']);
        $this->assertSame(['code', 'correlationId', 'details', 'message'], collect($body['error'])->except('debug')->keys()->sort()->values()->all());

        return $body;
    }

    public function test_standard_shape(): void
    {
        $body = $this->assertEnvelope($this->getJson('/api/v1/auth/me'), 401, 'UNAUTHENTICATED');
        $this->assertSame('Sesi berakhir, silakan masuk lagi', $body['error']['message']);
        $this->assertArrayNotHasKey('message', $body, 'the 401 is no longer Laravel\'s {"message":"Unauthenticated."}');

        // A well-formed correlation id from the caller is echoed; junk is replaced.
        $response = $this->getJson('/api/v1/auth/me', ['X-Correlation-Id' => 'client-req-0001']);
        $this->assertSame('client-req-0001', $response->json('error.correlationId'));
        $response = $this->getJson('/api/v1/auth/me', ['X-Correlation-Id' => "bad id\nwith breaks"]);
        $this->assertNotSame("bad id\nwith breaks", $response->json('error.correlationId'));

        $this->assertEnvelope($this->getJson('/api/v1/does-not-exist'), 404, 'NOT_FOUND');
        $this->assertEnvelope($this->deleteJson('/api/v1/locations/'.fake()->uuid()), 405, 'METHOD_NOT_ALLOWED');
        $conflict = $this->assertEnvelope($this->getJson('/api/v1/_t/conflict'), 409, 'CONFLICT');
        $this->assertSame('Data sudah diubah orang lain, muat ulang', $conflict['error']['message']);
        $this->assertStringNotContainsString('DP-1', json_encode($conflict), 'English service text is not shown to users');

        $this->actingAs(User::where('email', 'driver@dms.local')->firstOrFail());
        $this->assertEnvelope($this->getJson('/api/v1/locations'), 403, 'FORBIDDEN');

        $rules = $this->assertEnvelope($this->getJson('/api/v1/_t/rules'), 422, 'BUSINESS_RULE_VIOLATION');
        $this->assertSame('QTY_MISMATCH', $rules['error']['details'][0]['issue']);
        $this->assertCount(1, $rules['error']['details'], 'only errors are listed as details');
        $this->assertSame(1, $rules['validation']['errors'], 'additive validation key kept');
        $this->assertSame('Plan has errors', $rules['message']);
    }

    public function test_malformed_json_is_bad_request(): void
    {
        $response = $this->call('POST', '/api/v1/auth/login', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json'], '{"email": ');
        $this->assertEnvelope($response, 400, 'BAD_REQUEST');
    }

    public function test_rate_limit_carries_retry_after(): void
    {
        Route::get('/api/v1/_t/limited', fn () => 'ok')->middleware('throttle:1,1');
        $this->getJson('/api/v1/_t/limited')->assertOk();
        $response = $this->getJson('/api/v1/_t/limited');
        $body = $this->assertEnvelope($response, 429, 'RATE_LIMITED');
        $seconds = $body['error']['details'][0]['retryAfterSeconds'];
        $this->assertGreaterThan(0, $seconds);
        $this->assertSame((string) $seconds, $response->headers->get('Retry-After'));
        $this->assertSame("Terlalu banyak percobaan, coba lagi dalam {$seconds} detik", $body['error']['message']);
    }

    public function test_no_internal_leak(): void
    {
        config(['app.debug' => false]);
        foreach (['sql', 'boom'] as $route) {
            $response = $this->getJson('/api/v1/_t/'.$route);
            $body = $this->assertEnvelope($response, 500, 'INTERNAL_ERROR');
            $this->assertSame('Terjadi gangguan, coba lagi', $body['error']['message']);
            $raw = $response->getContent();
            foreach (['select ', 'secret_table', 'hunter2', 'SQLSTATE', 'QueryException', 'RuntimeException', 'App\\\\Domain', 'Illuminate', 'trace', '.php', 'debug'] as $needle) {
                $this->assertStringNotContainsStringIgnoringCase($needle, $raw, "response must not contain {$needle}");
            }
        }

        // Developers get a debug block only with APP_DEBUG on; the envelope stays the same.
        config(['app.debug' => true]);
        $debug = $this->assertEnvelope($this->getJson('/api/v1/_t/boom'), 500, 'INTERNAL_ERROR');
        $this->assertArrayHasKey('debug', $debug['error']);
    }

    public function test_validation_issues_listed(): void
    {
        $inactive = Location::factory()->create(['is_active' => false, 'code' => 'LOC-OFF']);
        $response = $this->postJson('/api/v1/_t/validate', ['name' => 'too long name', 'qty' => 0, 'location_id' => $inactive->id]);
        $body = $this->assertEnvelope($response, 422, 'VALIDATION_FAILED');

        $issues = collect($body['error']['details'])->mapWithKeys(fn ($d) => [$d['field'] => $d['issue']]);
        $this->assertSame('max', $issues['name']);
        $this->assertSame('min', $issues['qty']);
        $this->assertSame('LOCATION_INACTIVE', $issues['location_id'], 'catalogue prefix of SelectableLocation becomes the issue');
        $detail = collect($body['error']['details'])->firstWhere('field', 'location_id');
        $this->assertSame('Lokasi LOC-OFF tidak aktif.', $detail['message'], 'prefix is not part of the message');

        $unknown = $this->postJson('/api/v1/_t/validate', ['name' => 'ok', 'qty' => 1, 'location_id' => fake()->uuid()]);
        $this->assertSame('LOCATION_NOT_FOUND', $unknown->json('error.details.0.issue'));

        $missing = $this->postJson('/api/v1/_t/validate', []);
        $this->assertSame(['name' => 'required', 'qty' => 'required'], collect($missing->json('error.details'))->mapWithKeys(fn ($d) => [$d['field'] => $d['issue']])->all());

        // One release of Laravel's own keys beside the envelope (API-SPEC 4).
        $this->assertArrayHasKey('name', $missing->json('errors'));
        $this->assertIsString($missing->json('message'));
    }

    public function test_location_problems_use_catalogue_codes(): void
    {
        Route::get('/api/v1/_t/loc/{case}', fn (string $case) => throw match ($case) {
            'restricted' => LocationProblem::createRestricted(),
            'taken' => LocationProblem::codeTaken(),
            'erp' => LocationProblem::erpCodeTaken(),
            'dup' => LocationProblem::possibleDuplicate([['id' => 'x', 'code' => 'C', 'name' => 'N', 'address' => 'A', 'isActive' => true]]),
        });

        $r = $this->assertEnvelope($this->getJson('/api/v1/_t/loc/restricted'), 403, 'LOCATION_CREATE_RESTRICTED');
        $this->assertSame('Anda hanya dapat menambah lokasi dari formulir request', $r['error']['message']);
        $t = $this->assertEnvelope($this->getJson('/api/v1/_t/loc/taken'), 422, 'LOCATION_CODE_TAKEN');
        $this->assertSame('LOCATION_CODE_TAKEN', $t['error']['details'][0]['issue']);
        $e = $this->assertEnvelope($this->getJson('/api/v1/_t/loc/erp'), 422, 'VALIDATION_FAILED');
        $this->assertSame(['erp_partner_code', 'ERP_PARTNER_CODE_TAKEN'], [$e['error']['details'][0]['field'], $e['error']['details'][0]['issue']]);
        $d = $this->assertEnvelope($this->getJson('/api/v1/_t/loc/dup'), 422, 'VALIDATION_FAILED');
        $this->assertSame('POSSIBLE_DUPLICATE', $d['error']['details'][0]['issue']);
        $this->assertSame(['x'], $d['error']['details'][0]['matchingIds']);
        $this->assertArrayHasKey('erp_partner_code', $e['errors']);
    }

    public function test_invalid_cursor_keeps_first_page(): void
    {
        // API-SPEC 2 and 4a say nothing about a bad cursor, so the behaviour stays: Laravel ignores it (T-055 follow-up).
        $this->actingAs(User::where('email', 'supervisor@dms.local')->firstOrFail());
        Location::factory()->count(3)->create();
        $plain = $this->getJson('/api/v1/locations?limit=2')->assertOk();
        $garbage = $this->getJson('/api/v1/locations?limit=2&cursor=not-a-cursor')->assertOk();
        $this->assertSame($plain->json('data.0.id'), $garbage->json('data.0.id'));
        $this->assertNotNull(DB::table('locations')->first());
    }
}
