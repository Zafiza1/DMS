<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Migration 034: the company a warehouse belongs to (groups the loading warehouses). ROLLBACK: down() drops the column and its data. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('locations', fn (Blueprint $table) => $table->string('company', 120)->nullable());
    }

    public function down(): void
    {
        Schema::table('locations', fn (Blueprint $table) => $table->dropColumn('company'));
    }
};
