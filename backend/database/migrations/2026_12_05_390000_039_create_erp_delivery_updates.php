<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Migration 039: each delivery step reported to the ERP, once. No personal data. ROLLBACK: down() drops the list; steps would be reported again. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('erp_delivery_updates', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('distribution_request_id')->constrained('distribution_requests')->cascadeOnDelete();
            $table->string('so_number', 100);
            $table->string('delivery_number', 60);
            $table->unsignedSmallInteger('step');
            $table->string('status', 20);
            $table->string('status_label', 80);
            $table->timestamp('happened_at');
            $table->string('state', 10)->default('pending'); // pending, sent, refused
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->unsignedSmallInteger('http_status')->nullable();
            $table->timestamp('next_attempt_at')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
            $table->index(['distribution_request_id', 'delivery_number']);
            $table->index(['state', 'next_attempt_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('erp_delivery_updates');
    }
};
