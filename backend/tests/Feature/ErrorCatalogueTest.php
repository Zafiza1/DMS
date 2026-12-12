<?php

namespace Tests\Feature;

use App\Domain\Locations\Rules\SelectableLocation;
use App\Domain\Planning\Constraints\ConstraintRefusal;
use App\Domain\Planning\Constraints\ViolationCode;
use App\Models\User;
use App\Support\Errors\ApiProblem;
use App\Support\Errors\ErrorCatalogue;
use Database\Seeders\DmsSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use LogicException;
use ReflectionClass;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Tests\TestCase;

/**
 * T-058, NFR-011: API-SPEC 4a is enforced by tests.
 *
 * How "raised" is derived (no global state, order independent):
 *  - emitted by the app: constants of `ViolationCode` and `SelectableLocation`, every literal passed to
 *    `ApiProblem::of('X')`, `ErrorCatalogue::message('X')`, `new self|static|...Problem(status, 'X', ...)` found by
 *    scanning `app/`, plus every code seen in a real HTTP response of `httpCases()` below. `ApiProblem` itself
 *    refuses a code outside the catalogue at construction, so a thrown code cannot bypass the check at run time.
 *  - raised by a test: the generic and specific codes of `httpCases()` are driven through the HTTP stack here;
 *    every other emittable code must appear as a literal or as `ViolationCode::NAME` in another test file.
 *  - `pending`: codes with an `owner` task in `ErrorCatalogue`; no code path may emit them yet (the owner flips
 *    the entry to null when it starts emitting, and then this test demands a raising test). T-090 closes the list.
 */
class ErrorCatalogueTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DmsSeeder::class);
    }

    /** @return array<string, callable(): string> code => request that returns the `error.code` actually answered */
    private function httpCases(): array
    {
        Route::get('/api/v1/_c/conflict', fn () => throw new ConflictHttpException('x'));
        Route::get('/api/v1/_c/boom', fn () => throw new \RuntimeException('x'));
        Route::get('/api/v1/_c/sql', fn () => throw new QueryException('pgsql', 'select 1', [], new \PDOException('x')));
        Route::get('/api/v1/_c/rules', fn () => ConstraintRefusal::throw('x', collect()));
        Route::get('/api/v1/_c/limited', fn () => 'ok')->middleware('throttle:1,1');
        Route::post('/api/v1/_c/validate', fn (Request $r) => $r->validate(['a' => 'required']));
        $code = fn ($response) => (string) $response->json('error.code');

        return [
            'BAD_REQUEST' => fn () => $code($this->call('POST', '/api/v1/auth/login', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json'], '{')),
            'UNAUTHENTICATED' => fn () => $code($this->getJson('/api/v1/auth/me')),
            'FORBIDDEN' => fn () => $code($this->actingAs(User::where('email', 'driver@dms.local')->firstOrFail())->getJson('/api/v1/locations')),
            'NOT_FOUND' => fn () => $code($this->getJson('/api/v1/nowhere')),
            'METHOD_NOT_ALLOWED' => fn () => $code($this->deleteJson('/api/v1/locations/'.fake()->uuid())),
            'CONFLICT' => fn () => $code($this->getJson('/api/v1/_c/conflict')),
            'VALIDATION_FAILED' => fn () => $code($this->postJson('/api/v1/_c/validate', [])),
            'BUSINESS_RULE_VIOLATION' => fn () => $code($this->getJson('/api/v1/_c/rules')),
            'RATE_LIMITED' => function () use ($code) {
                $this->getJson('/api/v1/_c/limited');

                return $code($this->getJson('/api/v1/_c/limited'));
            },
            'INTERNAL_ERROR' => fn () => $code($this->getJson('/api/v1/_c/sql')),
        ];
    }

    /** @return list<string> */
    private function files(string $dir): array
    {
        $found = [];
        $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(base_path($dir), \FilesystemIterator::SKIP_DOTS));
        foreach ($it as $file) {
            if ($file->getExtension() === 'php') {
                $found[] = $file->getPathname();
            }
        }

        return $found;
    }

    /** @return array<string, list<string>> code => files in `app/` that name it as an emitted code */
    private function codesNamedInApp(): array
    {
        $patterns = [
            '/\b(?:ApiProblem|[A-Za-z]+Problem|self|static)::of\(\s*\'([A-Z][A-Z0-9_]+)\'/',
            '/ErrorCatalogue::message\(\s*\'([A-Z][A-Z0-9_]+)\'/',
            '/new (?:self|static|[A-Za-z]*Problem)\(\s*\d+,\s*\'([A-Z][A-Z0-9_]+)\'/',
        ];
        $found = [];
        foreach ($this->files('app') as $file) {
            $source = (string) preg_replace('~/\*.*?\*/~s', '', (string) file_get_contents($file)); // docblocks quote examples
            foreach ($patterns as $pattern) {
                preg_match_all($pattern, $source, $m);
                foreach ($m[1] as $code) {
                    $found[$code][] = basename($file);
                }
            }
        }

        return $found;
    }

    /** @return list<string> */
    private function constantCodes(string $class): array
    {
        return array_values(array_filter(
            (new ReflectionClass($class))->getConstants(),
            fn ($value) => is_string($value) && preg_match('/^[A-Z][A-Z0-9_]+$/', $value) === 1,
        ));
    }

    public function test_catalogue_is_well_formed(): void
    {
        $messages = require base_path('lang/id/errors.php');
        $kinds = [ErrorCatalogue::HTTP, ErrorCatalogue::WARNING, ErrorCatalogue::VIOLATION, ErrorCatalogue::EVENT, ErrorCatalogue::RUN_ITEM, ErrorCatalogue::ISSUE, ErrorCatalogue::CLIENT, ErrorCatalogue::REMOVED, ErrorCatalogue::LEGACY];
        foreach (ErrorCatalogue::entries() as $code => $entry) {
            $this->assertMatchesRegularExpression('/^[A-Z][A-Z0-9_]+$/', $code);
            $this->assertContains($entry['kind'], $kinds, $code);
            $this->assertTrue($entry['owner'] === null || preg_match('/^T-\d{3}$/', $entry['owner']) === 1, "{$code}: owner is a task id");
            if ($entry['kind'] === ErrorCatalogue::HTTP) {
                $this->assertNotNull($entry['status'], "{$code}: an HTTP code has a status");
                $this->assertArrayHasKey($code, $messages, "{$code}: Indonesian message in lang/id/errors.php");
            }
            if ($entry['kind'] === ErrorCatalogue::LEGACY) {
                $this->assertMatchesRegularExpression('/^T-\d{3}$/', $entry['retiredBy'] ?? '', "{$code}: names the task that retires it");
            }
        }
        foreach (array_keys($messages) as $code) {
            $this->assertTrue(ErrorCatalogue::has($code), "{$code} has a text but is not in the catalogue");
            $this->assertNotSame('', $messages[$code]);
        }
        $this->assertSame('Lokasi LOC-1 tidak aktif', ErrorCatalogue::message('LOCATION_INACTIVE', ['code' => 'LOC-1']));
    }

    public function test_unknown_code_is_refused_where_it_is_thrown(): void
    {
        $this->expectException(LogicException::class);
        ApiProblem::of('NOT_A_CATALOGUE_CODE');
    }

    public function test_every_catalogue_code_is_raised_by_a_test(): void
    {
        $seen = [];
        foreach ($this->httpCases() as $expected => $case) {
            $actual = $case();
            $this->assertSame($expected, $actual, "the HTTP case for {$expected} answered {$actual}");
            $seen[$actual] = true;
        }

        $testSource = '';
        foreach ($this->files('tests') as $file) {
            if (! str_ends_with($file, 'ErrorCatalogueTest.php')) {
                $testSource .= file_get_contents($file);
            }
        }
        $appNames = $this->codesNamedInApp();
        $emitting = array_merge($this->constantCodes(ViolationCode::class), $this->constantCodes(SelectableLocation::class), array_keys($appNames));

        $missing = [];
        foreach (ErrorCatalogue::entries() as $code => $entry) {
            if (in_array($entry['kind'], [ErrorCatalogue::REMOVED, ErrorCatalogue::CLIENT], true)) {
                continue;
            }
            if ($entry['owner'] !== null) {
                // Pending: owned by a later task, so nothing may emit it yet.
                $this->assertNotContains($code, $emitting, "{$code} is emitted by app/ but still pending for {$entry['owner']}: set its owner to null and add a test");

                continue;
            }
            $inTests = preg_match('/["\']'.$code.'["\']|ViolationCode::'.$code.'\b/', $testSource) === 1
                || (in_array($code, ['LOCATION_INACTIVE', 'LOCATION_NOT_FOUND'], true) && str_contains($testSource, 'SelectableLocation::'));
            if (! isset($seen[$code]) && ! $inTests) {
                $missing[] = $code;
            }
        }
        $this->assertSame([], $missing, 'catalogue codes that are emittable but never raised by a test');
    }

    public function test_every_raised_code_is_in_catalogue(): void
    {
        $raised = array_merge(
            $this->constantCodes(ViolationCode::class),
            $this->constantCodes(SelectableLocation::class),
            array_keys($this->codesNamedInApp()),
        );
        foreach ($this->httpCases() as $case) {
            $raised[] = $case();
        }

        $this->assertNotEmpty($raised);
        $unknown = array_values(array_filter(array_unique($raised), fn (string $code) => ! ErrorCatalogue::has($code)));
        $this->assertSame([], $unknown, 'codes emitted by the code base but missing from API-SPEC 4a / ErrorCatalogue');

        // The codes in the engine's own list must also not be pending (they are emitted today).
        foreach ($this->constantCodes(ViolationCode::class) as $code) {
            $this->assertNull(ErrorCatalogue::entry($code)['owner'], $code);
        }
    }
}
