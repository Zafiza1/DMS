<?php

namespace Tests\Feature;

use App\Console\Commands\CrewPii;
use App\Console\Commands\Reencrypt;
use App\Domain\Fleet\Models\CrewMember;
use App\Domain\Integrations\Models\ErpConnection;
use App\Support\Encryption\EncryptedColumns;
use Illuminate\Database\Eloquent\Casts\AsEncryptedArrayObject;
use Illuminate\Database\Eloquent\Casts\AsEncryptedCollection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use Tests\TestCase;

/**
 * T-048 / ST-31: key rotation coverage. The column list is derived from the model casts; this test holds the
 * expected set, so a new encrypted cast fails the build until the set (and the rotation test) is updated.
 */
class ReencryptCoverageTest extends TestCase
{
    use ReencryptRotatesKeys, RefreshDatabase;

    /** [model, table, column]: update this list consciously when an encrypted cast is added. */
    private const EXPECTED = [
        [CrewMember::class, 'crew_members', 'id_number'],
        [CrewMember::class, 'crew_members', 'license_no'],
        [ErpConnection::class, 'erp_connections', 'secret'],
    ];

    public function test_column_list_equals_expected_set(): void
    {
        $found = array_map(fn ($c) => [$c['model'], $c['table'], $c['column']], EncryptedColumns::discover());
        $this->assertSame(self::EXPECTED, $found);
        $crew = array_column(array_filter(self::EXPECTED, fn ($c) => $c[0] === CrewMember::class), 2);
        $this->assertEqualsCanonicalizing(CrewPii::FIELDS, $crew, 'dms:crew-pii and the casts name the same crew columns');
    }

    public function test_cast_detection_covers_every_encrypted_cast_form(): void
    {
        foreach (['encrypted', 'encrypted:array', 'encrypted:object', 'encrypted:collection', 'Encrypted:json',
            AsEncryptedArrayObject::class, AsEncryptedCollection::class.':'.'x'] as $cast) {
            $this->assertTrue(EncryptedColumns::isEncryptedCast($cast), $cast);
        }
        foreach (['array', 'hashed', 'datetime', 'integer', 'boolean', 'json'] as $cast) {
            $this->assertFalse(EncryptedColumns::isEncryptedCast($cast), $cast);
        }
    }

    public function test_one_row_per_column_survives_rotation(): void
    {
        $ids = $this->seedUnderOldKey('SIM-ROTATE-7', '3171234567890007', 'erp-secret-7');
        $this->rotateKeys();

        $this->assertSame(0, Artisan::call('dms:reencrypt', ['--force' => true]));

        foreach ([['crew_members', $ids['crew'], 'license_no'], ['crew_members', $ids['crew'], 'id_number'], ['erp_connections', $ids['erp'], 'secret']] as [$table, $id, $column]) {
            $raw = DB::table($table)->where('id', $id)->value($column);
            $this->assertTrue($this->decryptsWith($this->newEncrypter(), $raw), "$table.$column must decrypt with the new key alone");
            $this->assertFalse($this->decryptsWith($this->oldEncrypter(), $raw), "$table.$column must not decrypt with the old key");
        }
        $this->assertSame('SIM-ROTATE-7', CrewMember::findOrFail($ids['crew'])->license_no);
        $this->assertSame('3171234567890007', CrewMember::findOrFail($ids['crew'])->id_number);
        $this->assertSame('erp-secret-7', ErpConnection::findOrFail($ids['erp'])->secret);
    }

    public function test_no_row_left_under_old_key(): void
    {
        $this->seedUnderOldKey();
        $this->seedUnderOldKey('SIM-OLD-2', '3171234567890002', 'erp-secret-2');
        $this->rotateKeys();

        $this->assertSame(1, Artisan::call('dms:reencrypt', ['--check' => true]), 'old-key rows are reported');
        $this->assertSame(0, Artisan::call('dms:reencrypt', ['--force' => true]));
        $this->assertSame(0, Artisan::call('dms:reencrypt', ['--check' => true]));

        $new = $this->newEncrypter();
        foreach (EncryptedColumns::discover() as $c) {
            foreach (DB::table($c['table'])->whereNotNull($c['column'])->pluck($c['column']) as $raw) {
                $this->assertTrue($this->decryptsWith($new, $raw));
            }
        }
        // idempotent: a second run rewrites nothing
        $before = DB::table('crew_members')->pluck('license_no', 'id')->all();
        $this->assertSame(0, Artisan::call('dms:reencrypt', ['--force' => true]));
        $this->assertSame($before, DB::table('crew_members')->pluck('license_no', 'id')->all());
        $this->assertSame(1, DB::table('audit_logs')->where('action', Reencrypt::ACTION)->count(), 'a run with nothing to do writes no audit row');
    }

    public function test_no_crypt_encrypt_outside_casts(): void
    {
        $offenders = [];
        foreach ($this->sourceFiles() as $path => $code) {
            foreach (self::encryptCalls($code) as $call) {
                $offenders[] = $path.': '.$call;
            }
        }
        $this->assertSame([], $offenders, 'Crypt::encrypt/encryptString outside a cast hides a column from dms:reencrypt');
    }

    public function test_the_source_scan_detects_the_calls_it_forbids(): void
    {
        foreach (['Crypt::encryptString($x)', 'Crypt::encrypt($x)', 'encrypt($x)', '$this->encrypter->encryptString($x)', '\\Illuminate\\Support\\Facades\\Crypt::encrypt($x)', '  Crypt :: encrypt ($x)'] as $line) {
            $this->assertNotSame([], self::encryptCalls("<?php\n\$a = $line;\n"), $line);
        }
        foreach (['Crypt::decryptString($x)', '$user->encrypted_at', 'Str::encryptedName($x)', '// encrypt later'] as $line) {
            $this->assertSame([], self::encryptCalls("<?php\n\$a = $line;\n"), $line);
        }
    }

    /** @return list<string> the encrypt calls in the code (comments and strings ignored) */
    public static function encryptCalls(string $code): array
    {
        $calls = [];
        $tokens = array_values(array_filter(token_get_all($code), fn ($t) => ! (is_array($t) && in_array($t[0], [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true))));
        foreach ($tokens as $i => $t) {
            if (is_array($t) && $t[0] === T_STRING && in_array(strtolower($t[1]), ['encrypt', 'encryptstring'], true) && ($tokens[$i + 1] ?? null) === '(') {
                $calls[] = $t[1].'() on line '.$t[2];
            }
        }

        return $calls;
    }

    /** @return array<string, string> relative path => code, of app/, database/ and routes/ minus the files allowed to encrypt */
    private function sourceFiles(): array
    {
        // Allowed: the rotation command itself, and migration 022 (the one-time encryption of existing plaintext).
        $allowed = ['app/Console/Commands/Reencrypt.php', 'database/migrations/2026_12_05_220000_022_encrypt_crew_pii.php'];
        $out = [];
        foreach (['app', 'database', 'routes'] as $dir) {
            $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(base_path($dir), RecursiveDirectoryIterator::SKIP_DOTS));
            foreach ($it as $file) {
                $rel = str_replace('\\', '/', substr($file->getPathname(), strlen(base_path()) + 1));
                if ($file->getExtension() === 'php' && ! in_array($rel, $allowed, true)) {
                    $out[$rel] = (string) file_get_contents($file->getPathname());
                }
            }
        }

        return $out;
    }
}
