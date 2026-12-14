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

    public function test_check_is_read_only(): void
    {
        $this->seedUnderOldKey();
        $this->rotateKeys();
        $snapshot = fn () => [
            DB::table('crew_members')->orderBy('id')->get()->map(fn ($r) => (array) $r)->all(),
            DB::table('erp_connections')->orderBy('id')->get()->map(fn ($r) => (array) $r)->all(),
            DB::table('audit_logs')->count(),
        ];
        $before = $snapshot();

        $this->assertSame(1, Artisan::call('dms:reencrypt', ['--check' => true]));

        $this->assertSame($before, $snapshot(), '--check must not write: columns byte-identical, no audit row');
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
        $forbidden = [
            'Crypt::encryptString($x)', 'Crypt::encrypt($x)', 'encrypt($x)', '$this->encrypter->encryptString($x)',
            '\\Illuminate\\Support\\Facades\\Crypt::encrypt($x)', '  Crypt :: encrypt ($x)',
            // T-048 security review F1 bypass probes
            '\\encrypt($x)', 'namespace\\encrypt($x)', 'App\\Support\\encrypt($x)', '\\ENCRYPT($x)', '\\Crypt::EncryptString($x)',
            'Crypt::{"encrypt"}($x)', 'Crypt::$m($x)', '\\Illuminate\\Encryption\\Encrypter::$m($x)', '$m = "encrypt"',
            "\$m = 'encryptString'", 'call_user_func([Crypt::class, "encrypt"], $x)', 'call_user_func_array(\'encrypt\', [$x])',
            'openssl_encrypt($x, "aes-256-cbc", $k)', '\\openssl_encrypt($x, "aes-256-cbc", $k)', 'sodium_crypto_secretbox($x, $n, $k)',
            '\\sodium_crypto_aead_aes256gcm_encrypt($x, "", $n, $k)',
        ];
        foreach ($forbidden as $line) {
            $this->assertNotSame([], self::encryptCalls("<?php\n\$a = $line;\n"), $line);
        }
        foreach (['Crypt::decryptString($x)', '$user->encrypted_at', 'Str::encryptedName($x)', '// encrypt later', '\\Crypt::decrypt($x)', 'openssl_decrypt($x, "aes-256-cbc", $k)', 'Crypt::getKey()', '"encrypted"'] as $line) {
            $this->assertSame([], self::encryptCalls("<?php\n\$a = $line;\n"), $line);
        }
    }

    /** @return list<string> the encrypt calls in the code (comments and strings ignored) */
    public static function encryptCalls(string $code): array
    {
        $calls = [];
        $names = [T_STRING, T_NAME_QUALIFIED, T_NAME_FULLY_QUALIFIED, T_NAME_RELATIVE];
        $tokens = array_values(array_filter(token_get_all($code), fn ($t) => ! (is_array($t) && in_array($t[0], [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true))));
        foreach ($tokens as $i => $t) {
            if (! is_array($t)) {
                continue;
            }
            $next = $tokens[$i + 1] ?? null;
            if (in_array($t[0], $names, true)) {
                // the last segment of any (qualified, fully qualified, relative) name
                $last = strtolower(substr(strrchr('\\'.$t[1], '\\'), 1));
                if ($next === '(' && (in_array($last, ['encrypt', 'encryptstring', 'openssl_encrypt'], true) || str_starts_with($last, 'sodium_crypto_'))) {
                    $calls[] = $t[1].'() on line '.$t[2];
                }
                // dynamic call on the facade or the encrypter: Crypt::$m(), Crypt::{'encrypt'}()
                if (in_array($last, ['crypt', 'encrypter'], true) && is_array($next) && $next[0] === T_DOUBLE_COLON) {
                    $after = $tokens[$i + 2] ?? null;
                    if ($after === '{' || (is_array($after) && $after[0] === T_VARIABLE)) {
                        $calls[] = $t[1].'::<dynamic>() on line '.$t[2];
                    }
                }
            }
            // a string that names the method (call_user_func([Crypt::class, 'encrypt']), $m = 'encrypt')
            if ($t[0] === T_CONSTANT_ENCAPSED_STRING && in_array(strtolower(trim($t[1], '"\'')), ['encrypt', 'encryptstring'], true)) {
                $calls[] = 'string '.$t[1].' on line '.$t[2];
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
