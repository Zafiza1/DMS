<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Schema\ColumnDefinition;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Migration 011 (T-040, DATABASE-SCHEMA sections 5, 6 and 13): vehicle details, `vehicle_blocks`,
 * `vehicle_attachments`, crew columns, `crew_leaves`, `trip_readiness_warnings`, `shifts`, `app_settings`.
 *
 * Additive only: every new column on `vehicles` / `crew_members` is nullable, so existing rows migrate
 * without data. Date-scoped maintenance and downtime live in `vehicle_blocks` (FR-025); the global
 * `vehicles.status` is never changed here.
 *
 * DATA STEP (backfillBlocks): each vehicle whose `status` is `maintenance` or `downtime` gets ONE open
 * `vehicle_blocks` row (`origin='migration'`, `starts_at = now`, `created_by` NULL). Idempotent: a vehicle that
 * already has a migration block (open or cleared) or any open block is skipped, so a re-run adds none and a
 * block a Supervisor cleared is never reopened. Blocks are identified for rollback by `origin='migration'`.
 *
 * SEED (seedDefaults): shifts 1..3 (provisional until the fleet team answers Q-1) and the app_settings keys
 * with a documented default (`document_warning_days`, `checkin_opens_hours_before`, `daily_recheck_time`).
 * `checklist_critical_default` has no documented value (DB section 6), so it is NOT seeded: open question.
 * Both are insert-if-missing, so they never overwrite an edited value.
 *
 * Engine notes: value-set CHECKs are named CHECKs on PostgreSQL and enum() on SQLite. The row CHECKs that
 * span columns or change existing tables (year, odometer, contract dates, ends_at > starts_at, clear note
 * required, to_date >= from_date) are PostgreSQL only: SQLite cannot add a CHECK outside create table through
 * the schema builder (same limit as migration 010); the API validates them on both engines. Partial indexes
 * (`idx_vb_active_vehicle`, `uq_trw_open`) are created with DB::statement and work on both.
 * SQLite: `vehicles.home_depot_id` and `updated_by` are added with a raw native `ALTER TABLE ... ADD COLUMN ... REFERENCES ... ON DELETE
 * RESTRICT`. The schema builder would rebuild the table for a FK column and silently drop its enum CHECKs (`status`,
 * `ownership`), so it is not used for these two columns.
 * `vehicle_blocks.trip_checklist_id` has no FK yet: `trip_checklists` is created by 017 which adds it.
 *
 * ROLLBACK: down() drops the new tables and columns. It stops, and changes nothing, when `vehicle_blocks` holds rows with
 * origin other than `migration`, or `crew_leaves`, `vehicle_attachments` or `trip_readiness_warnings` hold any row (operational
 * data that cannot be rebuilt; migration-origin blocks alone may be dropped), and when another table still
 * has rows pointing at a table this migration created (roll back the later migrations first).
 */
