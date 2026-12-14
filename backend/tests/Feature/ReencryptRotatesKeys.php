<?php

namespace Tests\Feature;

use Illuminate\Encryption\Encrypter;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** T-048 test helpers: rows written under an OLD key, then APP_KEY switched with the old key in APP_PREVIOUS_KEYS. */
trait ReencryptRotatesKeys
{
    protected string $oldKey;

    protected string $newKey;

    /** Encrypter of the key that is current BEFORE rotateKeys(). */
    protected function oldEncrypter(): Encrypter
    {
        $this->oldKey ??= Encrypter::generateKey((string) config('app.cipher'));

        return new Encrypter($this->oldKey, (string) config('app.cipher'));
    }

    protected function rotateKeys(): void
    {
        $this->oldEncrypter();
        $this->newKey = Encrypter::generateKey((string) config('app.cipher'));
        config(['app.key' => 'base64:'.base64_encode($this->newKey), 'app.previous_keys' => ['base64:'.base64_encode($this->oldKey)]]);
        $this->app->forgetInstance('encrypter');
        Crypt::clearResolvedInstance('encrypter');
    }

    protected function newEncrypter(): Encrypter
    {
        return new Encrypter($this->newKey, (string) config('app.cipher'));
    }

    protected function decryptsWith(Encrypter $encrypter, ?string $cipher): bool
    {
        try {
            $encrypter->decryptString((string) $cipher);

            return true;
        } catch (\Throwable) {
            return false;
        }
    }

    /** One crew row and one ERP row whose encrypted columns hold ciphertext of the OLD key. @return array{crew: string, erp: string} */
    protected function seedUnderOldKey(string $license = 'SIM-OLD-KEY-1', string $ktp = '3171234567890001', string $secret = 'erp-secret-old'): array
    {
        $old = $this->oldEncrypter();
        $crew = (string) Str::uuid();
        $erp = (string) Str::uuid();
        DB::table('crew_members')->insert([
            'id' => $crew, 'name' => 'Rotate Crew', 'role' => 'driver', 'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
            'license_no' => $old->encryptString($license), 'id_number' => $old->encryptString($ktp),
        ]);
        DB::table('erp_connections')->insert([
            'id' => $erp, 'system' => 'sap-'.Str::lower(Str::random(6)), 'base_url' => 'https://erp.example.test', 'auth_type' => 'bearer',
            'secret' => $old->encryptString($secret), 'is_active' => false, 'created_at' => now(), 'updated_at' => now(),
        ]);

        return ['crew' => $crew, 'erp' => $erp];
    }
}
