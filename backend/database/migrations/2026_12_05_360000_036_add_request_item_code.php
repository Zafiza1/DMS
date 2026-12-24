<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** The ERP item code of a request line, so its stock can be looked up in the ERP. Empty for free-text goods. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('request_items', fn (Blueprint $table) => $table->string('item_code', 100)->nullable());
    }

    public function down(): void
    {
        Schema::table('request_items', fn (Blueprint $table) => $table->dropColumn('item_code'));
    }
};
