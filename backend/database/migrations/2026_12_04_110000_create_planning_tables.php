<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * DATABASE-SCHEMA v0.3 planning tables (Sprint 2, T-022): plans and their versions,
 * controlled change requests, shipments, trips with jobs/stops/crew, and the
 * configurable cargo compatibility rules (APR-0005 D-05).
 *
 * Executed work is never hard-deleted: links to plans, shipments, trips and
 * requests RESTRICT; only pure child rows of a trip (stops, crew) cascade.
 */
return new class extends Migration
{
    /** Cargo classes that may share a trip under the strict provisional default (D-05). */
    private const MIXABLE = ['general', 'fragile'];

    private const CARGO_CLASSES = ['general', 'pressurized_gas', 'liquid_gas', 'hazardous', 'fragile'];

    public function up(): void
    {
        Schema::create('distribution_plans', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('code', 20)->unique();
            $table->enum('status', ['draft', 'pending_approval', 'active', 'superseded', 'cancelled'])->default('draft')->index();
            $table->unsignedInteger('version')->default(1);
            $table->text('notes')->nullable();
            $table->foreignUuid('created_by')->constrained('users');
            $table->foreignUuid('submitted_by')->nullable()->constrained('users');
            $table->timestamp('submitted_at')->nullable();
            $table->foreignUuid('approved_by')->nullable()->constrained('users');
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
        });

        Schema::create('plan_versions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('plan_id')->constrained('distribution_plans');
            $table->unsignedInteger('version');
            $table->jsonb('snapshot');
            $table->foreignUuid('created_by')->nullable()->constrained('users');
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['plan_id', 'version']);
        });

        Schema::create('shipments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('code', 20)->unique();
            $table->foreignUuid('plan_id')->constrained('distribution_plans');
            $table->foreignUuid('distribution_request_id')->constrained('distribution_requests');
            $table->unsignedSmallInteger('seq');
            // [{"request_item_id": uuid, "qty": number}] — split unit per request line (FR-016).
            $table->jsonb('planned_qty');
            $table->jsonb('actual_qty')->nullable();
            $table->enum('status', ['pending', 'ready', 'loaded', 'in_transit', 'delivered', 'picked_up', 'reconciled', 'closed', 'cancelled'])->default('pending');
            $table->timestamps();

            $table->index(['status', 'plan_id'], 'idx_shp_status');
            $table->unique(['plan_id', 'distribution_request_id', 'seq']);
        });

        Schema::create('trips', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('code', 20)->unique();
            $table->foreignUuid('plan_id')->constrained('distribution_plans');
            $table->foreignUuid('vehicle_id')->nullable()->constrained('vehicles');
            // Driver's login for object-level scope (SECURITY-PLAN §5); must match the trip_crew driver row.
            $table->foreignUuid('driver_id')->nullable()->constrained('users');
            $table->enum('status', ['draft', 'planned', 'assigned', 'ready', 'in_transit', 'partially_completed', 'completed', 'returned', 'closed', 'cancelled'])->default('draft');
            $table->date('trip_date');
            $table->string('shift', 20)->nullable();
            $table->timestamp('scheduled_depart_at')->nullable();
            $table->timestamp('planned_arrival_at')->nullable();
            $table->timestamp('planned_return_at')->nullable();
            $table->timestamp('actual_depart_at')->nullable();
            $table->timestamp('actual_return_at')->nullable();
            $table->unsignedInteger('version')->default(1); // optimistic lock / offline sync (ADR-0004)
            $table->timestamps();

            $table->index(['driver_id', 'scheduled_depart_at'], 'idx_trip_driver');
            $table->index(['status', 'scheduled_depart_at'], 'idx_trip_status_date');
            $table->index(['vehicle_id', 'trip_date', 'shift'], 'idx_trip_vehicle_slot');
            $table->index(['trip_date', 'shift'], 'idx_trip_slot'); // crew/driver double-booking (T-025)
        });

        Schema::create('trip_jobs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('trip_id')->constrained('trips');
            $table->foreignUuid('shipment_id')->constrained('shipments');
            $table->foreignUuid('distribution_request_id')->constrained('distribution_requests');
            $table->unsignedSmallInteger('seq');
            $table->enum('status', ['pending', 'in_progress', 'delivered', 'picked_up', 'partial', 'failed', 'deferred', 'escalated', 'cancelled'])->default('pending');
            $table->text('result_note')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->unique(['trip_id', 'shipment_id']);
            $table->index(['trip_id', 'seq'], 'idx_tj_trip');
        });

        Schema::create('trip_stops', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('trip_id')->constrained('trips')->cascadeOnDelete();
            $table->unsignedSmallInteger('seq');
            $table->foreignUuid('request_location_id')->nullable()->constrained('request_locations');
            $table->enum('role', ['depot', 'pickup', 'delivery', 'service_point', 'return']);
            $table->string('label', 200);
            $table->timestamp('planned_arrival_at')->nullable(); // checked against the location time window (T-025)
            $table->timestamp('arrived_at')->nullable();
            $table->timestamp('departed_at')->nullable();
            $table->timestamps();

            $table->unique(['trip_id', 'seq']);
        });

        Schema::create('trip_crew', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('trip_id')->constrained('trips')->cascadeOnDelete();
            $table->foreignUuid('crew_member_id')->constrained('crew_members');
            $table->enum('role', ['driver', 'helper', 'crew']);
            $table->timestamps();

            $table->unique(['trip_id', 'crew_member_id']);
            $table->index('crew_member_id'); // crew double-booking lookup (T-025)
        });

        Schema::create('plan_change_requests', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('plan_id')->constrained('distribution_plans');
            $table->foreignUuid('shipment_id')->nullable()->constrained('shipments');
            $table->foreignUuid('trip_id')->nullable()->constrained('trips');
            $table->enum('kind', ['qty', 'vehicle', 'split', 'schedule', 'crew', 'other']);
            $table->enum('source', ['planner', 'warehouse_deviation', 'driver_exception'])->default('planner');
            $table->text('reason');
            $table->jsonb('proposed_change');
            $table->foreignUuid('requested_by')->constrained('users');
            $table->timestamp('requested_at');
            $table->enum('status', ['pending', 'approved', 'rejected', 'cancelled'])->default('pending');
            $table->foreignUuid('decided_by')->nullable()->constrained('users');
            $table->timestamp('decided_at')->nullable();
            $table->text('decision_note')->nullable();
            $table->unsignedInteger('resulting_plan_version')->nullable();
            $table->timestamps();

            $table->index(['plan_id', 'status']);
        });

        Schema::create('cargo_compatibility_rules', function (Blueprint $table) {
            $table->uuid('id')->primary();
            // Complete matrix of unordered pairs (class_a < class_b, normalised by the model).
            // Fail closed: a pair with no row is forbidden, so a new cargo class mixes with nothing
            // until its pairs are added deliberately.
            $table->enum('class_a', self::CARGO_CLASSES);
            $table->enum('class_b', self::CARGO_CLASSES);
            $table->boolean('is_allowed')->default(false);
            $table->enum('severity', ['error', 'warning'])->default('error'); // applies when not allowed
            $table->boolean('is_provisional')->default(true); // until company HSE confirms (APR-0004/0005)
            $table->text('note')->nullable();
            $table->foreignUuid('updated_by')->nullable()->constrained('users');
            $table->timestamps();

            $table->unique(['class_a', 'class_b']);
        });

        $this->seedStrictDefaultRules();
    }

    public function down(): void
    {
        Schema::dropIfExists('cargo_compatibility_rules');
        Schema::dropIfExists('plan_change_requests');
        Schema::dropIfExists('trip_crew');
        Schema::dropIfExists('trip_stops');
        Schema::dropIfExists('trip_jobs');
        Schema::dropIfExists('trips');
        Schema::dropIfExists('shipments');
        Schema::dropIfExists('plan_versions');
        Schema::dropIfExists('distribution_plans');
    }

    /**
     * Reference data, not demo data. One row per pair of different classes:
     * only general + fragile is allowed (strict provisional default, D-05).
     */
    private function seedStrictDefaultRules(): void
    {
        $classes = self::CARGO_CLASSES;
        sort($classes);
        $rows = [];

        foreach ($classes as $i => $a) {
            foreach (array_slice($classes, $i + 1) as $b) {
                $rows[] = [
                    'id' => (string) Str::uuid7(),
                    'class_a' => $a,
                    'class_b' => $b,
                    'is_allowed' => in_array($a, self::MIXABLE, true) && in_array($b, self::MIXABLE, true),
                    'severity' => 'error',
                    'is_provisional' => true,
                    'note' => 'Strict provisional default (APR-0005 D-05) — pending HSE validation.',
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
        }

        DB::table('cargo_compatibility_rules')->insert($rows);
    }
};
