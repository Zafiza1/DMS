<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Migration 040: how far the ERP warehouses are with the goods of a request. Null: not known; empty: nothing prepared yet. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('distribution_requests', fn (Blueprint $table) => $table->jsonb('erp_pickups')->nullable());
    }

    public function down(): void
    {
        Schema::table('distribution_requests', fn (Blueprint $table) => $table->dropColumn('erp_pickups'));
    }
};
