<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** The key with which the ERP reads delivery statuses from the DMS. Only its hash is kept; the prefix tells keys apart. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('erp_connections', function (Blueprint $table) {
            $table->string('status_key_hash', 64)->nullable();
            $table->string('status_key_prefix', 12)->nullable();
            $table->timestamp('status_key_issued_at')->nullable();
            $table->timestamp('status_key_used_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('erp_connections', fn (Blueprint $table) => $table->dropColumn(['status_key_hash', 'status_key_prefix', 'status_key_issued_at', 'status_key_used_at']));
    }
};
