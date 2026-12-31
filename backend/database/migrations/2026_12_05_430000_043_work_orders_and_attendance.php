<?php

use App\Domain\Shared\Services\CodeSequence;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Migration 043: a work order (SPK) number for every trip of an approved plan, and the days a crew member was present.
 * Presence is also read from the field app; a row here is what the office recorded, and it wins.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('trips', fn (Blueprint $table) => $table->string('spk_no', 20)->nullable()->unique());

        Schema::create('crew_attendance', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('crew_member_id')->constrained('crew_members')->cascadeOnDelete();
            $table->date('work_date');
            $table->boolean('is_present');
            $table->foreignUuid('marked_by')->constrained('users')->restrictOnDelete();
            $table->timestampsTz();
            $table->unique(['crew_member_id', 'work_date']);
        });

        $codes = app(CodeSequence::class);
        DB::table('trips')->where('status', '!=', 'cancelled')
            ->whereIn('plan_id', DB::table('distribution_plans')->where('status', 'active')->select('id'))
            ->orderBy('code')->pluck('id')
            ->each(fn (string $id) => DB::table('trips')->where('id', $id)->update(['spk_no' => $codes->next('SPK')]));
    }

    public function down(): void
    {
        Schema::dropIfExists('crew_attendance');
        Schema::table('trips', function (Blueprint $table) {
            $table->dropUnique(['spk_no']);
            $table->dropColumn('spk_no');
        });
    }
};
