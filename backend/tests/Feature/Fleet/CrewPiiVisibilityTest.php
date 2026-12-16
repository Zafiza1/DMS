<?php

namespace Tests\Feature\Fleet;

use App\Domain\Fleet\Models\CrewLeave;
use PHPUnit\Framework\Attributes\DataProvider;

/** T-065, PC-03 / ST-80..82: endpoint x role matrix of who receives phone, KTP and SIM number. */
class CrewPiiVisibilityTest extends CrewTestCase
{
    /** @return array<string, array{string, bool}> role => sees phone and masked numbers */
    public static function roles(): array
    {
        return ['supervisor' => ['supervisor', true], 'super_admin' => ['superadmin', true], 'manager' => ['manager', false], 'dist_admin' => ['distadmin', false]];
    }

    /** @return array<string, array{string, string}> */
    public static function endpoints(): array
    {
        return ['list' => ['list', '/api/v1/crew'], 'detail' => ['detail', '/api/v1/crew/{id}'], 'leaves' => ['leaves', '/api/v1/crew/{id}/leaves']];
    }

    public static function matrix(): iterable
    {
        foreach (self::roles() as $roleName => [$role, $sees]) {
            foreach (self::endpoints() as $endpointName => [, $path]) {
                yield "{$roleName} {$endpointName}" => [$role, $sees, $path, $endpointName];
            }
        }
    }

    #[DataProvider('matrix')]
    public function test_endpoint_by_role(string $role, bool $sees, string $path, string $endpoint): void
    {
        $crew = $this->crew();
        CrewLeave::factory()->create(['crew_member_id' => $crew->id, 'reason' => 'Operasi jantung']);

        $response = $this->as($role)->getJson(str_replace('{id}', $crew->id, $path))->assertOk();
        $body = $response->getContent();

        // Nobody ever receives the clear KTP or SIM number, in any endpoint.
        $this->assertStringNotContainsString(self::KTP, $body);
        $this->assertStringNotContainsString(self::SIM, $body);
        $this->assertStringNotContainsString('licenseNo"', $body);

        if ($endpoint === 'leaves') {
            $response->assertJsonPath('data.0.label', 'tidak tersedia')->assertJsonPath('data.0.from', '2026-12-14');
            $sees ? $response->assertJsonPath('data.0.reason', 'Operasi jantung') : $this->assertStringNotContainsString('Operasi', $body);

            return;
        }

        $item = $endpoint === 'list' ? 'data.0' : 'data';
        if ($sees) {
            $response->assertJsonPath("{$item}.phone", self::PHONE);
        } else {
            $this->assertStringNotContainsString(self::PHONE, $body);
            $response->assertJsonMissingPath("{$item}.phone")->assertJsonMissingPath("{$item}.idNumberMasked")->assertJsonMissingPath("{$item}.licenseNoMasked");
        }
        // The chip is for everyone; the masked numbers only on the detail of a pii-view holder.
        $response->assertJsonPath("{$item}.licenseStatus", 'valid');
        if ($endpoint === 'detail' && $sees) {
            $response->assertJsonPath("{$item}.idNumberMasked", '**** **** **** 0001')->assertJsonPath("{$item}.licenseNoMasked", '**** 7766');
        } else {
            $response->assertJsonMissingPath("{$item}.idNumberMasked")->assertJsonMissingPath("{$item}.licenseNoMasked");
        }
    }

    public function test_write_responses_do_not_echo_clear_numbers(): void
    {
        $response = $this->as('supervisor')->postJson('/api/v1/crew', [
            'name' => 'Sopir Baru', 'role' => 'driver', 'license_no' => self::SIM, 'license_class' => 'B2', 'id_number' => self::KTP, 'phone' => self::PHONE,
        ])->assertCreated();

        $this->assertStringNotContainsString(self::KTP, $response->getContent());
        $this->assertStringNotContainsString(self::SIM, $response->getContent());
    }

    public function test_availability_and_plan_views_never_carry_crew_pii(): void
    {
        // The plan resource exposes crew names and roles only (T-023 §7a); this guards the model serialisation itself.
        $array = $this->crew()->toArray();
        $this->assertArrayNotHasKey('id_number', $array);
        $this->assertArrayNotHasKey('license_no', $array);
    }
}
