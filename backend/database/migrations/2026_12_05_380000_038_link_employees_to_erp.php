<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Migration 038: which ERP employee a DMS employee is, and the ERP site that person works at. ROLLBACK: down() drops the links. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->unsignedBigInteger('erp_employee_id')->nullable()->unique();
            $table->string('site_code', 60)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->dropUnique(['erp_employee_id']);
            $table->dropColumn(['erp_employee_id', 'site_code']);
        });
    }
};
