<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration 033: loading description and documents of a trip, and the fuel consumption of a vehicle.
 * Saving a draft plan rebuilds its trips (new ids, same codes), so a document belongs to the plan and the trip CODE.
 * ROLLBACK: down() drops the table and the columns with their data; the files stay on the private disk.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('trips', fn (Blueprint $table) => $table->text('loading_notes')->nullable());
        Schema::table('vehicles', fn (Blueprint $table) => $table->decimal('km_per_liter', 6, 2)->nullable());
        Schema::create('trip_loading_documents', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('plan_id')->constrained('distribution_plans');
            $table->string('trip_code', 40);
            $table->string('file_path', 255);
            $table->string('mime', 100);
            $table->unsignedBigInteger('size_bytes');
            $table->string('original_name', 255);
            $table->foreignUuid('uploaded_by')->constrained('users');
            $table->timestamps();
            $table->index(['plan_id', 'trip_code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trip_loading_documents');
        Schema::table('vehicles', fn (Blueprint $table) => $table->dropColumn('km_per_liter'));
        Schema::table('trips', fn (Blueprint $table) => $table->dropColumn('loading_notes'));
    }
};
