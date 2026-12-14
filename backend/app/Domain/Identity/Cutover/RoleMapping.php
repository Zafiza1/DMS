<?php

namespace App\Domain\Identity\Cutover;

use App\Domain\Identity\Models\RetiredRoles;
use App\Domain\Identity\Models\Role;

/**
 * The role mapping table of CR-0001 section 3b, as a pure function (no database).
 *
 *  - `admin` becomes `super_admin` only for a user on the signed list (explicit, user by user); otherwise the role is dropped.
 *  - `planner` and `fleet_coordinator` become ONE `supervisor` row, also for a user holding both.
 *  - `manager`, `driver` (and a role already new: `super_admin`, `supervisor`, `dist_admin`, `helper`) stay as they are.
 *  - `requester`, `approver`, `warehouse`, `auditor` are removed.
 *  - `dist_admin` is never assigned here: Super Admins assign it after the cutover under the four-eyes rules.
 */
final class RoleMapping
{
    /** Roles the cutover may grant (the rollback removes every grant of these four). */
    public const GRANTED = [Role::SUPER_ADMIN, Role::DIST_ADMIN, Role::SUPERVISOR, Role::HELPER];

    /**
     * @param  list<string>  $oldCodes  the role codes the user holds before the cutover
     * @return list<string> the role codes the user holds afterwards, sorted, no duplicates
     */
    public static function map(array $oldCodes, bool $onSignedList): array
    {
        $new = [];
        foreach ($oldCodes as $code) {
            $target = match (true) {
                $code === RetiredRoles::ADMIN => $onSignedList ? Role::SUPER_ADMIN : null,
                in_array($code, [RetiredRoles::PLANNER, RetiredRoles::FLEET_COORDINATOR], true) => Role::SUPERVISOR,
                in_array($code, Role::ACTIVE, true) => $code,
                default => null, // requester, approver, warehouse, auditor and any unknown code
            };
            if ($target !== null) {
                $new[$target] = true;
            }
        }
        $codes = array_keys($new);
        sort($codes);

        return $codes;
    }
}
