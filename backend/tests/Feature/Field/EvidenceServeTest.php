<?php

namespace Tests\Feature\Field;

use App\Domain\Field\Models\FieldUpload;
use App\Domain\Identity\Models\Role;
use App\Domain\Planning\Models\Trip;
use App\Domain\Planning\Models\TripStop;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Tests\Feature\Field\Auth\FieldAuthTestCase;

/** T-075 (SR-47): `GET /trips/{id}/evidence/{uploadId}`: web token, role, `nosniff`, fixed content type. */
class EvidenceServeTest extends FieldAuthTestCase
{
    private Trip $trip;

    private FieldUpload $photo;

    private FieldUpload $signature;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $driver = $this->driver();
        $token = $this->fieldToken($driver);
        $this->trip = Trip::factory()->create(['driver_id' => $driver->id]);
        $stop = TripStop::create(['trip_id' => $this->trip->id, 'seq' => 1, 'role' => 'delivery', 'label' => 'A']);
        $this->photo = $this->storeUpload($token, $stop, 'photo', FieldUploadTest::image('jpeg'), 'foto.jpg');
        $this->signature = $this->storeUpload($token, $stop, 'signature', FieldUploadTest::image('png', 300, 100), 'ttd.png');
    }

    private function storeUpload(string $token, TripStop $stop, string $kind, string $bytes, string $name): FieldUpload
    {
        $this->app['auth']->forgetGuards();
        $id = self::uuid();
        $this->post('/api/v1/field/uploads', [
            'client_upload_id' => $id, 'trip_id' => $stop->trip_id, 'stop_id' => $stop->id, 'kind' => $kind,
            'file' => UploadedFile::fake()->createWithContent($name, $bytes),
        ], ['Authorization' => 'Bearer '.$token, 'X-Device-Id' => self::DEVICE, 'Accept' => 'application/json'])->assertCreated();

        return FieldUpload::where('client_upload_id', $id)->firstOrFail();
    }

    private function fetch(string $token, ?string $trip = null, ?string $upload = null): TestResponse
    {
        $this->app['auth']->forgetGuards();

        return $this->getJson('/api/v1/trips/'.($trip ?? $this->trip->id).'/evidence/'.($upload ?? $this->photo->id), ['Authorization' => 'Bearer '.$token]);
    }

    public function test_roles(): void
    {
        foreach ([Role::SUPERVISOR, Role::MANAGER, Role::SUPER_ADMIN] as $i => $role) {
            [, $web] = $this->webToken($role, "u{$i}@example.test");
            $this->fetch($web)->assertOk();
        }
        [, $admin] = $this->webToken(Role::DIST_ADMIN, 'admin@example.test');
        $this->fetch($admin)->assertForbidden();
        // Even for an upload that does not exist: the role is judged first.
        $this->fetch($admin, null, self::uuid())->assertForbidden();

        // A field token is refused on the office route, and nobody anonymous gets in.
        $this->fetch($this->fieldToken($this->driver(Role::HELPER, 'siti.helper@example.test'), self::OTHER_DEVICE))->assertForbidden();
        $this->app['auth']->forgetGuards();
        $this->getJson('/api/v1/trips/'.$this->trip->id.'/evidence/'.$this->photo->id)->assertUnauthorized();
    }

    public function test_nosniff(): void
    {
        [, $web] = $this->webToken();
        $res = $this->fetch($web)->assertOk();

        $res->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringContainsString('no-store', (string) $res->headers->get('Cache-Control'));
        $this->assertStringStartsWith('inline', (string) $res->headers->get('Content-Disposition'));
        $this->assertStringNotContainsString('storage', (string) $res->headers->get('Content-Disposition'));
        // T-075 security review F4: opened directly in a browser, the file can run nothing and load nothing.
        $this->assertSame("default-src 'none'; img-src 'self'; sandbox", $res->headers->get('Content-Security-Policy'));
    }

    public function test_private_disk_has_no_second_serving_path(): void
    {
        // T-075 security review F2: evidence is served only through the policy-checked route above.
        $this->assertFalse((bool) config('filesystems.disks.local.serve'));
        $this->assertFalse(app('router')->getRoutes()->hasNamedRoute('storage.local'));
    }

    public function test_content_type_fixed(): void
    {
        [, $web] = $this->webToken();

        $this->fetch($web)->assertHeader('Content-Type', 'image/jpeg');
        $this->fetch($web, null, $this->signature->id)->assertHeader('Content-Type', 'image/png');
        // The type is the stored one (the file is addressed by id, never by a client-supplied name).
        $this->fetch($web)->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    public function test_other_users_upload_404(): void
    {
        [, $web] = $this->webToken();
        $otherTrip = Trip::factory()->create();

        $this->fetch($web, $otherTrip->id)->assertNotFound()->assertJsonPath('error.code', 'NOT_FOUND');
        $this->fetch($web, null, self::uuid())->assertNotFound();
        Storage::disk('local')->delete($this->photo->storage_path);
        $this->fetch($web)->assertNotFound();
        $this->getJson('/api/v1/trips/not-a-uuid/evidence/'.$this->photo->id, ['Authorization' => 'Bearer '.$web])->assertNotFound();
    }
}
