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
use PHPUnit\Framework\Attributes\DataProvider;
use ReflectionClass;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Tests\Support\ErrorCodeScanner;
use Tests\TestCase;

/**
 * T-058, NFR-011: API-SPEC 4a is enforced by tests.
 *
 * How "raised" is derived (no global state, order independent):
 *  - emitted by the app: constants of `ViolationCode` and `SelectableLocation`, plus the code argument of every
 *    `X::of()`, `ErrorCatalogue::message()` and `new *Problem(status, code, ...)` in `app/`, found with the PHP
 *    tokenizer (`Tests\Support\ErrorCodeScanner`). That argument must be one string literal, so a constant, variable
 *    or concatenation fails the test instead of hiding a code. `ApiProblem.php` is the
 *    plumbing that takes a code as a parameter and is the only file exempt.
 *  - raised by a test: the codes of `httpCases()` are driven through the HTTP stack here; every other emittable code
 *    must be asserted on a response in another test file (comments and fixtures do not count, see
 *    `ErrorCodeScanner::assertedCodes`).
 *  - `pending`: codes with an `owner` task in `ErrorCatalogue`; no code path may emit them yet (the owner flips
 *    the entry to null when it starts emitting, and then this test demands a raising test). T-090 closes the list.
 *  - an emitted code must not have kind `removed` or `client`.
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

    /** Files that take a code as a parameter and therefore cannot name it as a literal. */
    private const PLUMBING = ['ApiProblem.php'];

    /** @return array<string, list<string>> code => files in `app/` that name it as an emitted code */
    private function codesNamedInApp(): array
    {
        $found = [];
        $offenders = [];
        foreach ($this->files('app') as $file) {
            if (in_array(basename($file), self::PLUMBING, true)) {
                continue;
            }
            $scan = ErrorCodeScanner::emitted((string) file_get_contents($file));
            foreach ($scan['codes'] as $code) {
                $found[$code][] = basename($file);
            }
            foreach ($scan['offenders'] as $offender) {
                $offenders[] = basename($file).': '.$offender;
            }
        }
        $this->assertSame([], $offenders, 'a code passed to of()/message()/new *Problem() must be one string literal');

        return $found;
    }

    /** @return array<string, string> `Class::NAME` => code for the classes whose constants are codes */
    private function constantMap(): array
    {
        $map = [];
        foreach ([ViolationCode::class, SelectableLocation::class] as $class) {
            foreach ((new ReflectionClass($class))->getConstants() as $name => $value) {
                if (is_string($value) && preg_match('/^[A-Z][A-Z0-9_]+$/', $value) === 1) {
                    $map[class_basename($class).'::'.$name] = $value;
                }
            }
        }

        return $map;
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

        $constants = $this->constantMap();
        $asserted = [];
        foreach ($this->files('tests') as $file) {
            if (! str_ends_with($file, 'ErrorCatalogueTest.php')) {
                $asserted = array_merge($asserted, ErrorCodeScanner::assertedCodes((string) file_get_contents($file), $constants));
            }
        }
        $emitting = array_merge(array_values($constants), array_keys($this->codesNamedInApp()));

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
            if (! isset($seen[$code]) && ! in_array($code, $asserted, true)) {
                $missing[] = $code;
            }
        }
        $this->assertSame([], $missing, 'catalogue codes that are emittable but never asserted on a response by a test');
    }

    public function test_every_raised_code_is_in_catalogue(): void
    {
        $raised = array_merge(array_values($this->constantMap()), array_keys($this->codesNamedInApp()));
        foreach ($this->httpCases() as $case) {
            $raised[] = $case();
        }

        $this->assertNotEmpty($raised);
        $unknown = array_values(array_filter(array_unique($raised), fn (string $code) => ! ErrorCatalogue::has($code)));
        $this->assertSame([], $unknown, 'codes emitted by the code base but missing from API-SPEC 4a / ErrorCatalogue');

        // A code the code base still emits must not be retired or client-only in the catalogue.
        $retired = array_values(array_filter(array_unique($raised), fn (string $code) => in_array(ErrorCatalogue::entry($code)['kind'], [ErrorCatalogue::REMOVED, ErrorCatalogue::CLIENT], true)));
        $this->assertSame([], $retired, 'emitted codes with kind removed/client');

        // The codes in the engine's own list must also not be pending (they are emitted today).
        foreach ($this->constantCodes(ViolationCode::class) as $code) {
            $this->assertNull(ErrorCatalogue::entry($code)['owner'], $code);
        }
    }

    /** @return array<string, array{string, bool, string|null}> source, is it an offender, code found */
    public static function emitterMutants(): array
    {
        return [
            'single quotes (accepted)' => ["<?php ApiProblem::of('ZZ_NEW_CODE');", false, 'ZZ_NEW_CODE'],
            'double quotes (accepted)' => ['<?php ApiProblem::of("ZZ_NEW_CODE");', false, 'ZZ_NEW_CODE'],
            'named argument (accepted)' => ["<?php static::of(details: [], code: 'ZZ_NEW_CODE');", false, 'ZZ_NEW_CODE'],
            'line break (accepted)' => ["<?php ApiProblem\n    ::of(\n        'ZZ_NEW_CODE',\n    );", false, 'ZZ_NEW_CODE'],
            'message() (accepted)' => ["<?php ErrorCatalogue::message('ZZ_NEW_CODE', ['a' => 1]);", false, 'ZZ_NEW_CODE'],
            'new Problem (accepted)' => ["<?php new LocationProblem(422, 'ZZ_NEW_CODE', 'x');", false, 'ZZ_NEW_CODE'],
            'new Problem named (accepted)' => ["<?php new static(status: 422, errorCode: 'ZZ_NEW_CODE', message: 'x');", false, 'ZZ_NEW_CODE'],
            'class constant (offender)' => ['<?php ApiProblem::of(self::NEWC);', true, null],
            'variable (offender)' => ["<?php \$c = 'ZZ_NEW_CODE'; ApiProblem::of(\$c);", true, null],
            'concatenation (offender)' => ["<?php new static(422, 'ZZ_' . 'NEW', 'x');", true, null],
            'interpolation (offender)' => ['<?php ApiProblem::of("ZZ_{$x}");', true, null],
            'named argument, variable (offender)' => ['<?php static::of(code: $code);', true, null],
            'message() constant (offender)' => ['<?php ErrorCatalogue::message(self::INACTIVE);', true, null],
            'code missing (offender)' => ["<?php ApiProblem::of(details: ['a']);", true, null],
            'in a comment (ignored)' => ["<?php // ApiProblem::of('ZZ_NEW_CODE');\n/* ErrorCatalogue::message(\$x) */", false, null],
            'unrelated of() (ignored)' => ['<?php Carbon::of($x); $a->of($b);', false, null],
        ];
    }

    #[DataProvider('emitterMutants')]
    public function test_scanner_sees_every_way_of_naming_a_code(string $source, bool $offender, ?string $code): void
    {
        // `self`/`static` count only inside a subclass of ApiProblem, so the snippets are scanned inside one.
        $scan = ErrorCodeScanner::emitted(str_replace('<?php', '<?php class P extends ApiProblem {}', $source));
        $this->assertSame($offender, $scan['offenders'] !== [], json_encode($scan));
        $this->assertSame($code === null ? [] : [$code], $scan['codes']);
    }

    public function test_scanner_counts_only_response_assertions(): void
    {
        $constants = ['ViolationCode::CAPACITY_EXCEEDED' => 'CAPACITY_EXCEEDED'];
        $source = <<<'PHP'
<?php
class T {
    public function a() {
        // $this->assertJsonPath('error.code', 'IN_COMMENT');
        $this->getJson('/x')->assertJsonPath('error.code', 'JSON_PATH');
        $this->assertSame('SAME_CODE', $r->json('error.code'));
        $this->assertSame("DOUBLE_QUOTED", $body['error']['details'][0]['issue']);
        $this->assertSame('VIA_CONST', $x);
        $r->assertJsonFragment(['code' => ViolationCode::CAPACITY_EXCEEDED]);
        $fixture = ['code' => 'FIXTURE_ONLY', 'issue' => 'FIXTURE_ISSUE'];
        $this->assertJsonMissing(['code' => 'NEGATIVE']);
        $this->assertNotSame('NOT_SAME', $r->json('error.code'));
        $this->assertSame(1, 'NO_ENVELOPE_KEY' === 'NO_ENVELOPE_KEY' ? 1 : 0);
    }
}
PHP;
        $found = ErrorCodeScanner::assertedCodes($source, $constants);
        sort($found);
        $this->assertSame(['CAPACITY_EXCEEDED', 'DOUBLE_QUOTED', 'JSON_PATH', 'SAME_CODE'], $found);
    }

    public function test_plumbing_exemption_is_only_the_file_that_takes_a_code_parameter(): void
    {
        foreach (self::PLUMBING as $name) {
            $source = (string) file_get_contents(base_path('app/Support/Errors/'.$name));
            $this->assertNotSame([], ErrorCodeScanner::emitted($source)['offenders'], "{$name} is exempt only because it passes a code variable");
        }
    }
}
