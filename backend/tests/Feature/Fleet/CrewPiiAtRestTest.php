<?php

namespace Tests\Feature\Fleet;

use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

/** T-065, SR-72: license_no and id_number are ciphertext in the column, written through the API too. */
class CrewPiiAtRestTest extends CrewTestCase
{
    public function test_columns_hold_ciphertext_after_an_api_write(): void
    {
        $id = $this->as('supervisor')->postJson('/api/v1/crew', [
            'name' => 'Sopir Cipher', 'role' => 'driver', 'license_no' => self::SIM, 'license_class' => 'B2', 'id_number' => self::KTP,
        ])->assertCreated()->json('data.id');

        $raw = DB::table('crew_members')->where('id', $id)->first();
        foreach (['license_no' => self::SIM, 'id_number' => self::KTP] as $column => $plain) {
            $this->assertNotSame($plain, $raw->{$column});
            $this->assertStringNotContainsString($plain, (string) $raw->{$column});
            $this->assertSame($plain, Crypt::decryptString($raw->{$column}));
        }

        $this->as('supervisor')->patchJson("/api/v1/crew/{$id}", ['id_number' => '3171234567890077'])->assertOk();
        $this->assertStringNotContainsString('3171234567890077', (string) DB::table('crew_members')->where('id', $id)->value('id_number'));
    }

    public function test_ktp_must_be_16_digits_and_class_must_be_known(): void
    {
        $base = ['name' => 'X', 'role' => 'driver', 'license_no' => 'S1', 'license_class' => 'B1'];

        $this->as('supervisor')->postJson('/api/v1/crew', $base + ['id_number' => '12345'])->assertUnprocessable()->assertJsonValidationErrors(['id_number']);
        $this->as('supervisor')->postJson('/api/v1/crew', ['license_class' => 'Z9'] + $base)->assertUnprocessable()->assertJsonValidationErrors(['license_class']);
    }
}
