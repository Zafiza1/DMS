<?php

namespace Tests\Feature;

use App\Domain\Identity\Models\Role;
use App\Domain\Requests\Models\RequestAttachment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\Support\IntakeFixtures;
use Tests\TestCase;

/** Attachments of a request (T-056, API-SPEC 5.1): PDF/JPEG/PNG/WebP by content, 10 MB, 5 per request, images re-encoded. */
class RequestAttachmentTest extends TestCase
{
    use IntakeFixtures, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->setUpIntake();
    }

    private function pdf(string $name = 'memo.pdf'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF\n");
    }

    /** A real JPEG with trailing junk after the end-of-image marker: re-encoding must drop it. */
    private function jpegWithPayload(string $name = 'foto.jpg'): UploadedFile
    {
        $image = imagecreatetruecolor(40, 30);
        ob_start();
        imagejpeg($image);
        $bytes = ob_get_clean();

        return UploadedFile::fake()->createWithContent($name, $bytes.'<?php system($_GET["c"]); ?>');
    }

    private function upload(string $id, UploadedFile $file, ?string $purpose = null, $as = null)
    {
        return $this->actingAs($as ?? $this->admin)->post(
            "/api/v1/requests/{$id}/attachments",
            array_filter(['file' => $file, 'purpose' => $purpose]),
            ['Accept' => 'application/json'],
        );
    }

    public function test_pdf_is_stored_as_evidence_and_unlocks_submit_of_a_memo(): void
    {
        $draft = $this->createDraft(null, ['channel' => 'memo']);

        $this->upload($draft->id, $this->pdf())->assertCreated()
            ->assertJsonPath('data.mime', 'application/pdf')
            ->assertJsonPath('data.fileName', 'memo.pdf');
        $attachment = RequestAttachment::firstOrFail();
        $this->assertSame('evidence', $attachment->purpose);
        $this->assertSame($this->admin->id, $attachment->uploaded_by);
        Storage::disk('local')->assertExists($attachment->file_path);
        $this->assertStringNotContainsString('memo', $attachment->file_path, 'stored under a generated name');
        $this->assertDatabaseHas('audit_logs', ['action' => 'request.attachment_added', 'entity_id' => $draft->id]);

        $this->actingAs($this->admin)->postJson("/api/v1/requests/{$draft->id}/submit")->assertOk()->assertJsonPath('data.status', 'in_review');
        $this->actingAs($this->supervisor)->get("/api/v1/requests/attachments/{$attachment->id}/download")->assertOk();
    }

    public function test_an_attachment_with_purpose_other_is_not_evidence(): void
    {
        $draft = $this->createDraft(null, ['channel' => 'email']);

        $this->upload($draft->id, $this->pdf(), 'other')->assertCreated();
        $this->actingAs($this->admin)->postJson("/api/v1/requests/{$draft->id}/submit")
            ->assertStatus(422)->assertJsonPath('error.code', 'EVIDENCE_REQUIRED');
    }

    public function test_images_are_re_encoded_and_lose_appended_payloads(): void
    {
        $draft = $this->createDraft();

        $this->upload($draft->id, $this->jpegWithPayload())->assertCreated()->assertJsonPath('data.mime', 'image/jpeg');
        $stored = Storage::disk('local')->get(RequestAttachment::firstOrFail()->file_path);
        $this->assertStringNotContainsString('<?php', $stored);
        $this->assertNotFalse(@imagecreatefromstring($stored), 'still a valid image');
    }

    public function test_png_and_webp_are_accepted(): void
    {
        $draft = $this->createDraft();
        foreach (['png' => 'imagepng', 'webp' => 'imagewebp'] as $ext => $encoder) {
            ob_start();
            $encoder(imagecreatetruecolor(8, 8));
            $this->upload($draft->id, UploadedFile::fake()->createWithContent("scan.{$ext}", ob_get_clean()))
                ->assertCreated()->assertJsonPath('data.mime', "image/{$ext}");
        }
    }

    public function test_type_is_decided_by_content_not_by_name_or_declared_type(): void
    {
        $draft = $this->createDraft();

        $this->upload($draft->id, UploadedFile::fake()->createWithContent('akta.pdf', '<?php echo 1; ?>'))
            ->assertStatus(422)->assertJsonPath('error.code', 'VALIDATION_FAILED')
            ->assertJsonPath('error.details.0.issue', 'ATTACHMENT_TYPE_NOT_ALLOWED')
            ->assertJsonPath('error.details.0.message', 'Jenis berkas tidak diizinkan (hanya PDF, JPEG, PNG, WebP)');
        $this->upload($draft->id, UploadedFile::fake()->createWithContent('gambar.png', 'GIF89a not really'))
            ->assertStatus(422)->assertJsonPath('error.details.0.issue', 'ATTACHMENT_TYPE_NOT_ALLOWED');
        $this->upload($draft->id, UploadedFile::fake()->createWithContent('catatan.txt', 'plain text'))
            ->assertStatus(422)->assertJsonPath('error.details.0.issue', 'ATTACHMENT_TYPE_NOT_ALLOWED');
        // A header that claims PDF but is not one image-wise: a truncated PNG signature.
        $this->upload($draft->id, UploadedFile::fake()->createWithContent('rusak.png', "\x89PNG\r\n\x1a\nbroken"))
            ->assertStatus(422)->assertJsonPath('error.details.0.issue', 'ATTACHMENT_TYPE_NOT_ALLOWED');
        $this->assertSame(0, RequestAttachment::count());
    }

    public function test_ten_megabytes_is_the_limit(): void
    {
        $draft = $this->createDraft();
        $body = "%PDF-1.4\n".str_repeat('a', 10 * 1024 * 1024 - 9);

        $this->upload($draft->id, UploadedFile::fake()->createWithContent('pas.pdf', $body))->assertCreated();
        $this->upload($draft->id, UploadedFile::fake()->createWithContent('besar.pdf', $body.'a'))
            ->assertStatus(422)->assertJsonPath('error.details.0.issue', 'ATTACHMENT_TOO_LARGE')
            ->assertJsonPath('error.details.0.message', 'Berkas terlalu besar (maks. 10 MB)');
    }

    public function test_five_attachments_per_request(): void
    {
        $draft = $this->createDraft();
        foreach (range(1, 5) as $i) {
            $this->upload($draft->id, $this->pdf("bukti{$i}.pdf"))->assertCreated();
        }

        $this->upload($draft->id, $this->pdf('keenam.pdf'))
            ->assertStatus(422)->assertJsonPath('error.details.0.issue', 'ATTACHMENT_LIMIT_REACHED')
            ->assertJsonPath('error.details.0.message', 'Jumlah lampiran sudah penuh (maks. 5 per request)');
        $this->assertSame(5, RequestAttachment::count());
    }

    public function test_client_file_name_is_display_text_only(): void
    {
        $draft = $this->createDraft();

        $this->upload($draft->id, $this->pdf('../../etc/pass:wd.pdf'))->assertCreated();
        $name = RequestAttachment::firstOrFail()->original_name;
        $this->assertStringNotContainsString('/', $name);
        $this->assertStringNotContainsString(':', $name);
        $this->assertStringEndsWith('.pdf', $name);
    }

    public function test_only_the_editing_admin_attaches_and_only_in_draft_or_revision(): void
    {
        $draft = $this->createDraft();

        $this->upload($draft->id, $this->pdf(), null, $this->otherAdmin)->assertForbidden();
        $this->upload($draft->id, $this->pdf(), null, $this->supervisor)->assertForbidden();
        $this->upload($draft->id, $this->pdf(), 'wrong')->assertStatus(422);
        $this->actingAs($this->admin)->postJson("/api/v1/requests/{$draft->id}/submit")->assertOk();
        $this->upload($draft->id, $this->pdf())->assertStatus(409)->assertJsonPath('error.code', 'REQUEST_STATE_INVALID');
        $this->assertSame(0, RequestAttachment::count());
    }

    public function test_a_pdf_must_start_with_the_pdf_signature(): void
    {
        $draft = $this->createDraft();

        // finfo recognises this as a PDF; the prefix check is what refuses the leading junk.
        $this->upload($draft->id, UploadedFile::fake()->createWithContent('licin.pdf', "junk\n%PDF-1.4\n1 0 obj<<>>endobj\n%%EOF\n"))
            ->assertStatus(422)->assertJsonPath('error.details.0.issue', 'ATTACHMENT_TYPE_NOT_ALLOWED');
        $this->assertSame(0, RequestAttachment::count());
    }

    public function test_a_pdf_that_is_also_markup_is_refused_and_svg_too(): void
    {
        $draft = $this->createDraft();

        $this->upload($draft->id, UploadedFile::fake()->createWithContent('poliglot.pdf', "%PDF-1.4\n<html><script>alert(1)</script></html>\n%%EOF\n"))
            ->assertStatus(422)->assertJsonPath('error.details.0.issue', 'ATTACHMENT_TYPE_NOT_ALLOWED');
        $this->upload($draft->id, UploadedFile::fake()->createWithContent('gambar.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>1</script></svg>'))
            ->assertStatus(422)->assertJsonPath('error.details.0.issue', 'ATTACHMENT_TYPE_NOT_ALLOWED');
    }

    public function test_a_small_file_with_huge_dimensions_is_refused_before_decoding(): void
    {
        $draft = $this->createDraft();
        // Header-only JPEG declaring 5000x5000 (25 MP, above the 16 MP budget). Building it with GD would itself
        // allocate ~100 MB and kill the default 128M test process; the point is that the service refuses on the header.
        $bytes = "\xFF\xD8"
            ."\xFF\xE0\x00\x10JFIF\x00\x01\x01\x00\x00\x01\x00\x01\x00\x00"
            ."\xFF\xC0\x00\x11\x08".pack('nn', 5000, 5000)."\x03\x01\x22\x00\x02\x11\x01\x03\x11\x01"
            ."\xFF\xD9";
        $this->assertLessThan(1024 * 1024, strlen($bytes));

        $this->upload($draft->id, UploadedFile::fake()->createWithContent('raksasa.jpg', $bytes))
            ->assertStatus(422)->assertJsonPath('error.code', 'VALIDATION_FAILED')
            ->assertJsonPath('error.details.0.issue', 'ATTACHMENT_TOO_LARGE');
        $this->assertSame(0, RequestAttachment::count());
    }

    public function test_download_needs_request_view_and_is_forced_and_nosniff(): void
    {
        $draft = $this->createDraft();
        $this->upload($draft->id, $this->pdf())->assertCreated();
        $attachment = RequestAttachment::firstOrFail();
        $helper = $this->userWithRoles([Role::HELPER]);

        $this->actingAs($helper)->get("/api/v1/requests/attachments/{$attachment->id}/download")->assertForbidden();
        $response = $this->actingAs($this->supervisor)->get("/api/v1/requests/attachments/{$attachment->id}/download")
            ->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringStartsWith('attachment', (string) $response->headers->get('Content-Disposition'));
    }

    public function test_bidi_and_control_characters_are_stripped_from_the_file_name(): void
    {
        $draft = $this->createDraft();

        $this->upload($draft->id, $this->pdf("faktur\u{202E}fdp.exe\u{200B}x\u{2066}.pdf"))->assertCreated();
        $name = RequestAttachment::firstOrFail()->original_name;
        $this->assertDoesNotMatchRegularExpression('/[\p{Cc}\p{Cf}]/u', $name);
        $this->assertStringEndsWith('.pdf', $name);
    }

    public function test_an_upload_to_an_erp_draft_counts_as_completion(): void
    {
        $erp = $this->erpDraft(['channel' => 'memo']);
        $multi = $this->userWithRoles([Role::DIST_ADMIN, Role::SUPERVISOR]);

        $this->upload($erp->id, $this->pdf(), null, $multi)->assertCreated();
        $row = DB::table('distribution_requests')->where('id', $erp->id)->first();
        $this->assertSame($multi->id, $row->completed_by);
        $this->assertNotNull($row->last_human_edit_at);
    }

    public function test_a_missing_file_is_a_validation_error(): void
    {
        $draft = $this->createDraft();

        $this->actingAs($this->admin)->postJson("/api/v1/requests/{$draft->id}/attachments", [])
            ->assertStatus(422)->assertJsonValidationErrors(['file']);
    }
}
