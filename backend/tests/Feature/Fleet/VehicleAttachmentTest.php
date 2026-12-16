<?php

namespace Tests\Feature\Fleet;

use App\Domain\Fleet\Models\Vehicle;
use App\Domain\Fleet\Models\VehicleAttachment;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\Group;

/** T-064: vehicle attachments obey the upload rules and their files are deleted with them (T-040 QA review). */
class VehicleAttachmentTest extends VehicleTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake(VehicleAttachment::DISK);
    }

    private function upload(Vehicle $vehicle, UploadedFile $file, string $type = 'stnk', string $role = 'supervisor')
    {
        return $this->as($role)->post("/api/v1/vehicles/{$vehicle->id}/documents", ['type' => $type, 'file' => $file], ['Accept' => 'application/json']);
    }

    public function test_upload_stores_the_file_and_audits(): void
    {
        $vehicle = Vehicle::factory()->create();

        $id = $this->upload($vehicle, UploadedFile::fake()->create('stnk.pdf', 100, 'application/pdf'))->assertCreated()->assertJsonPath('data.type', 'stnk')->json('data.id');

        $attachment = VehicleAttachment::findOrFail($id);
        Storage::disk(VehicleAttachment::DISK)->assertExists($attachment->file_path);
        $this->assertStringStartsWith("vehicles/{$vehicle->id}/", $attachment->file_path);
        $this->assertDatabaseHas('audit_logs', ['action' => 'vehicle.document_attached', 'entity_id' => $vehicle->id]);
        $this->as('manager')->get("/api/v1/vehicles/{$vehicle->id}/documents/{$id}")->assertOk();
        $this->as('manager')->getJson("/api/v1/vehicles/{$vehicle->id}")->assertJsonPath('data.documents.0.attachments.0.id', $id);
    }

    public function test_upload_rules(): void
    {
        $vehicle = Vehicle::factory()->create();

        $this->upload($vehicle, UploadedFile::fake()->create('big.pdf', 10241, 'application/pdf'))->assertUnprocessable();
        $this->upload($vehicle, UploadedFile::fake()->create('run.exe', 10, 'application/x-msdownload'))->assertUnprocessable();
        $this->upload($vehicle, UploadedFile::fake()->create('x.pdf', 10, 'application/pdf'), 'nonsense')->assertUnprocessable();
        $this->upload($vehicle, UploadedFile::fake()->create('x.pdf', 10, 'application/pdf'), 'stnk', 'manager')->assertForbidden();
        $this->upload($vehicle, UploadedFile::fake()->create('x.pdf', 10, 'application/pdf'), 'stnk', 'distadmin')->assertForbidden();
        $this->assertSame(0, VehicleAttachment::count());
    }

    public function test_no_orphan_file_when_the_row_cannot_be_written(): void
    {
        $vehicle = Vehicle::factory()->create();
        VehicleAttachment::creating(fn () => throw new \RuntimeException('db down'));

        $this->upload($vehicle, UploadedFile::fake()->create('x.pdf', 10, 'application/pdf'))->assertStatus(500);

        $this->assertSame([], Storage::disk(VehicleAttachment::DISK)->allFiles());
    }

    public function test_deleting_an_attachment_removes_its_file(): void
    {
        $vehicle = Vehicle::factory()->create();
        $id = $this->upload($vehicle, UploadedFile::fake()->image('p.jpg'), 'photo')->assertCreated()->json('data.id');
        $path = VehicleAttachment::findOrFail($id)->file_path;

        $this->as('supervisor')->deleteJson("/api/v1/vehicles/{$vehicle->id}/documents/{$id}")->assertNoContent();

        Storage::disk(VehicleAttachment::DISK)->assertMissing($path);
        $this->assertDatabaseHas('audit_logs', ['action' => 'vehicle.document_removed', 'entity_id' => $vehicle->id]);
        $this->as('supervisor')->deleteJson("/api/v1/vehicles/{$vehicle->id}/documents/{$id}")->assertNotFound();
    }

    // Owner-only on PostgreSQL (S3 security review F2): ci/pg.sh runs it as dms_owner, the rest of the suite as dms_app.
    #[Group('pg-owner')]
    public function test_deleting_a_vehicle_removes_attachment_files(): void
    {
        $vehicle = Vehicle::factory()->create();
        $id = $this->upload($vehicle, UploadedFile::fake()->create('k.pdf', 10, 'application/pdf'), 'kir')->assertCreated()->json('data.id');
        $path = VehicleAttachment::findOrFail($id)->file_path;

        $vehicle->delete();

        Storage::disk(VehicleAttachment::DISK)->assertMissing($path);
        $this->assertSame(0, VehicleAttachment::count());
    }

    public function test_another_vehicles_attachment_is_not_reachable(): void
    {
        $mine = Vehicle::factory()->create();
        $other = Vehicle::factory()->create();
        $id = $this->upload($other, UploadedFile::fake()->create('k.pdf', 10, 'application/pdf'))->assertCreated()->json('data.id');

        $this->as('supervisor')->deleteJson("/api/v1/vehicles/{$mine->id}/documents/{$id}")->assertNotFound();
        $this->as('supervisor')->get("/api/v1/vehicles/{$mine->id}/documents/{$id}", ['Accept' => 'application/json'])->assertNotFound();
    }
}
