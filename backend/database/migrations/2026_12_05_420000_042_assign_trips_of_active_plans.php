<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Migration 042: approving a plan left its trips `planned`, which the field app does not show. Trips of active plans
 * become `assigned`, and trips that have not departed get the login their driver has now. Data only; there is no way
 * back, because the old state was the fault.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('trips')->where('status', 'planned')
            ->whereIn('plan_id', DB::table('distribution_plans')->where('status', 'active')->select('id'))
            ->update(['status' => 'assigned', 'updated_at' => now()]);

        $drivers = DB::table('trips')
            ->join('trip_crew', 'trip_crew.trip_id', '=', 'trips.id')
            ->join('crew_members', 'crew_members.id', '=', 'trip_crew.crew_member_id')
            ->where('trip_crew.role', 'driver')
            ->whereIn('trips.status', ['draft', 'planned', 'assigned', 'ready'])
            ->whereNull('trips.actual_depart_at')
            ->get(['trips.id', 'trips.driver_id', 'crew_members.user_id']);

        foreach ($drivers as $driver) {
            if ($driver->user_id !== null && $driver->user_id !== $driver->driver_id) {
                DB::table('trips')->where('id', $driver->id)->update(['driver_id' => $driver->user_id, 'updated_at' => now()]);
            }
        }
    }

    public function down(): void {}
};