return new class extends Migration
{
    private const BLOCK_TYPES = ['maintenance', 'downtime'];

    private const BLOCK_ORIGINS = ['manual', 'checklist', 'migration'];

    private const ATTACHMENT_KINDS = ['photo', 'stnk', 'kir', 'insurance', 'contract', 'other'];

    private const WARNING_RESOURCES = ['vehicle', 'crew'];

    private const NEW_TABLES = ['vehicle_blocks', 'vehicle_attachments', 'crew_leaves', 'trip_readiness_warnings', 'shifts', 'app_settings'];

    private const VEHICLE_COLUMNS = [
        'brand', 'model', 'year', 'colour', 'chassis_no', 'engine_no', 'stnk_no', 'kir_no', 'insurance_policy_no',
        'stnk_expires_on', 'kir_expires_on', 'insurance_expires_on', 'tax_due_on', 'fuel_type', 'odometer_km',
        'odometer_read_on', 'required_license_class', 'home_depot_id', 'gps_device_id', 'vendor_name', 'contract_no',
        'contract_from', 'contract_to', 'updated_by',
    ];

    private const CREW_COLUMNS = ['license_class', 'license_expires_on', 'id_number', 'photo_path'];

    private function pg(): bool
    {
        return DB::getDriverName() === 'pgsql';
    }

    /** varchar + named CHECK on PostgreSQL (added after create), enum() (varchar + CHECK) on SQLite. */
    private function valueSet(Blueprint $table, string $column, int $length, array $values): ColumnDefinition
    {
        return $this->pg() ? $table->string($column, $length) : $table->enum($column, $values);
    }

    private function addCheck(string $table, string $name, string $expression): void
    {
        if ($this->pg()) {
            DB::statement("ALTER TABLE {$table} ADD CONSTRAINT {$name} CHECK ({$expression})");
        }
    }

    private function inList(array $values): string
    {
        return implode(',', array_map(fn ($v) => "'{$v}'", $values));
    }

    public function up(): void
    {
        Schema::table('vehicles', function (Blueprint $table) {
            $table->string('brand', 60)->nullable();
            $table->string('model', 60)->nullable();
            $table->smallInteger('year')->nullable();
            $table->string('colour', 30)->nullable();
            $table->string('chassis_no', 40)->nullable();
            $table->string('engine_no', 40)->nullable();
            $table->string('stnk_no', 60)->nullable();
            $table->string('kir_no', 60)->nullable();
            $table->string('insurance_policy_no', 60)->nullable();
            $table->date('stnk_expires_on')->nullable()->index();
            $table->date('kir_expires_on')->nullable()->index();
            $table->date('insurance_expires_on')->nullable()->index();
            $table->date('tax_due_on')->nullable();
            $table->string('fuel_type', 20)->nullable();
            $table->integer('odometer_km')->nullable();
            $table->date('odometer_read_on')->nullable();
            $table->string('required_license_class', 10)->nullable();
            if ($this->pg()) {
                $table->foreignUuid('home_depot_id')->nullable()->constrained('locations')->restrictOnDelete();
            }
            $table->string('gps_device_id', 60)->nullable();
            $table->string('vendor_name', 120)->nullable();
            $table->string('contract_no', 60)->nullable();
            $table->date('contract_from')->nullable();
            $table->date('contract_to')->nullable();
            if ($this->pg()) {
                $table->foreignUuid('updated_by')->nullable()->constrained('users')->restrictOnDelete();
            }
        });
        if (! $this->pg()) {
            // Native ADD COLUMN with an inline REFERENCES: keeps the table CHECKs (no Laravel table rebuild) and enforces RESTRICT.
            DB::statement('ALTER TABLE vehicles ADD COLUMN home_depot_id varchar NULL REFERENCES locations(id) ON DELETE RESTRICT');
            DB::statement('ALTER TABLE vehicles ADD COLUMN updated_by varchar NULL REFERENCES users(id) ON DELETE RESTRICT');
        }
        $this->addCheck('vehicles', 'vehicles_year_range', 'year IS NULL OR year BETWEEN 1980 AND 2100');
        $this->addCheck('vehicles', 'vehicles_odometer_nonneg', 'odometer_km IS NULL OR odometer_km >= 0');
        $this->addCheck('vehicles', 'vehicles_contract_order', 'contract_from IS NULL OR contract_to IS NULL OR contract_to >= contract_from');

        Schema::create('vehicle_blocks', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('vehicle_id')->constrained('vehicles')->restrictOnDelete();
            $this->valueSet($table, 'block_type', 12, self::BLOCK_TYPES);
            $table->timestamp('starts_at');
            $table->timestamp('ends_at')->nullable(); // exclusive; NULL = open until cleared
            $table->string('reason', 255);
            $this->valueSet($table, 'origin', 12, self::BLOCK_ORIGINS);
            $table->uuid('trip_checklist_id')->nullable(); // FK to trip_checklists is added by migration 017
            $table->foreignUuid('created_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('cleared_at')->nullable();
            $table->foreignUuid('cleared_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->text('clear_note')->nullable();
            $table->timestamps();

            $table->index(['vehicle_id', 'starts_at']);
        });
        DB::statement('CREATE INDEX idx_vb_active_vehicle ON vehicle_blocks (vehicle_id) WHERE cleared_at IS NULL');
        if ($this->pg()) {
            $this->addCheck('vehicle_blocks', 'vehicle_blocks_type_check', 'block_type IN ('.$this->inList(self::BLOCK_TYPES).')');
            $this->addCheck('vehicle_blocks', 'vehicle_blocks_origin_check', 'origin IN ('.$this->inList(self::BLOCK_ORIGINS).')');
        }
        $this->addCheck('vehicle_blocks', 'vehicle_blocks_end_after_start', 'ends_at IS NULL OR ends_at > starts_at');
        $this->addCheck('vehicle_blocks', 'vehicle_blocks_clear_needs_note', 'cleared_at IS NULL OR clear_note IS NOT NULL');

        Schema::create('vehicle_attachments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('vehicle_id')->constrained('vehicles')->cascadeOnDelete();
            $this->valueSet($table, 'kind', 12, self::ATTACHMENT_KINDS);
            $table->string('file_path', 500);
            $table->string('mime', 100);
            $table->unsignedBigInteger('size_bytes');
            $table->string('original_name', 255);
            $table->foreignUuid('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['vehicle_id', 'kind']);
        });
        if ($this->pg()) {
            $this->addCheck('vehicle_attachments', 'vehicle_attachments_kind_check', 'kind IN ('.$this->inList(self::ATTACHMENT_KINDS).')');
        }

        Schema::table('crew_members', function (Blueprint $table) {
            $table->string('license_class', 10)->nullable();
            $table->date('license_expires_on')->nullable()->index();
            $table->text('id_number')->nullable(); // PII, encrypted cast (APP_KEY); migration 022 handles legacy values
            $table->string('photo_path', 500)->nullable(); // PII, private disk
        });

        Schema::create('crew_leaves', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('crew_member_id')->constrained('crew_members')->cascadeOnDelete();
            $table->date('from_date');
            $table->date('to_date'); // inclusive whole days
            $table->string('reason', 255)->nullable(); // may reveal health reasons: PII, sensitive
            $table->foreignUuid('created_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->index(['crew_member_id', 'from_date', 'to_date']);
        });
        $this->addCheck('crew_leaves', 'crew_leaves_date_order', 'to_date >= from_date');

        Schema::create('trip_readiness_warnings', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('trip_id')->constrained('trips')->cascadeOnDelete();
            $this->valueSet($table, 'resource_type', 8, self::WARNING_RESOURCES);
            $table->uuid('resource_id'); // vehicle or crew id, by resource_type (no FK: two parents)
            $table->string('code', 40);
            $table->string('document', 12); // stnk, kir, insurance, contract, sim; NOT NULL so the open-unique key dedupes
            $table->date('expires_on')->nullable();
            $table->timestamp('raised_at')->useCurrent();
            $table->timestamp('resolved_at')->nullable();

            $table->index('trip_id');
            $table->index(['resolved_at', 'raised_at']);
        });
        DB::statement('CREATE UNIQUE INDEX uq_trw_open ON trip_readiness_warnings (trip_id, resource_id, code, document) WHERE resolved_at IS NULL');
        if ($this->pg()) {
            $this->addCheck('trip_readiness_warnings', 'trip_readiness_warnings_resource_check', 'resource_type IN ('.$this->inList(self::WARNING_RESOURCES).')');
        }

        Schema::create('shifts', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('code', 20)->unique();
            $table->string('label', 60);
            $table->time('starts_at');
            $table->time('ends_at'); // not after starts_at = crosses midnight
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('app_settings', function (Blueprint $table) {
            $table->string('key', 60)->primary();
            $table->json('value');
            $table->foreignUuid('updated_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('updated_at')->useCurrent();
        });

        $this->seedDefaults();
        $this->backfillBlocks();
    }

    /** Provisional shifts and the documented setting defaults; insert-if-missing, never overwrites. */
    public function seedDefaults(): void
    {
        $now = now();
        $shifts = [['1', 'Shift 1', '06:00:00', '14:00:00'], ['2', 'Shift 2', '14:00:00', '22:00:00'], ['3', 'Shift 3', '22:00:00', '06:00:00']];
        foreach ($shifts as [$code, $label, $start, $end]) {
            DB::table('shifts')->insertOrIgnore([
                'id' => (string) Str::uuid(), 'code' => $code, 'label' => $label, 'starts_at' => $start, 'ends_at' => $end,
                'is_active' => true, 'created_at' => $now, 'updated_at' => $now,
            ]);
        }

        $settings = ['document_warning_days' => 30, 'checkin_opens_hours_before' => 3, 'daily_recheck_time' => '01:00'];
        foreach ($settings as $key => $value) {
            DB::table('app_settings')->insertOrIgnore(['key' => $key, 'value' => json_encode($value), 'updated_at' => $now]);
        }
    }

    /** Opens one block per maintenance/downtime vehicle. Returns the number of blocks created. Idempotent. */
    public function backfillBlocks(): int
    {
        $created = 0;
        DB::table('vehicles')->whereIn('status', self::BLOCK_TYPES)->orderBy('id')->chunk(200, function ($vehicles) use (&$created) {
            foreach ($vehicles as $vehicle) {
                $blocked = DB::table('vehicle_blocks')->where('vehicle_id', $vehicle->id)
                    ->where(fn ($q) => $q->where('origin', 'migration')->orWhereNull('cleared_at'))
                    ->exists();
                if ($blocked) {
                    continue;
                }
                $now = now();
                DB::table('vehicle_blocks')->insert([
                    'id' => (string) Str::uuid(), 'vehicle_id' => $vehicle->id, 'block_type' => $vehicle->status,
                    'starts_at' => $now, 'ends_at' => null, 'reason' => '[migrasi] status kendaraan: '.$vehicle->status,
                    'origin' => 'migration', 'created_by' => null, 'created_at' => $now, 'updated_at' => $now,
                ]);
                $created++;
            }
        });

        return $created;
    }

    /** Operational data cannot be rebuilt: stop before dropping anything. Migration-origin blocks alone may be dropped. */
    private function refuseWhenOperationalDataExists(): void
    {
        if (Schema::hasTable('vehicle_blocks') && DB::table('vehicle_blocks')->where('origin', '<>', 'migration')->exists()) {
            throw new RuntimeException('Migration 011 down refused: vehicle_blocks holds manual or checklist blocks. Export or clear them first.');
        }
        foreach (['crew_leaves', 'vehicle_attachments', 'trip_readiness_warnings'] as $table) {
            if (Schema::hasTable($table) && DB::table($table)->exists()) {
                throw new RuntimeException("Migration 011 down refused: {$table} holds rows. Export or clear them first.");
            }
        }
    }

    public function down(): void
    {
        $this->refuseWhenOperationalDataExists();
        foreach (self::NEW_TABLES as $name) {
            if (! Schema::hasTable($name)) {
                continue;
            }
            foreach (Schema::getTables() as $other) {
                foreach (Schema::getForeignKeys($other['name']) as $fk) {
                    if ($fk['foreign_table'] !== $name || $other['name'] === $name) {
                        continue;
                    }
                    $query = DB::table($other['name']);
                    foreach ($fk['columns'] as $column) {
                        $query->whereNotNull($column);
                    }
                    if ($query->exists()) {
                        throw new RuntimeException("Migration 011 down refused: {$other['name']} still references {$name}. Roll back the later migrations first.");
                    }
                }
            }
        }

        foreach (array_reverse(self::NEW_TABLES) as $name) {
            Schema::dropIfExists($name);
        }

        if (Schema::hasTable('crew_members')) {
            Schema::table('crew_members', function (Blueprint $table) {
                $table->dropIndex(['license_expires_on']);
            });
            Schema::table('crew_members', fn (Blueprint $table) => $table->dropColumn(self::CREW_COLUMNS));
        }

        if (Schema::hasTable('vehicles')) {
            if ($this->pg()) {
                foreach (['vehicles_year_range', 'vehicles_odometer_nonneg', 'vehicles_contract_order'] as $constraint) {
                    DB::statement("ALTER TABLE vehicles DROP CONSTRAINT IF EXISTS {$constraint}");
                }
            }
            Schema::table('vehicles', function (Blueprint $table) {
                if ($this->pg()) {
                    $table->dropForeign(['home_depot_id']);
                    $table->dropForeign(['updated_by']);
                }
                $table->dropIndex(['stnk_expires_on']);
                $table->dropIndex(['kir_expires_on']);
                $table->dropIndex(['insurance_expires_on']);
            });
            Schema::table('vehicles', fn (Blueprint $table) => $table->dropColumn(self::VEHICLE_COLUMNS));
        }
    }
};
