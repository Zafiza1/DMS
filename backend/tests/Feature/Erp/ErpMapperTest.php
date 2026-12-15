<?php

namespace Tests\Feature\Erp;

use App\Domain\Integrations\Erp\Dto\ErpDocument;
use App\Domain\Integrations\Erp\Dto\ErpRejectedDocument;
use App\Domain\Integrations\Erp\Mapping\ErpPayloadMapper;
use App\Domain\Integrations\Erp\Mapping\ErpRequestMapper;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\ErpSyncFixtures;
use Tests\TestCase;

/** T-070: explicit field map, unknown fields ignored, payload validation by field name (ADR-0005 D7, SR-33). */
class ErpMapperTest extends TestCase
{
    use ErpSyncFixtures, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpErp();
    }

    private function map(array $payload): ErpDocument|ErpRejectedDocument
    {
        return (new ErpPayloadMapper)->map('ERP-A', $payload);
    }

    public function test_explicit_field_map(): void
    {
        $doc = $this->map($this->erpDoc('so', ' so-1001 ', 3, '2026-12-15T05:00:00+07:00', [
            'needed_by' => '2026-12-20', 'remarks' => 'Hati-hati',
            'lines' => [['item_code' => 'A1', 'description' => 'Semen', 'qty' => '10.5', 'uom' => 'bag', 'weight_kg' => 525]],
        ]));

        $this->assertInstanceOf(ErpDocument::class, $doc);
        $this->assertSame('SO', $doc->docType);
        $this->assertSame('so-1001', $doc->docNo);
        $this->assertSame('SO-1001', $doc->docNoKey());
        $this->assertSame(3, $doc->revision);
        $this->assertSame('2026-12-14 22:00:00', $doc->changedAt->format('Y-m-d H:i:s')); // UTC
        $this->assertSame('10.500', $doc->lines[0]->qty);
        $this->assertSame('525.00', $doc->lines[0]->weightKg);
        $this->assertSame('CUST-001', $doc->partner->code);
        $this->assertSame('SO:SO-1001', $doc->key());
    }

    public function test_unknown_fields_are_ignored_and_never_reach_the_snapshot_or_hash(): void
    {
        $clean = $this->erpDoc('SO', 'SO-1', 1, '2026-12-15T05:00:00+00:00');
        $dirty = $clean + ['priority' => 'urgent', 'entered_by' => 'x', 'status' => 'validated', 'secret' => 'S3CR3T'];
        $dirty['lines'][0]['volume_m3'] = 9;

        $a = $this->map($clean);
        $b = $this->map($dirty);

        $this->assertSame($a->rawHash, $b->rawHash);
        $this->assertStringNotContainsString('S3CR3T', json_encode($b->snapshot()));
        $this->assertArrayNotHasKey('priority', $b->snapshot());
    }

    public function test_invalid_payload_is_rejected_with_field_names_only(): void
    {
        $bad = $this->map($this->erpDoc('SO', 'SO-1', 1, '2026-12-15T05:00:00+00:00', [
            'lines' => [['description' => 'SECRET-PRODUCT', 'qty' => -5, 'uom' => 'bag']],
            'partner' => ['code' => str_repeat('x', 101)],
        ]));

        $this->assertInstanceOf(ErpRejectedDocument::class, $bad);
        $this->assertContains('lines.*.qty', $bad->fieldNames);
        $this->assertContains('partner.code', $bad->fieldNames);
        $this->assertStringNotContainsString('SECRET-PRODUCT', json_encode($bad));
        $this->assertTrue($bad->isIdentifiable());
        $this->assertSame('SO:SO-1', $bad->key());
    }

    public function test_limits(): void
    {
        $base = $this->erpDoc('SO', 'SO-1', 1, '2026-12-15T05:00:00+00:00');
        $cases = [
            'too many lines' => [['lines' => array_fill(0, 501, ['description' => 'a', 'qty' => 1, 'uom' => 'pcs'])], 'lines'],
            'qty above max' => [['lines' => [['description' => 'a', 'qty' => 1000001, 'uom' => 'pcs']]], 'lines.*.qty'],
            'qty four decimals' => [['lines' => [['description' => 'a', 'qty' => 1.2345, 'uom' => 'pcs']]], 'lines.*.qty'],
            'negative revision' => [['revision' => -1], 'revision'],
            'date before 2000' => [['changed_at' => '1999-12-31T00:00:00+00:00'], 'changed_at'],
            'needed_by far ahead' => [['needed_by' => '2040-01-01'], 'needed_by'],
            'remarks too long' => [['remarks' => str_repeat('a', 2001)], 'remarks'],
            'no lines (not cancelled)' => [['lines' => []], 'lines'],
        ];
        foreach ($cases as $name => [$override, $field]) {
            $result = $this->map(array_merge($base, $override));
            $this->assertInstanceOf(ErpRejectedDocument::class, $result, $name);
            $this->assertContains($field, $result->fieldNames, $name);
        }
        // A cancelled document may arrive without lines.
        $this->assertInstanceOf(ErpDocument::class, $this->map(array_merge($base, ['lines' => [], 'cancelled' => true])));
    }

    public function test_control_characters_are_stripped_and_html_is_kept_inert_as_text(): void
    {
        $doc = $this->map($this->erpDoc('SO', 'SO-1', 1, '2026-12-15T05:00:00+00:00', ['remarks' => "a\x00b\x07c <script>alert(1)</script>"]));

        $this->assertSame('abc <script>alert(1)</script>', $doc->remarks); // text only; the UI escapes on output
    }

    public function test_document_type_mapping_comes_from_config(): void
    {
        $mapper = app(ErpRequestMapper::class);

        $this->assertSame('DLV', $mapper->requestTypeCode('SO'));
        $this->assertSame('PUP', $mapper->requestTypeCode('PO'));
        $this->assertNull($mapper->requestTypeCode('ZZ'));
        config(['erp.doc_types' => ['SO' => 'DLV', 'PO' => 'PUP', 'TR' => 'DLV']]);
        $this->assertSame('DLV', $mapper->requestTypeCode('TR'));
    }

    public function test_request_draft_marks_missing_fields_and_never_sets_priority(): void
    {
        $mapper = app(ErpRequestMapper::class);

        $complete = $mapper->map($this->map($this->erpDoc('SO', 'SO-1', 1, '2026-12-15T05:00:00+00:00')));
        $this->assertTrue($complete->isComplete());
        $this->assertArrayNotHasKey('priority', $complete->attributes);
        $this->assertArrayNotHasKey('requested_priority', $complete->attributes);

        config(['erp.default_department_code' => null]);
        $unknown = $mapper->map($this->map($this->erpDoc('PO', 'PO-1', 1, '2026-12-15T05:00:00+00:00', ['partner' => ['code' => 'NOPE']])));
        $this->assertSame(['department_id', 'locations.0.location_id'], $unknown->missing);
    }
}
