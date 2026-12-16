<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Migration 028 (T-091, CR-0002): cargo dimensions on the request and deck area on the vehicle.
 *
 * `distribution_requests.cargo_weight_kg` / `cargo_volume_m3` / `cargo_area_m2` (floor footprint) are entered by Admin
 * Distribusi and may be corrected by the Supervisor at validation. `vehicles.capacity_deck_area_m2` is the vehicle's floor area.
 * All nullable (existing rows stay as they are); once set each must be > 0 (named CHECKs, PostgreSQL only: SQLite cannot
 * add a CHECK to an existing table without a rebuild, so the API validation is the guard there).
 * Reversible: down() drops the checks and the columns.
 */
return new class extends Migration
{
    private const CHECKS = [
        'distribution_requests' => [
            'chk_dr_cargo_weight_pos' => 'cargo_weight_kg',
            'chk_dr_cargo_volume_pos' => 'cargo_volume_m3',
            'chk_dr_cargo_area_pos' => 'cargo_area_m2',
        ],
        'vehicles' => ['chk_vehicles_capacity_deck_area_pos' => 'capacity_deck_area_m2'],
    ];

    public function up(): void
    {
        Schema::table('distribution_requests', function (Blueprint $table) {
            $table->decimal('cargo_weight_kg', 12, 2)->nullable();
            $table->decimal('cargo_volume_m3', 12, 3)->nullable();
            $table->decimal('cargo_area_m2', 12, 2)->nullable();
        });
        Schema::table('vehicles', function (Blueprint $table) {
            $table->decimal('capacity_deck_area_m2', 10, 2)->nullable();
        });

        if (DB::getDriverName() === 'pgsql') {
            foreach (self::CHECKS as $table => $checks) {
                foreach ($checks as $name => $column) {
                    DB::statement("ALTER TABLE {$table} ADD CONSTRAINT {$name} CHECK ({$column} IS NULL OR {$column} > 0)");
                }
            }
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            foreach (self::CHECKS as $table => $checks) {
                foreach (array_keys($checks) as $name) {
                    DB::statement("ALTER TABLE {$table} DROP CONSTRAINT IF EXISTS {$name}");
                }
            }
        }
        Schema::table('distribution_requests', fn (Blueprint $t) => $t->dropColumn(['cargo_weight_kg', 'cargo_volume_m3', 'cargo_area_m2']));
        Schema::table('vehicles', fn (Blueprint $t) => $t->dropColumn('capacity_deck_area_m2'));
    }
};
