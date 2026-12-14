<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration 025 (T-053, SEC-T053-04, APR-0012): `users.must_change_password`. Set when someone else chose the user's
 * password (admin creation, admin or confirmed credential change); cleared by the user's own password change. While it
 * is set, every API route except change-password, logout and me answers 403 `PASSWORD_CHANGE_REQUIRED`.
 * Existing users default to false. Reversible: down() drops the column.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('must_change_password')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('must_change_password');
        });
    }
};
