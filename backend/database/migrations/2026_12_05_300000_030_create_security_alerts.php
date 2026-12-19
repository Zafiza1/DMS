<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration 030 (T-084, PC-06, APR-0010 D-S3-3 schema addendum): `security_alerts`, the store of the alert engine
 * (SECURITY-PLAN §8.3, AL-01..AL-14).
 *
 * - One row per rule, subject and window: the unique key (rule, dedupe_key, window_start) is the de-duplication
 *   (an INSERT that hits it is ignored, so nobody is notified twice for the same thing in the same window).
 * - Insert-only for the application (grants.sql `security_alerts=SI`); `details` holds ids and counts, never PII.
 * - Also adds `audit_logs (action, created_at)`: most rules read audit rows by action over the last hour every 5 min.
 *
 * ROLLBACK: down() drops the table and the index; no other data changes.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('security_alerts', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('rule', 5);                      // AL-01 .. AL-14
            $table->string('severity', 10);                 // info | warning | critical
            $table->string('dedupe_key', 190);              // subject of the finding, e.g. user:<uuid>, ip:<ip>, audit:<uuid>
            $table->timestamp('window_start');              // hour (or day/week) the finding belongs to
            $table->string('subject_type', 60)->nullable();
            $table->string('subject_id', 64)->nullable();
            $table->string('summary', 255);                 // plain text, no PII
            $table->json('details')->nullable();            // ids and counts only
            $table->json('recipients');                     // role codes told in-app; [] = recorded only
            $table->boolean('notified')->default(false);    // false: already notified inline or by the ERP banner
            $table->unsignedInteger('notified_count')->default(0);
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['rule', 'dedupe_key', 'window_start']);
            $table->index(['rule', 'created_at']);
            $table->index('created_at');
        });

        Schema::table('audit_logs', function (Blueprint $table) {
            $table->index(['action', 'created_at'], 'audit_logs_action_created_at_index');
        });
    }

    public function down(): void
    {
        Schema::table('audit_logs', function (Blueprint $table) {
            $table->dropIndex('audit_logs_action_created_at_index');
        });
        Schema::dropIfExists('security_alerts');
    }
};
