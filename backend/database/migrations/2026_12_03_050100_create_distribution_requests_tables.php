<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('distribution_requests', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('code', 20)->unique();
            $table->foreignUuid('request_type_id')->constrained();
            $table->foreignUuid('requester_user_id')->constrained('users');
            $table->foreignUuid('department_id')->constrained();
            $table->string('business_ref_type', 20)->nullable();
            $table->string('business_ref_no', 60)->nullable();
            $table->string('priority', 10)->default('normal');
            $table->boolean('is_emergency')->default(false);
            $table->timestamp('needed_by')->nullable();
            $table->text('special_requirements')->nullable();
            $table->text('description')->nullable();
            $table->string('status', 20)->default('submitted')->index();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('decided_at')->nullable();
            $table->foreignUuid('decided_by')->nullable()->constrained('users');
            $table->text('decision_note')->nullable();
            $table->timestamps();

            $table->index(['status', 'priority', 'needed_by']);
        });

        Schema::create('request_items', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('distribution_request_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('line_no');
            $table->string('direction', 10)->default('outbound');
            $table->text('description');
            $table->decimal('qty', 12, 3)->nullable();
            $table->string('uom', 20)->nullable();
            $table->decimal('weight_kg', 10, 2)->nullable();
            $table->decimal('volume_m3', 10, 3)->nullable();
            $table->string('asset_tracking_mode', 10)->default('none');
            $table->timestamps();
        });

        Schema::create('request_locations', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('distribution_request_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('seq');
            $table->string('role', 20);
            $table->string('location_name', 200);
            $table->text('address')->nullable();
            $table->string('contact_name', 120)->nullable();
            $table->string('contact_phone', 30)->nullable();
            $table->decimal('lat', 10, 7)->nullable();
            $table->decimal('lng', 10, 7)->nullable();
            $table->timestamps();
        });

        Schema::create('request_attachments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('distribution_request_id')->constrained()->cascadeOnDelete();
            $table->string('file_path', 500);
            $table->string('mime', 100);
            $table->unsignedBigInteger('size_bytes');
            $table->string('original_name', 255);
            $table->foreignUuid('uploaded_by')->constrained('users');
            $table->timestamps();
        });

        Schema::create('request_approvals', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('distribution_request_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('approver_user_id')->constrained('users');
            $table->string('action', 20);
            $table->text('note')->nullable();
            $table->timestamp('decided_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('request_approvals');
        Schema::dropIfExists('request_attachments');
        Schema::dropIfExists('request_locations');
        Schema::dropIfExists('request_items');
        Schema::dropIfExists('distribution_requests');
    }
};
