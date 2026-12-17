<?php

namespace App\Domain\Identity\Admin\Console;

use App\Domain\Audit\Models\AuditLog;
use App\Domain\Identity\Auth\PasswordPolicy;
use App\Domain\Identity\Models\Department;
use App\Domain\Identity\Models\Role;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

/**
 * First privileged users of an empty production database (APR-0017). Four-eyes (SECURITY-PLAN 4.5) needs a different
 * Super Admin or a Manager to confirm any privileged grant, so a single bootstrapped admin could never grant anything:
 * this creates exactly one Super Admin and one Manager, two different people, in one transaction.
 *
 * - Refused while any active Super Admin or Manager exists, so it is no back door on a running system.
 * - Passwords come from the environment (DMS_BOOTSTRAP_SUPER_ADMIN_PASSWORD, DMS_BOOTSTRAP_MANAGER_PASSWORD), never
 *   from arguments or output: a Cloud Run Job's arguments and output end up in Cloud Logging. They pass PasswordPolicy
 *   and both users must change them at first login (`must_change_password`).
 * - One audit row `system.admins_bootstrapped` (no actor: nobody is signed in), user agent `artisan dms:bootstrap-admins`.
 * - APR-0018: the Super Admin becomes the primary Super Admin (every web permission, locked) when none exists yet; both
 *   users sign in with the username derived from their e-mail (the part before `@`).
 */
class BootstrapAdmins extends Command
{
    public const AUDIT_ACTION = 'system.admins_bootstrapped';

    public const SUPER_ADMIN_PASSWORD_ENV = 'DMS_BOOTSTRAP_SUPER_ADMIN_PASSWORD';

    public const MANAGER_PASSWORD_ENV = 'DMS_BOOTSTRAP_MANAGER_PASSWORD';

    protected $signature = 'dms:bootstrap-admins
        {--super-admin-email= : E-mail of the first Super Admin}
        {--super-admin-name= : Name of the first Super Admin}
        {--manager-email= : E-mail of the first Manager (a different person)}
        {--manager-name= : Name of the first Manager}';

    protected $description = 'Create the first Super Admin and Manager of an empty database (refused once either role has an active holder)';

    public function handle(): int
    {
        $people = [
            Role::SUPER_ADMIN => $this->person('super-admin', self::SUPER_ADMIN_PASSWORD_ENV),
            Role::MANAGER => $this->person('manager', self::MANAGER_PASSWORD_ENV),
        ];
        if (($error = $this->invalid($people)) !== null) {
            $this->error('Refused: '.$error);

            return self::FAILURE;
        }

        $created = DB::transaction(function () use ($people): ?array {
            // Serialise concurrent runs on the two privileged role rows (as RoleChangeService does); PostgreSQL refuses
            // FOR UPDATE on an aggregate, so the head-count itself is read without a lock.
            $roles = Role::query()->whereIn('code', array_keys($people))->whereNull('retired_at')->orderBy('code')->lockForUpdate()->get()->keyBy('code');
            $holders = User::query()->where('is_active', true)
                ->whereHas('roles', fn ($q) => $q->whereIn('roles.code', [Role::SUPER_ADMIN, Role::MANAGER])->whereNull('roles.retired_at'))
                ->count();
            if ($holders > 0) {
                return null;
            }
            if (User::query()->whereIn('email', array_column($people, 'email'))->exists()) {
                return [];
            }

            $departmentId = Department::query()->where('code', 'MANAGEMENT')->value('id');
            $ids = [];
            foreach ($people as $code => $person) {
                $user = new User(['name' => $person['name'], 'email' => $person['email'], 'password' => $person['password'],
                    'department_id' => $departmentId, 'is_active' => true]);
                $user->must_change_password = true;
                // APR-0018: the bootstrapped Super Admin is the primary one (all web permissions, locked) unless one exists.
                if ($code === Role::SUPER_ADMIN && ! User::query()->where('is_primary_super_admin', true)->exists()) {
                    $user->is_primary_super_admin = true;
                }
                $user->save();
                $user->roles()->attach($roles[$code]->id, ['granted_at' => now(), 'granted_by' => null, 'role_change_request_id' => null]);
                $ids[$code] = $user->id;
            }

            AuditLog::create([
                'actor_user_id' => null,
                'action' => self::AUDIT_ACTION,
                'entity_type' => 'system',
                'entity_id' => null,
                'before' => null,
                'after' => ['superAdmin' => $ids[Role::SUPER_ADMIN], 'manager' => $ids[Role::MANAGER], 'mustChangePassword' => true],
                'ip' => null,
                'user_agent' => 'artisan dms:bootstrap-admins',
            ]);

            return $ids;
        });

        if ($created === null) {
            $this->error('Refused: an active Super Admin or Manager already exists. Use the role administration screens.');

            return self::FAILURE;
        }
        if ($created === []) {
            $this->error('Refused: a user with one of these e-mails already exists.');

            return self::FAILURE;
        }
        $this->info('Created the first Super Admin and Manager. Both must change their password at first login.');

        return self::SUCCESS;
    }

    /** @return array{email: string, name: string, password: string} */
    private function person(string $prefix, string $passwordEnv): array
    {
        return [
            'email' => mb_strtolower(trim((string) $this->option("{$prefix}-email"))),
            'name' => trim((string) $this->option("{$prefix}-name")),
            'password' => (string) (getenv($passwordEnv) ?: ($_SERVER[$passwordEnv] ?? '')),
        ];
    }

    /** @param  array<string, array{email: string, name: string, password: string}>  $people */
    private function invalid(array $people): ?string
    {
        foreach ($people as $code => $person) {
            $env = $code === Role::SUPER_ADMIN ? self::SUPER_ADMIN_PASSWORD_ENV : self::MANAGER_PASSWORD_ENV;
            $validator = Validator::make($person, [
                'email' => ['required', 'email', 'max:255'],
                'name' => ['required', 'string', 'max:255'],
                'password' => array_merge(['required', 'string'], PasswordPolicy::rules($person['email'])),
            ]);
            if ($validator->fails()) {
                $field = array_key_first($validator->errors()->toArray());

                return $field === 'password' ? "{$env} is missing or does not meet the password policy" : "{$code} {$field} is invalid";
            }
        }
        if ($people[Role::SUPER_ADMIN]['email'] === $people[Role::MANAGER]['email']) {
            return 'the Super Admin and the Manager must be two different people (different e-mails)';
        }
        if (hash_equals($people[Role::SUPER_ADMIN]['password'], $people[Role::MANAGER]['password'])) {
            return 'the two temporary passwords must differ';
        }

        return null;
    }
}
