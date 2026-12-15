<?php

namespace Tests\Feature\Erp;

use App\Domain\Audit\Models\AuditLog;
use App\Domain\Identity\Models\Role;
use App\Domain\Integrations\Erp\Exceptions\ErpAdapterException;
use App\Domain\Integrations\Models\ErpConnection;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

/** T-071, SR-30/SR-34, ADR-0005 D9: the connection settings API and the write-only, encrypted secret. */
class ErpSecretTest extends TestCase
{
    use RefreshDatabase;

    private const SECRET = 'TOPSECRET-erp-key-9f3a';

    private const URL = '/api/v1/integrations/erp/connection';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RbacSeeder::class);
        config(['erp.allowed_hosts' => ['erp.example.test', 'other.example.test']]);
    }

    private function user(string $role): User
    {
        $user = User::factory()->create();
        $user->roles()->attach(Role::where('code', $role)->firstOrFail()->id);

        return $user;
    }

    private function as(string $role): static
    {
        $this->app['auth']->forgetGuards();

        return $this->actingAs($this->user($role));
    }

    private function body(array $override = []): array
    {
        return array_merge(['base_url' => 'https://erp.example.test/api', 'auth_type' => 'api_key', 'secret' => self::SECRET, 'is_active' => true, 'interval_minutes' => 15], $override);
    }

    public function test_absent_from_reads(): void
    {
        $this->as(Role::SUPER_ADMIN)->putJson(self::URL, $this->body())->assertOk();

        $read = $this->as(Role::SUPER_ADMIN)->getJson(self::URL)->assertOk();
        $read->assertJsonPath('data.hasSecret', true)->assertJsonPath('data.baseUrl', 'https://erp.example.test/api')->assertJsonPath('data.authType', 'api_key');
        $this->assertNotNull($read->json('data.secretChangedAt'));
        $this->assertStringNotContainsString(self::SECRET, $read->getContent());
        $this->assertStringNotContainsString(self::SECRET, $this->as(Role::SUPER_ADMIN)->putJson(self::URL, $this->body())->getContent(), 'the PUT answer does not echo it');
        $this->assertArrayNotHasKey('secret', $read->json('data'));

        $model = ErpConnection::firstOrFail();
        $this->assertStringNotContainsString(self::SECRET, $model->toJson());
        $this->assertStringNotContainsString(self::SECRET, json_encode($model->toArray()));
        $this->assertStringNotContainsString(self::SECRET, (string) $model->getRawOriginal('secret'), 'ciphertext only in the column');
        $this->assertSame(self::SECRET, $model->secret, 'decrypts with the app key');
    }

    public function test_absent_from_logs_and_audit(): void
    {
        $logged = [];
        Log::listen(function ($event) use (&$logged) {
            $logged[] = $event->message.json_encode($event->context);
        });

        $this->as(Role::SUPER_ADMIN)->putJson(self::URL, $this->body())->assertOk();
        $this->as(Role::SUPER_ADMIN)->putJson(self::URL, $this->body(['base_url' => 'https://other.example.test', 'secret' => 'ANOTHER-secret-77']))->assertOk();
        $this->as(Role::SUPER_ADMIN)->putJson(self::URL, $this->body(['base_url' => 'https://nope.example.test']))->assertStatus(422);

        $audit = AuditLog::query()->where('action', 'like', 'erp.connection.%')->get();
        $this->assertCount(2, $audit);
        $dump = json_encode($audit->map->toArray()).implode('', $logged).json_encode(DB::table('audit_logs')->get());
        foreach ([self::SECRET, 'ANOTHER-secret-77'] as $secret) {
            $this->assertStringNotContainsString($secret, $dump);
        }
        $this->assertTrue($audit->last()->after['secret_changed']);
        $this->assertArrayNotHasKey('secret', $audit->last()->after);
        $this->assertArrayNotHasKey('secret', $audit->first()->after);
    }

    public function test_host_change_discards_the_old_secret_and_demands_a_new_one(): void
    {
        $this->as(Role::SUPER_ADMIN)->putJson(self::URL, $this->body())->assertOk();
        $stored = ErpConnection::firstOrFail()->getRawOriginal('secret');

        $this->as(Role::SUPER_ADMIN)->putJson(self::URL, $this->body(['base_url' => 'https://other.example.test', 'secret' => null]))
            ->assertStatus(422)->assertJsonPath('error.code', 'SECRET_REQUIRED_FOR_NEW_HOST');
        $this->as(Role::SUPER_ADMIN)->putJson(self::URL, $this->body(['base_url' => 'https://other.example.test'] + ['secret' => '']))
            ->assertStatus(422)->assertJsonPath('error.code', 'SECRET_REQUIRED_FOR_NEW_HOST');
        $this->assertSame($stored, ErpConnection::firstOrFail()->getRawOriginal('secret'), 'a refused change touches nothing');
        $this->assertSame('https://erp.example.test/api', ErpConnection::firstOrFail()->base_url);

        $this->as(Role::SUPER_ADMIN)->putJson(self::URL, $this->body(['base_url' => 'https://other.example.test', 'secret' => 'ANOTHER-secret-77']))->assertOk();
        $row = ErpConnection::firstOrFail();
        $this->assertSame('ANOTHER-secret-77', $row->secret);
        $this->assertNotSame($stored, $row->getRawOriginal('secret'));

        // Same host, no secret: the secret stays (rotation is optional).
        $this->as(Role::SUPER_ADMIN)->putJson(self::URL, $this->body(['base_url' => 'https://other.example.test/v2', 'secret' => null, 'interval_minutes' => 30]))->assertOk();
        $this->assertSame('ANOTHER-secret-77', ErpConnection::firstOrFail()->secret);
        $this->assertSame(30, ErpConnection::firstOrFail()->interval_minutes);
    }

    public function test_save_rules(): void
    {
        $this->as(Role::SUPER_ADMIN)->putJson(self::URL, $this->body(['base_url' => 'https://evil.test']))
            ->assertStatus(422)->assertJsonPath('error.code', 'VALIDATION_FAILED')->assertJsonPath('error.details.0.issue', 'HOST_NOT_ALLOWED');
        $this->as(Role::SUPER_ADMIN)->putJson(self::URL, $this->body(['base_url' => 'https://erp.example.test:9443']))
            ->assertStatus(422)->assertJsonPath('error.details.0.issue', 'PORT_NOT_ALLOWED');
        foreach (['http://erp.example.test', 'https://user:pw@erp.example.test', 'https://erp.example.test?x=1'] as $url) {
            $this->as(Role::SUPER_ADMIN)->putJson(self::URL, $this->body(['base_url' => $url]))
                ->assertStatus(422)->assertJsonPath('error.details.0.issue', 'URL_INSECURE');
        }
        config(['erp.allowed_hosts' => []]);
        $this->as(Role::SUPER_ADMIN)->putJson(self::URL, $this->body())->assertStatus(422)->assertJsonPath('error.details.0.issue', 'HOST_NOT_ALLOWED');
        config(['erp.allowed_hosts' => ['erp.example.test']]);

        foreach ([['interval_minutes' => 4], ['interval_minutes' => 1441], ['auth_type' => 'basic'], ['secret' => 'short']] as $bad) {
            $this->as(Role::SUPER_ADMIN)->putJson(self::URL, $this->body($bad))->assertStatus(422)->assertJsonPath('error.code', 'VALIDATION_FAILED');
        }
        // Server-owned fields in the body are ignored.
        $this->as(Role::SUPER_ADMIN)->putJson(self::URL, $this->body(['system' => 'EVIL', 'updated_by' => 'x', 'secret_changed_at' => '2000-01-01']))->assertOk();
        $this->assertSame(config('erp.system'), ErpConnection::firstOrFail()->system);
        $this->assertSame(0, ErpConnection::where('system', 'EVIL')->count());
        $this->assertSame(1, AuditLog::where('action', 'erp.connection.created')->count());
    }

    public function test_only_the_super_admin_reaches_the_connection(): void
    {
        foreach ([Role::MANAGER, Role::SUPERVISOR, Role::DIST_ADMIN] as $role) {
            $this->as($role)->getJson(self::URL)->assertForbidden();
            $this->as($role)->putJson(self::URL, $this->body())->assertForbidden();
            $this->as($role)->postJson(self::URL.'/test')->assertForbidden();
        }
        $this->assertSame(0, ErpConnection::count());
    }

    public function test_reading_before_configuration_and_the_test_endpoint(): void
    {
        $this->as(Role::SUPER_ADMIN)->getJson(self::URL)->assertOk()->assertJsonPath('data.hasSecret', false)->assertJsonPath('data.baseUrl', null)->assertJsonPath('data.isActive', false);
        $this->as(Role::SUPER_ADMIN)->postJson(self::URL.'/test')->assertOk()->assertJsonPath('data.ok', true);
        $this->assertSame(1, AuditLog::where('action', 'erp.connection.tested')->count());
    }

    public function test_exceptions_carry_codes_only(): void
    {
        $this->assertSame('ERP_AUTH_FAILED', ErpAdapterException::because(ErpAdapterException::AUTH_FAILED)->getMessage());
        $connection = ErpConnection::forceCreate(['system' => 'ERP-A', 'base_url' => 'https://erp.example.test', 'auth_type' => 'api_key', 'is_active' => true, 'interval_minutes' => 15]);
        $connection->forceFill(['secret' => self::SECRET])->save();
        $this->assertStringNotContainsString(self::SECRET, (string) $connection->refresh());
        $this->assertStringNotContainsString(self::SECRET, var_export($connection->toArray(), true));
    }
}
