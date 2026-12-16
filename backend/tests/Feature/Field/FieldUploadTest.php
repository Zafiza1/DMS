<?php

namespace Tests\Feature\Field;

use App\Domain\Field\Models\FieldUpload;
use App\Domain\Field\Uploads\Services\FieldUploadService;
use App\Domain\Fleet\Models\CrewMember;
use App\Domain\Identity\Models\Role;
use App\Domain\Planning\Models\Trip;
use App\Domain\Planning\Models\TripCrew;
use App\Domain\Planning\Models\TripStop;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Tests\Feature\Field\Auth\FieldAuthTestCase;

/** T-075 (SR-47, API-SPEC 5.10 `POST /field/uploads`): type by content, header size check, limits, private storage. */
class FieldUploadTest extends FieldAuthTestCase
{
    private User $driver;

    private string $token;

    private Trip $trip;

    private TripStop $stop;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->driver = $this->driver();
        $this->token = $this->fieldToken($this->driver);
        [$this->trip, $this->stop] = $this->tripFor($this->driver);
    }

    /** @return array{0: Trip, 1: TripStop} */
    private function tripFor(User $driver): array
    {
        $trip = Trip::factory()->create(['driver_id' => $driver->id]);

        return [$trip, TripStop::create(['trip_id' => $trip->id, 'seq' => 1, 'role' => 'delivery', 'label' => 'Gudang A'])];
    }

    public static function image(string $type = 'jpeg', int $w = 40, int $h = 30): string
    {
        $image = imagecreatetruecolor($w, $h);
        ob_start();
        match ($type) {
            'png' => imagepng($image),
            'webp' => imagewebp($image),
            default => imagejpeg($image),
        };

        return (string) ob_get_clean();
    }

    /** @param array<string, mixed> $extra */
    protected function send(string $bytes, string $name = 'foto.jpg', array $extra = [], ?string $token = null): TestResponse
    {
        $this->app['auth']->forgetGuards();

        return $this->post('/api/v1/field/uploads', $extra + [
            'client_upload_id' => self::uuid(), 'trip_id' => $this->trip->id, 'stop_id' => $this->stop->id, 'kind' => 'photo',
            'file' => UploadedFile::fake()->createWithContent($name, $bytes),
        ], ['Authorization' => 'Bearer '.($token ?? $this->token), 'X-Device-Id' => self::DEVICE, 'Accept' => 'application/json']);
    }

    public function test_a_photo_is_stored_privately_under_a_random_name(): void
    {
        $res = $this->send(self::image())->assertCreated();
        $row = FieldUpload::firstOrFail();

        $this->assertSame($row->id, $res->json('uploadId'));
        $this->assertSame($row->size_bytes, $res->json('size'));
        $this->assertSame($this->driver->id, $row->user_id);
        $this->assertMatchesRegularExpression('#^field/'.$this->trip->id.'/[0-9a-f-]{36}\.jpg$#', $row->storage_path);
        Storage::disk('local')->assertExists($row->storage_path);
        $this->assertSame(hash('sha256', Storage::disk('local')->get($row->storage_path)), $row->sha256);
        $this->assertSame([40, 30], [$row->width, $row->height]);
        $this->assertArrayNotHasKey('storage_path', $row->toArray());
    }

    public function test_oversize_413(): void
    {
        $this->send(str_repeat('a', FieldUploadService::PHOTO_MAX_BYTES + 1))
            ->assertStatus(413)->assertJsonPath('error.code', 'UPLOAD_TOO_LARGE');
        $this->send(str_repeat('a', FieldUploadService::SIGNATURE_MAX_BYTES + 1), 'ttd.png', ['kind' => 'signature'])
            ->assertStatus(413)->assertJsonPath('error.code', 'UPLOAD_TOO_LARGE');
        $this->assertSame(0, FieldUpload::count());
    }

    public function test_wrong_type_415(): void
    {
        // The name and the declared type say JPEG; the bytes say PDF, SVG, plain text.
        foreach (["%PDF-1.4\n1 0 obj<<>>endobj\n%%EOF\n", '<svg xmlns="http://www.w3.org/2000/svg"/>', 'bukan gambar'] as $bytes) {
            $this->send($bytes, 'foto.jpg')->assertStatus(415)->assertJsonPath('error.code', 'UPLOAD_TYPE_NOT_ALLOWED');
        }
        // A signature is PNG only.
        $this->send(self::image('jpeg'), 'ttd.png', ['kind' => 'signature'])->assertStatus(415)->assertJsonPath('error.code', 'UPLOAD_TYPE_NOT_ALLOWED');
        $this->assertSame(0, FieldUpload::count());
    }

    public function test_polyglot_refused(): void
    {
        $this->send(self::image().'<?php system($_GET["c"]); ?>')->assertStatus(415)->assertJsonPath('error.code', 'UPLOAD_TYPE_NOT_ALLOWED');
        $this->send(self::image('png').'<script>alert(1)</script>', 'x.png')->assertStatus(415);
        // A GIF header with HTML behind it is not an allowed type at all.
        $this->send('GIF89a<html><script>1</script></html>', 'x.jpg')->assertStatus(415);
        $this->assertSame(0, FieldUpload::count());
    }

    public function test_photo_whose_image_data_happens_to_contain_markup_bytes_is_accepted(): void
    {
        // T-075 security review F1: compressed image data is near random, so a short marker such as `<?=` appears by
        // chance in real photos (about 10 % of 1.5 MB JPEGs). Only metadata and bytes after the image end are scanned.
        $bytes = (string) file_get_contents(base_path('tests/Fixtures/uploads/jpeg-with-short-marker.jpg'));
        $this->assertStringContainsString('<?=', $bytes, 'fixture must carry the marker inside the scan data');

        $this->send($bytes)->assertCreated();
    }

    public function test_markup_in_metadata_or_after_the_image_end_is_refused(): void
    {
        $jpeg = self::image();
        $comment = "\xFF\xFE".pack('n', 2 + strlen('<?= `id` ?>')).'<?= `id` ?>';
        $this->send(substr($jpeg, 0, 2).$comment.substr($jpeg, 2))->assertStatus(415); // JPEG COM segment, short marker

        $png = self::image('png');
        $text = 'Comment'."\0".'<svg onload=alert(1)>';
        $chunk = pack('N', strlen($text)).'tEXt'.$text.pack('N', crc32('tEXt'.$text));
        $this->send(substr($png, 0, 33).$chunk.substr($png, 33), 'x.png')->assertStatus(415); // PNG tEXt after IHDR

        $this->send(self::image('webp').'<html><body>x</body></html>', 'x.webp')->assertStatus(415); // after the RIFF end
        $this->assertSame(0, FieldUpload::count());
    }

    public function test_megapixel_header_refused(): void
    {
        // Header-only JPEG declaring 6000x5000 (30 MP): refused on the header, never decoded (building it with GD would kill the test process).
        $bytes = "\xFF\xD8\xFF\xE0\x00\x10JFIF\x00\x01\x01\x00\x00\x01\x00\x01\x00\x00"
            ."\xFF\xC0\x00\x11\x08".pack('nn', 5000, 6000)."\x03\x01\x22\x00\x02\x11\x01\x03\x11\x01\xFF\xD9";

        $this->send($bytes)->assertStatus(422)->assertJsonPath('error.code', 'UPLOAD_TYPE_NOT_ALLOWED')
            ->assertJsonPath('error.details.0.issue', 'IMAGE_TOO_LARGE');
        $this->assertSame(0, FieldUpload::count());
    }

    public function test_idempotent_by_client_id(): void
    {
        $id = self::uuid();
        $first = $this->send(self::image(), 'a.jpg', ['client_upload_id' => $id])->assertCreated();
        $again = $this->send(self::image('png'), 'b.png', ['client_upload_id' => $id])->assertOk();

        $this->assertSame($first->json('uploadId'), $again->json('uploadId'));
        $this->assertSame(1, FieldUpload::count());
        $this->assertCount(1, Storage::disk('local')->allFiles());
    }

    public function test_exif_stripped(): void
    {
        $jpeg = self::image();
        $exif = "\xFF\xE1".pack('n', 2 + 6 + 40)."Exif\x00\x00".str_pad('GPSLatitude-6.2088 SECRET-DEVICE-ID', 40, 'x');
        $withExif = substr($jpeg, 0, 2).$exif.substr($jpeg, 2);
        $this->assertStringContainsString('GPSLatitude', $withExif);

        $this->send($withExif)->assertCreated();
        $stored = Storage::disk('local')->get(FieldUpload::firstOrFail()->storage_path);

        $this->assertStringNotContainsString('Exif', $stored);
        $this->assertStringNotContainsString('GPSLatitude', $stored);
        $this->assertNotFalse(@imagecreatefromstring($stored));
    }

    public function test_traversal_name_safe(): void
    {
        $this->send(self::image(), '../../../public/shell.php.jpg')->assertCreated();
        $row = FieldUpload::firstOrFail();

        $this->assertStringNotContainsString('..', $row->storage_path);
        $this->assertStringNotContainsString('shell', $row->storage_path);
        $this->assertCount(1, Storage::disk('local')->allFiles());
        $this->assertSame([$row->storage_path], Storage::disk('local')->allFiles());
    }

    public function test_per_stop_limits(): void
    {
        for ($i = 0; $i < FieldUploadService::MAX_PHOTOS_PER_STOP; $i++) {
            $this->send(self::image())->assertCreated();
        }
        $this->send(self::image())->assertStatus(422)->assertJsonPath('error.code', 'UPLOAD_LIMIT_REACHED');

        $this->send(self::image('png', 600, 300), 'ttd.png', ['kind' => 'signature'])->assertCreated();
        $this->send(self::image('png', 600, 300), 'ttd2.png', ['kind' => 'signature'])->assertStatus(422)->assertJsonPath('error.code', 'UPLOAD_LIMIT_REACHED');
        $this->assertSame(7, FieldUpload::count());

        // Another stop has its own allowance; a signature above 600x300 is refused.
        $other = TripStop::create(['trip_id' => $this->trip->id, 'seq' => 2, 'role' => 'delivery', 'label' => 'Gudang B']);
        $this->send(self::image('png', 601, 300), 'ttd.png', ['kind' => 'signature', 'stop_id' => $other->id])
            ->assertStatus(422)->assertJsonPath('error.details.0.issue', 'SIGNATURE_TOO_LARGE');
        $this->send(self::image(), 'a.jpg', ['stop_id' => $other->id])->assertCreated();
    }

    public function test_only_the_assigned_user_and_the_trips_own_stop(): void
    {
        $other = $this->driver(Role::HELPER, 'siti.helper@example.test');
        [$otherTrip, $otherStop] = $this->tripFor($other);

        $this->send(self::image(), 'a.jpg', ['trip_id' => $otherTrip->id, 'stop_id' => $otherStop->id])->assertNotFound()->assertJsonPath('error.code', 'NOT_FOUND');
        // A stop of another trip under my own trip id.
        $this->send(self::image(), 'a.jpg', ['stop_id' => $otherStop->id])->assertNotFound();
        $this->send(self::image(), 'a.jpg')->assertCreated();
        $this->assertSame(1, FieldUpload::count());
    }

    public function test_crew_member_of_the_trip_may_upload_and_a_web_token_may_not(): void
    {
        $helper = $this->driver(Role::HELPER, 'siti.helper@example.test');
        $trip = Trip::factory()->create();
        $stop = TripStop::create(['trip_id' => $trip->id, 'seq' => 1, 'role' => 'delivery', 'label' => 'X']);
        TripCrew::create(['trip_id' => $trip->id, 'crew_member_id' => CrewMember::where('user_id', $helper->id)->value('id'), 'role' => 'helper']);

        $this->send(self::image(), 'a.jpg', ['trip_id' => $trip->id, 'stop_id' => $stop->id], $this->fieldToken($helper))->assertCreated();

        [, $web] = $this->webToken();
        $this->send(self::image(), 'a.jpg', [], $web)->assertForbidden();
    }
}
