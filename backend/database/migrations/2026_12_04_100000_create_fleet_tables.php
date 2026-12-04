<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * DATABASE-SCHEMA v0.2 `vehicles` and `crew_members` (Sprint 2, T-021).
 * Own and rental/vendor vehicles share one table (APR-0005 D-07).
 * Enum columns use enum() so the database enforces the value set (CHECK), not only the PHP casts.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vehicles', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('plate_no', 15)->unique();
            $table->string('type', 40);
            $table->enum('ownership', ['own', 'rental', 'vendor'])->default('own');
            $table->decimal('capacity_weight_kg', 10, 2);
            $table->decimal('capacity_volume_m3', 10, 3)->nullable();
            $table->jsonb('capacity_dims')->nullable();
            $table->jsonb('equipment')->nullable();
            $table->jsonb('eligible_cargo'); // required: cargo rules fail closed
            $table->enum('status', ['available', 'assigned', 'maintenance', 'downtime', 'retired'])->default('available')->index();
            $table->timestamps();
        });

        Schema::create('crew_members', function (Blueprint $table) {
            $table->uuid('id')->primary();
            // Internal crew link to one login; external crew have none. Removing a user keeps the crew record as external.
            $table->foreignUuid('user_id')->nullable()->unique()->constrained('users')->nullOnDelete();
            $table->string('name', 120);
            $table->enum('role', ['driver', 'helper', 'crew']);
            $table->string('phone', 30)->nullable();
            $table->string('license_no', 40)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['role', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('crew_members');
        Schema::dropIfExists('vehicles');
    }
};
