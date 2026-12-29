<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Migration 041 (owner request 2026-12-29): one list of people. Every driver and helper is an employee; `crew_members`
 * keeps what only a crew needs (SIM, KTP, login, leave). Existing crew is linked to the one free employee of the same
 * name, or gets an employee of its own. Rolling back drops the link and keeps the employees it made.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('crew_members', function (Blueprint $table) {
            $table->uuid('employee_id')->nullable()->unique();
        });
        // SQLite (tests) would rebuild the table for a foreign key and lose its CHECK on the role.
        if (DB::getDriverName() !== 'sqlite') {
            Schema::table('crew_members', fn (Blueprint $table) => $table->foreign('employee_id')->references('id')->on('employees'));
        }

        $key = fn (string $name): string => mb_strtolower(trim((string) preg_replace('/\s+/u', ' ', $name)));
        $crew = DB::table('crew_members')->orderBy('created_at')->orderBy('id')->get(['id', 'name', 'role', 'is_active']);
        $crewNames = $crew->countBy(fn ($c) => $key($c->name));
        $employees = DB::table('employees')->get(['id', 'name'])->groupBy(fn ($e) => $key($e->name));

        foreach ($crew as $member) {
            $same = $employees->get($key($member->name));
            // Two people of one name cannot be told apart, so those are never linked by name.
            $id = $same?->count() === 1 && $crewNames[$key($member->name)] === 1 ? $same->first()->id : null;
            if ($id === null) {
                DB::table('employees')->insert([
                    'id' => $id = (string) Str::uuid7(),
                    'employee_no' => $this->nextNumber(),
                    'name' => $member->name,
                    'position' => $member->role === 'driver' ? 'Sopir' : 'Helper',
                    'is_active' => $member->is_active,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
            DB::table('crew_members')->where('id', $member->id)->update(['employee_id' => $id]);
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            Schema::table('crew_members', fn (Blueprint $table) => $table->dropForeign(['employee_id']));
        }
        Schema::table('crew_members', function (Blueprint $table) {
            $table->dropUnique(['employee_id']);
            $table->dropColumn('employee_id');
        });
    }

    /** Same numbering as CodeSequence `KRY`, without its cache lock (nothing else runs during a migration). */
    private function nextNumber(): string
    {
        do {
            $next = (int) DB::table('code_sequences')->where('prefix', 'KRY')->value('last_value') + 1;
            DB::table('code_sequences')->updateOrInsert(['prefix' => 'KRY'], ['last_value' => $next]);
            $number = sprintf('KRY-%06d', $next);
        } while (DB::table('employees')->where('employee_no', $number)->exists());

        return $number;
    }
};
