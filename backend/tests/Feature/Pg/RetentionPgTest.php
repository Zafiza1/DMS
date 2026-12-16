<?php

namespace Tests\Feature\Pg;

use App\Domain\Field\Models\FieldUpload;
use App\Domain\Fleet\Models\AppSetting;
use App\Domain\Planning\Models\Trip;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Group;
use Tests\Support\PgTestCase;

/**
 * T-085: the owner retention path on PostgreSQL (migration 021 triggers). Runs in the owner pass (default connection =
 * dms_owner) inside a rolled-back transaction, so the command uses the default connection; the dms_app refusal is proven
 * by a second connection that cannot even see the uncommitted rows, so its DELETE grant check is what fails.
 */
#[Group('pgsql')]
#[Group('pg-owner')]
class RetentionPgTest extends PgTestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        foreach (['photos_days' => 365, 'signatures_days' => 730, 'erp_items_days' => 90] as $k => $v) {
            AppSetting::updateOrCreate(['key' => 'retention.'.$k], ['value' => $v]);
        }
    }

    private function upload(int $daysAgo, string $kind, string $tripStatus = 'closed'): FieldUpload
    {
        $trip = Trip::factory()->create(['status' => $tripStatus]);
        $up = $kind === 'photo' ? FieldUpload::factory() : FieldUpload::factory()->signature();
        $up = $up->create(['trip_id' => $trip->id, 'received_at' => now()->subDays($daysAgo)]);
        Storage::disk('local')->put($up->storage_path, 'x');

        return $up;
    }

    public function test_past_horizon_deleted_as_owner(): void
    {
        config(['retention.connection' => config('database.default')]);
        $photoOld = $this->upload(400, 'photo');
        $photoNew = $this->upload(100, 'photo');
        $sigMid = $this->upload(400, 'signature'); // 24 months for signatures: kept at 400 days
        $sigOld = $this->upload(800, 'signature');
        $openTrip = $this->upload(800, 'photo', 'in_transit');

        $this->assertSame(0, Artisan::call('dms:retention-uploads'));

        $exists = fn (FieldUpload $u) => DB::table('field_uploads')->where('id', $u->id)->exists();
        $this->assertFalse($exists($photoOld));
        $this->assertFalse(Storage::disk('local')->exists($photoOld->storage_path));
        $this->assertTrue($exists($photoNew));
        $this->assertTrue($exists($sigMid));
        $this->assertFalse($exists($sigOld));
        $this->assertTrue($exists($openTrip), 'open trips are never pruned');
        $this->assertTrue(DB::table('audit_logs')->where('action', 'retention.photos_deleted')->exists());
    }

    public function test_erp_items_past_horizon_deleted_as_owner(): void
    {
        config(['retention.connection' => config('database.default')]);
        DB::table('erp_connections')->insertOrIgnore(['id' => (string) Str::uuid(), 'system' => 'ERP-RP', 'base_url' => 'https://erp.example.test', 'auth_type' => 'bearer']);
        DB::table('erp_sync_runs')->insert(['id' => $run = (string) Str::uuid(), 'system' => 'ERP-RP', 'trigger' => 'schedule', 'status' => 'succeeded']);
        foreach ([200 => 'old', 10 => 'new'] as $days => $doc) {
            DB::table('erp_sync_run_items')->insert(['id' => (string) Str::uuid(), 'run_id' => $run, 'doc_type' => 'SO', 'doc_no' => $doc, 'outcome' => 'created', 'created_at' => now()->subDays($days)]);
        }

        $this->assertSame(0, Artisan::call('dms:retention-logs'));

        $this->assertSame(['new'], DB::table('erp_sync_run_items')->where('run_id', $run)->pluck('doc_no')->all());
    }

    public function test_app_role_cannot_delete_pg(): void
    {
        $old = $this->upload(800, 'photo');
        config(['retention.connection' => 'pgsql_app']);

        $this->assertSame(1, Artisan::call('dms:retention-uploads'), 'dms_app is refused (grant or trigger)');

        $this->assertTrue(DB::table('field_uploads')->where('id', $old->id)->exists());
        $this->assertTrue(Storage::disk('local')->exists($old->storage_path));
    }
}
