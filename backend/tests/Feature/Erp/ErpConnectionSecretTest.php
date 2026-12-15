<?php

namespace Tests\Feature\Erp;

use App\Domain\Integrations\Models\ErpConnection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\ErpFixtures;
use Tests\TestCase;

/** T-043 review F3 / ADR-0005 D9: the stored secret never follows a changed host (enforced on the model). */
class ErpConnectionSecretTest extends TestCase
{
    use ErpFixtures, RefreshDatabase;

    private function connection(): ErpConnection
    {
        $connection = $this->erpConnection('ERP-A', ['base_url' => 'https://erp.example.test/api']);
        $connection->forceFill(['secret' => 'S3CR3T-VALUE', 'secret_changed_at' => now()])->save();

        return $connection->refresh();
    }

    public function test_host_change_discards_the_secret(): void
    {
        $connection = $this->connection();
        $this->assertTrue($connection->hasSecret());

        $connection->update(['base_url' => 'https://other.example.test/api']);

        $connection->refresh();
        $this->assertFalse($connection->hasSecret());
        $this->assertNull($connection->secret_changed_at);
        $this->assertNull(ErpConnection::first()->getRawOriginal('secret'));
    }

    public function test_port_and_case_in_host(): void
    {
        $connection = $this->connection();

        $connection->update(['base_url' => 'HTTPS://ERP.EXAMPLE.TEST/other/path?x=1']);
        $this->assertTrue($connection->refresh()->hasSecret(), 'same host and port, other path and case: kept');

        $connection->update(['base_url' => 'https://erp.example.test:8443/api']);
        $this->assertFalse($connection->refresh()->hasSecret(), 'another port is another service');
    }

    public function test_a_new_secret_in_the_same_save_is_kept(): void
    {
        $connection = $this->connection();

        $connection->fill(['base_url' => 'https://other.example.test'])->forceFill(['secret' => 'NEW-SECRET', 'secret_changed_at' => now()])->save();

        $connection->refresh();
        $this->assertTrue($connection->hasSecret());
        $this->assertSame('NEW-SECRET', $connection->secret);
    }

    public function test_unrelated_changes_keep_the_secret_and_it_is_never_serialised(): void
    {
        $connection = $this->connection();

        $connection->update(['interval_minutes' => 30, 'is_active' => false]);

        $connection->refresh();
        $this->assertTrue($connection->hasSecret());
        $this->assertArrayNotHasKey('secret', $connection->toArray());
        $this->assertStringNotContainsString('S3CR3T-VALUE', $connection->toJson());
    }
}
