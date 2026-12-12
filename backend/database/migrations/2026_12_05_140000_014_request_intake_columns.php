<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Schema\ColumnDefinition;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Migration 014 (T-042, DATABASE-SCHEMA sections 3.1, 3.2, 3.4 and 13): request intake columns.
 *
 * `distribution_requests`: source, entered_by, completed_by, submitted_by, requester_name, requester_contact,
 * channel, channel_ref, urgent_reason, the ERP key and sync columns, last_human_edit_at; `requester_user_id`
 * and `department_id` become nullable; the default status becomes `draft`; new indexes; the ERP partial unique
 * index `uq_dr_erp_key` (both engines). `request_attachments.purpose` and the table `request_warnings`.
 * Back-fill (safe to repeat): `entered_by = requester_user_id`, `submitted_by = requester_user_id` where
 * `submitted_at` is set. `is_emergency` and `emergency_reason` stay (deprecated, never dropped here).
 *
 * `request_locations.location_id` belongs to migration 013, not to this one: 014 never touches it and its
 * down() must not drop it (T-041 QA F2, DATABASE-SCHEMA 13).
 *
 * Engine notes: value-set CHECKs are named CHECKs on PostgreSQL and enum() on SQLite. Row CHECKs that span
 * columns or alter an existing table (`entered_by` for manual rows and NULL for ERP rows, the ERP key set and its absence on manual rows, `erp_revision >= 0`,
 * the `urgent_reason` length) are PostgreSQL only (SQLite cannot add a CHECK to an existing table without a
 * rebuild that would drop the others); the API enforces them there. On SQLite the nullability change
 * (a table rebuild by Laravel) runs first and the new columns are added afterwards with native ADD COLUMN,
 * foreign keys inline, so no CHECK is lost. `request_warnings.raised_by_run_id` is a plain uuid column here;
 * migration 016 adds its FK to `erp_sync_runs`.
 *
 * Rollback: down() drops what up() added. It stops with a message, changing nothing, when it could not put
 * the old shape back: a NULL `requester_user_id` or `department_id` exists (ERP rows; deleting or assigning
 * them is a manual decision), any ERP row exists, `request_warnings` holds rows, or `data_migration_log` has
 * live 015 rows (the 015 rollback needs `urgent_reason`; run `dms:migration-015-rollback` first).
 * Order: 015 procedure, then migrate:rollback of 015 and 014, then the 013 procedure.
 */
