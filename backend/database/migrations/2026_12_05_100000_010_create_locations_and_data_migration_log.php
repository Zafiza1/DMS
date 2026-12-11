<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Migration 010 (T-039, DATABASE-SCHEMA sections 4, 13 and 13.4): `locations` and `data_migration_log`.
 *
 * Schema only, no data: free-text stops become locations in migration 013 (T-041), which fills
 * `migration_key` and writes `data_migration_log`. Attribution FKs (created_by/updated_by) are RESTRICT
 * from the start (021 hardens the older tables the same way).
 *
 * Engine notes: type/source are a named CHECK on PostgreSQL (varchar(15)) and enum() on SQLite (its
 * schema builder renders enum as varchar + CHECK, the only way to add a CHECK there). The latitude and
 * longitude range CHECKs are PostgreSQL only (SQLite cannot add a CHECK outside create table through the
 * builder); the API validates the range on both. `erp_partner_code` is a plain unique index: several NULLs
 * are allowed on both engines.
 *
 * ROLLBACK: down() stops, and changes nothing, when another table still has rows pointing at
 * `locations` (run the 013 rollback and the later rollbacks first), or when `data_migration_log` still
 * holds rows that were not rolled back (the log is the only way to undo a data migration).
 */
return new class extends Migration
{
    private const TYPES = ['customer', 'supplier', 'warehouse', 'project_site', 'vendor', 'other'];

    private const SOURCES = ['master', 'request_form', 'migration'];

    public function up(): void
    {
        $pg = DB::getDriverName() === 'pgsql';

        Schema::create('locations', function (Blueprint $table) use ($pg) {
            $table->uuid('id')->primary();
            $table->string('code', 30)->unique();
            $table->string('name', 200);
            $pg ? $table->string('type', 15) : $table->enum('type', self::TYPES);
            $table->text('address');
            $table->string('city', 80)->nullable();
            $table->string('region', 80)->nullable()->index();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->string('contact_name', 120)->nullable(); // PII
            $table->string('contact_phone', 30)->nullable(); // PII
            $table->time('time_window_start')->nullable();
            $table->time('time_window_end')->nullable();
            $table->text('access_notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->string('erp_partner_code', 60)->nullable()->unique();
            $pg ? $table->string('source', 15)->default('master') : $table->enum('source', self::SOURCES)->default('master');
            $table->foreignUuid('created_via_request_id')->nullable()->constrained('distribution_requests')->nullOnDelete();
            $table->char('migration_key', 64)->nullable()->unique();
            $table->foreignUuid('created_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->foreignUuid('updated_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->index(['is_active', 'type']);
        });

        if ($pg) {
            DB::statement("ALTER TABLE locations ADD CONSTRAINT locations_type_check CHECK (type IN ('customer','supplier','warehouse','project_site','vendor','other'))");
            DB::statement("ALTER TABLE locations ADD CONSTRAINT locations_source_check CHECK (source IN ('master','request_form','migration'))");
            DB::statement('ALTER TABLE locations ADD CONSTRAINT locations_latitude_range CHECK (latitude IS NULL OR latitude BETWEEN -90 AND 90)');
            DB::statement('ALTER TABLE locations ADD CONSTRAINT locations_longitude_range CHECK (longitude IS NULL OR longitude BETWEEN -180 AND 180)');
        }

        Schema::create('data_migration_log', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('migration', 60);
            $table->string('entity_type', 40);
            $table->uuid('entity_id');
            $table->string('field', 40);
            $table->json('old_value')->nullable();
            $table->json('new_value')->nullable();
            $table->timestamp('migrated_at')->useCurrent();
            $table->timestamp('rolled_back_at')->nullable();

            $table->unique(['migration', 'entity_type', 'entity_id', 'field'], 'uq_dml_entity_field');
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('locations')) {
            foreach (Schema::getTables() as $other) {
                $name = $other['name'];
                if ($name === 'locations') {
                    continue;
                }
                foreach (Schema::getForeignKeys($name) as $fk) {
                    if ($fk['foreign_table'] !== 'locations') {
                        continue;
                    }
                    $query = DB::table($name);
                    foreach ($fk['columns'] as $column) {
                        $query->whereNotNull($column);
                    }
                    if ($query->exists()) {
                        throw new RuntimeException("Migration 010 down refused: {$name} still references locations. Run the 013 rollback (and later rollbacks) first.");
                    }
                }
            }
        }

        if (Schema::hasTable('data_migration_log') && DB::table('data_migration_log')->whereNull('rolled_back_at')->exists()) {
            throw new RuntimeException('Migration 010 down refused: data_migration_log holds rows that were not rolled back. Run the data migration rollbacks first.');
        }

        Schema::dropIfExists('data_migration_log');
        Schema::dropIfExists('locations');
    }
};
