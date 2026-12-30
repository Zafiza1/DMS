<?php

namespace App\Domain\Fleet\Crew\Services;

use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Fleet\Enums\CrewRole;
use App\Domain\Fleet\Models\CrewMember;
use App\Domain\MasterData\Models\Employee;
use App\Domain\Planning\Services\TripLogins;
use App\Models\User;
use App\Support\Language\Language;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/** Connects a new field login to the crew record of its employee, so the person can sign in to the field app at once. */
final class CrewLogin
{
    /**
     * Call inside the transaction that creates the user. A helper without a crew record gets one; a driver does not,
     * because a driver needs a licence number and class first: the caller then finishes the crew form.
     */
    public function connect(User $actor, User $user, Employee $employee, CrewRole $role): ?CrewMember
    {
        $crew = CrewMember::query()->where('employee_id', $employee->id)->lockForUpdate()->first();
        if ($crew === null) {
            if ($role === CrewRole::Driver) {
                return null;
            }
            Gate::forUser($actor)->authorize('create', CrewMember::class);
            $crew = CrewMember::create(['employee_id' => $employee->id, 'name' => $employee->name, 'role' => $role, 'phone' => $employee->phone, 'is_active' => true, 'user_id' => $user->id]);
            AuditLogger::record('crew.created', $crew, null, ['name' => $crew->name, 'role' => $role->value, 'is_active' => true, 'user_id' => $user->id]);

            return $crew;
        }

        Gate::forUser($actor)->authorize('update', $crew);
        $this->refuseUnless($crew->user_id === null, 'employee_id', 'Karyawan ini sudah punya akun aplikasi lapangan.', 'This employee already has a field app login.');
        $this->refuseUnless($crew->is_active, 'employee_id', 'Karyawan ini nonaktif sebagai kru. Aktifkan dulu di Sopir & kru.', 'This employee is inactive as crew. Activate them in Drivers & crew first.');
        $this->refuseUnless($crew->role === $role, 'role',
            $crew->role === CrewRole::Driver ? 'Karyawan ini terdaftar sebagai Sopir. Pilih peran Sopir.' : 'Karyawan ini terdaftar sebagai Kernet. Pilih peran Kernet.',
            $crew->role === CrewRole::Driver ? 'This employee is registered as a driver. Choose the role Driver.' : 'This employee is registered as a helper. Choose the role Helper.');
        $crew->update(['user_id' => $user->id]);
        TripLogins::follow($crew);
        AuditLogger::record('crew.updated', $crew, ['user_id' => null], ['user_id' => $user->id]);

        return $crew;
    }

    private function refuseUnless(bool $ok, string $field, string $indonesian, string $english): void
    {
        if (! $ok) {
            throw ValidationException::withMessages([$field => Language::pick($indonesian, $english)]);
        }
    }
}