return new class extends Migration
{
    public const SOURCES = ['manual', 'erp'];

    public const CHANNELS = ['memo', 'email', 'whatsapp', 'phone', 'other'];

    public const PURPOSES = ['evidence', 'other'];

    public const SEVERITIES = ['warning', 'info'];

    public const WARNING_STATUSES = ['open', 'acknowledged', 'resolved'];

    private const NEW_COLUMNS = [
        'source', 'entered_by', 'completed_by', 'submitted_by', 'requester_name', 'requester_contact', 'channel',
        'channel_ref', 'urgent_reason', 'erp_system', 'erp_doc_type', 'erp_doc_no', 'erp_doc_no_display',
        'erp_revision', 'erp_payload_hash', 'erp_snapshot', 'last_human_edit_at',
    ];

    private const FK_COLUMNS = ['entered_by', 'completed_by', 'submitted_by'];

    private const INDEXES = [
        'idx_dr_source_status' => ['source', 'status'],
        'idx_dr_dept_created' => ['department_id', 'created_at'],
        'idx_dr_entered_created' => ['entered_by', 'created_at'],
        'idx_dr_created_at' => ['created_at'],
        'idx_dr_business_ref' => ['business_ref_no'],
    ];

    private function pg(): bool
    {
        return DB::getDriverName() === 'pgsql';
    }

    /** varchar + named CHECK on PostgreSQL (added later), enum() (varchar + CHECK) on SQLite. */
    private function valueSet(Blueprint $table, string $column, int $length, array $values): ColumnDefinition
    {
        return $this->pg() ? $table->string($column, $length) : $table->enum($column, $values);
    }

    private function inList(array $values): string
    {
        return implode(',', array_map(fn ($v) => "'{$v}'", $values));
    }

    private function addCheck(string $table, string $name, string $expression): void
    {
        if ($this->pg()) {
            DB::statement("ALTER TABLE {$table} ADD CONSTRAINT {$name} CHECK ({$expression})");
        }
    }

    public function up(): void
    {
        // 1. Nullability and default first: on SQLite this rebuilds the table, so it must precede the CHECK columns.
        Schema::table('distribution_requests', function (Blueprint $table) {
            $table->foreignUuid('requester_user_id')->nullable()->change();
            $table->foreignUuid('department_id')->nullable()->change();
            $table->string('status', 20)->default('draft')->change();
        });

        // 2. New columns.
        Schema::table('distribution_requests', function (Blueprint $table) {
            $this->valueSet($table, 'source', 10, self::SOURCES)->default('manual');
            if ($this->pg()) {
                foreach (self::FK_COLUMNS as $column) {
                    $table->foreignUuid($column)->nullable()->constrained('users')->restrictOnDelete();
                }
            }
            $table->string('requester_name', 120)->nullable();
            $table->string('requester_contact', 120)->nullable();
            $this->valueSet($table, 'channel', 10, self::CHANNELS)->nullable();
            $table->string('channel_ref', 120)->nullable();
            $table->string('urgent_reason', 500)->nullable();
            $table->string('erp_system', 40)->nullable();
            $table->string('erp_doc_type', 20)->nullable();
            $table->string('erp_doc_no', 100)->nullable();
            $table->string('erp_doc_no_display', 100)->nullable();
            $table->integer('erp_revision')->nullable();
            $table->char('erp_payload_hash', 64)->nullable();
            $table->json('erp_snapshot')->nullable();
            $table->timestamp('last_human_edit_at')->nullable();
        });
        if (! $this->pg()) {
            // Native ADD COLUMN with an inline REFERENCES: no table rebuild, RESTRICT is enforced.
            foreach (self::FK_COLUMNS as $column) {
                DB::statement("ALTER TABLE distribution_requests ADD COLUMN {$column} varchar NULL REFERENCES users(id) ON DELETE RESTRICT");
            }
        }

        // 3. Back-fill (idempotent; a no-op on an empty table).
        DB::table('distribution_requests')->whereNull('entered_by')->update(['entered_by' => DB::raw('requester_user_id')]);
        DB::table('distribution_requests')->whereNull('submitted_by')->whereNotNull('submitted_at')->update(['submitted_by' => DB::raw('requester_user_id')]);

        // 4. Constraints and indexes.
        if ($this->pg()) {
            $this->addCheck('distribution_requests', 'distribution_requests_source_check', 'source IN ('.$this->inList(self::SOURCES).')');
            $this->addCheck('distribution_requests', 'distribution_requests_channel_check', 'channel IS NULL OR channel IN ('.$this->inList(self::CHANNELS).')');
        }
        $this->addCheck('distribution_requests', 'distribution_requests_entered_by_check', "source = 'erp' OR entered_by IS NOT NULL");
        $this->addCheck('distribution_requests', 'distribution_requests_erp_key_check', "source <> 'erp' OR (erp_system IS NOT NULL AND erp_doc_type IS NOT NULL AND erp_doc_no IS NOT NULL AND erp_revision IS NOT NULL)");
        // Both directions of the source discriminator (T-042 security review F4): an ERP row has no human author,
        // a manual row carries no ERP identity.
        $this->addCheck('distribution_requests', 'distribution_requests_erp_no_author_check', "source <> 'erp' OR entered_by IS NULL");
        $this->addCheck('distribution_requests', 'distribution_requests_manual_no_erp_check', "source = 'erp' OR (erp_system IS NULL AND erp_doc_type IS NULL AND erp_doc_no IS NULL AND erp_revision IS NULL AND erp_payload_hash IS NULL)");
        $this->addCheck('distribution_requests', 'distribution_requests_erp_revision_check', 'erp_revision IS NULL OR erp_revision >= 0');
        $this->addCheck('distribution_requests', 'distribution_requests_urgent_reason_length', 'urgent_reason IS NULL OR char_length(btrim(urgent_reason)) BETWEEN 10 AND 500');

        Schema::table('distribution_requests', function (Blueprint $table) {
            foreach (self::INDEXES as $name => $columns) {
                $table->index($columns, $name);
            }
        });
        // The idempotency key of the ERP pull (FR-006a, ADR-0005 D5). Same statement on both engines.
        DB::statement("CREATE UNIQUE INDEX uq_dr_erp_key ON distribution_requests (erp_system, erp_doc_type, erp_doc_no) WHERE source = 'erp'");

        // 5. Attachments: evidence flag.
        Schema::table('request_attachments', function (Blueprint $table) {
            $this->valueSet($table, 'purpose', 10, self::PURPOSES)->default('other');
            $table->index(['distribution_request_id', 'purpose'], 'idx_ra_request_purpose');
        });
        $this->addCheck('request_attachments', 'request_attachments_purpose_check', 'purpose IN ('.$this->inList(self::PURPOSES).')');

        // 6. Warnings raised by the ERP pull (DATABASE-SCHEMA 3.2).
        Schema::create('request_warnings', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('distribution_request_id')->constrained()->cascadeOnDelete();
            $table->string('code', 40);
            $this->valueSet($table, 'severity', 10, self::SEVERITIES);
            $table->json('data')->nullable();
            $this->valueSet($table, 'status', 12, self::WARNING_STATUSES)->default('open');
            $table->uuid('raised_by_run_id')->nullable(); // FK to erp_sync_runs is added by migration 016
            $table->timestamp('raised_at');
            $table->foreignUuid('acknowledged_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('acknowledged_at')->nullable();
            $table->timestamp('resolved_at')->nullable();

            $table->index(['status', 'code', 'raised_at'], 'idx_rw_feed');
        });
        DB::statement("CREATE UNIQUE INDEX uq_rw_open ON request_warnings (distribution_request_id, code) WHERE status = 'open'");
        if ($this->pg()) {
            $this->addCheck('request_warnings', 'request_warnings_severity_check', 'severity IN ('.$this->inList(self::SEVERITIES).')');
            $this->addCheck('request_warnings', 'request_warnings_status_check', 'status IN ('.$this->inList(self::WARNING_STATUSES).')');
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('distribution_requests') || ! Schema::hasColumn('distribution_requests', 'source')) {
            return;
        }

        if (Schema::hasTable('data_migration_log')
            && DB::table('data_migration_log')->where('migration', '015_request_data_migration')->whereNull('rolled_back_at')->exists()) {
            throw new RuntimeException('Migration 014 down refused: data_migration_log holds live 015 rows (their rollback needs urgent_reason). Run `php artisan dms:migration-015-rollback` first.');
        }
        if (DB::table('distribution_requests')->where('source', 'erp')->exists()) {
            throw new RuntimeException('Migration 014 down refused: ERP requests exist. Deleting or re-assigning them is a manual decision.');
        }
        if (DB::table('distribution_requests')->where(fn ($q) => $q->whereNull('requester_user_id')->orWhereNull('department_id'))->exists()) {
            throw new RuntimeException('Migration 014 down refused: requests with a NULL requester_user_id or department_id exist, NOT NULL cannot be restored. Assign them first (manual decision).');
        }
        if (Schema::hasTable('request_warnings') && DB::table('request_warnings')->exists()) {
            throw new RuntimeException('Migration 014 down refused: request_warnings holds rows that would be lost.');
        }

        Schema::dropIfExists('request_warnings');

        Schema::table('request_attachments', function (Blueprint $table) {
            $table->dropIndex('idx_ra_request_purpose');
        });
        if ($this->pg()) {
            DB::statement('ALTER TABLE request_attachments DROP CONSTRAINT IF EXISTS request_attachments_purpose_check');
        }
        Schema::table('request_attachments', function (Blueprint $table) {
            $table->dropColumn('purpose');
        });

        DB::statement('DROP INDEX IF EXISTS uq_dr_erp_key');
        Schema::table('distribution_requests', function (Blueprint $table) {
            foreach (array_keys(self::INDEXES) as $name) {
                $table->dropIndex($name);
            }
        });
        if ($this->pg()) {
            foreach (['source_check', 'channel_check', 'entered_by_check', 'erp_key_check', 'erp_no_author_check', 'manual_no_erp_check', 'erp_revision_check', 'urgent_reason_length'] as $suffix) {
                DB::statement("ALTER TABLE distribution_requests DROP CONSTRAINT IF EXISTS distribution_requests_{$suffix}");
            }
        }
        Schema::table('distribution_requests', function (Blueprint $table) {
            foreach (self::FK_COLUMNS as $column) {
                $table->dropConstrainedForeignId($column);
            }
        });
        Schema::table('distribution_requests', function (Blueprint $table) {
            $table->dropColumn(array_values(array_diff(self::NEW_COLUMNS, self::FK_COLUMNS)));
        });

        Schema::table('distribution_requests', function (Blueprint $table) {
            $table->foreignUuid('requester_user_id')->nullable(false)->change();
            $table->foreignUuid('department_id')->nullable(false)->change();
            $table->string('status', 20)->default('submitted')->change();
        });
    }
};
