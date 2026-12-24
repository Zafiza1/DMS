<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Loading of a trip per request line (owner decision 2026-12-24): stock found in the warehouse, quantity loaded, and
 * the purchase request raised for a shortage. Keyed by trip code like `trip_loading_documents`, because editing a
 * draft plan rebuilds its trips. `stock_source` is `manual` until the WMS answers over its API.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trip_loading_lines', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('plan_id')->constrained('distribution_plans');
            $table->string('trip_code', 40);
            $table->foreignUuid('request_item_id')->constrained('request_items');
            $table->foreignUuid('location_id')->constrained('locations');
            $table->decimal('available_qty', 14, 3)->nullable();
            $table->string('stock_source', 10)->nullable();
            $table->foreignUuid('stock_checked_by')->nullable()->constrained('users');
            $table->timestamp('stock_checked_at')->nullable();
            $table->decimal('loaded_qty', 14, 3)->nullable();
            $table->foreignUuid('loaded_by')->nullable()->constrained('users');
            $table->timestamp('loaded_at')->nullable();
            $table->foreignUuid('purchase_request_id')->nullable()->constrained('distribution_requests');
            $table->timestamps();
            $table->unique(['plan_id', 'trip_code', 'request_item_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trip_loading_lines');
    }
};
