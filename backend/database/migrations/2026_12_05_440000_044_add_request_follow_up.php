<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Migration 044: the request whose undelivered goods a request carries on (always the first one of the chain). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('distribution_requests', function (Blueprint $table) {
            $table->uuid('follow_up_of_id')->nullable()->index('idx_dr_follow_up_of');
        });
        // SQLite (tests) would rebuild the table for a foreign key and lose its value checks.
        if (DB::getDriverName() === 'pgsql') {
            Schema::table('distribution_requests', fn (Blueprint $table) => $table->foreign('follow_up_of_id', 'fk_dr_follow_up_of')->references('id')->on('distribution_requests'));
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            Schema::table('distribution_requests', fn (Blueprint $table) => $table->dropForeign('fk_dr_follow_up_of'));
        }
        Schema::table('distribution_requests', function (Blueprint $table) {
            $table->dropIndex('idx_dr_follow_up_of');
            $table->dropColumn('follow_up_of_id');
        });
    }
};
