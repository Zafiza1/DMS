<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Migration 032: where and when a trip is loaded. `loading_point` is the loading point (dock) code as the WMS names it;
 * the planner types it until the WMS integration exists. ROLLBACK: down() drops the three columns and their data.
 */
return new class extends Migration
{
    public function up(): void
    {
        $sqlite = DB::getDriverName() === 'sqlite';
        if ($sqlite) {
            // SQLite adds a foreign key to an existing table only by rebuilding it, which would drop its triggers;
            // a new column may carry its own reference.
            DB::statement('ALTER TABLE trips ADD COLUMN loading_location_id varchar NULL REFERENCES locations (id)');
        }
        Schema::table('trips', function (Blueprint $table) use ($sqlite) {
            if (! $sqlite) {
                $table->foreignUuid('loading_location_id')->nullable()->constrained('locations');
            }
            $table->string('loading_point', 60)->nullable();
            $table->timestamp('loading_at')->nullable();
        });
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            Schema::table('trips', fn (Blueprint $table) => $table->dropForeign(['loading_location_id']));
        }
        Schema::table('trips', fn (Blueprint $table) => $table->dropColumn(['loading_location_id', 'loading_point', 'loading_at']));
    }
};
