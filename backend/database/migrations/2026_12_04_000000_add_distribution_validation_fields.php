<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * DATABASE-SCHEMA v0.2 (APR-0004): requested vs operational priority,
 * emergency reason, Distribution validation trail, cargo class and
 * location time windows. Additive only.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('distribution_requests', function (Blueprint $table) {
            $table->string('requested_priority', 10)->default('normal')->after('business_ref_no');
            $table->text('emergency_reason')->nullable()->after('is_emergency');
            $table->foreignUuid('validated_by')->nullable()->after('decision_note')->constrained('users');
            $table->timestamp('validated_at')->nullable()->after('validated_by');
        });

        DB::table('distribution_requests')->update(['requested_priority' => DB::raw('priority')]);

        Schema::table('request_items', function (Blueprint $table) {
            $table->string('cargo_class', 20)->default('general')->after('asset_tracking_mode');
        });

        Schema::table('request_locations', function (Blueprint $table) {
            $table->time('time_window_start')->nullable()->after('contact_phone');
            $table->time('time_window_end')->nullable()->after('time_window_start');
        });
    }

    public function down(): void
    {
        Schema::table('request_locations', function (Blueprint $table) {
            $table->dropColumn(['time_window_start', 'time_window_end']);
        });

        Schema::table('request_items', function (Blueprint $table) {
            $table->dropColumn('cargo_class');
        });

        Schema::table('distribution_requests', function (Blueprint $table) {
            $table->dropConstrainedForeignId('validated_by');
            $table->dropColumn(['requested_priority', 'emergency_reason', 'validated_at']);
        });
    }
};
