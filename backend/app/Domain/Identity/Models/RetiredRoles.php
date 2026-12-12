<?php

namespace App\Domain\Identity\Models;

/**
 * The seven role codes retired by CR-0001 (SECURITY-PLAN §5.2, T-66). They hold no permission, are never
 * granted again and are never reused, `admin` included (the new top role is `super_admin`). The codes stay
 * in the `roles` table with `retired_at` set and `channel` none so the 020 cutover and old audit rows resolve.
 *
 * Nothing but the seeder, the cutover and tests may reference this class: authorization code never names
 * a retired role (RbacCatalogueTest::no_policy_references_retired_role).
 */
final class RetiredRoles
{
    public const REQUESTER = 'requester';

    public const APPROVER = 'approver';

    public const PLANNER = 'planner';

    public const FLEET_COORDINATOR = 'fleet_coordinator';

    public const WAREHOUSE = 'warehouse';

    public const ADMIN = 'admin';

    public const AUDITOR = 'auditor';

    public const CODES = [
        self::REQUESTER, self::APPROVER, self::PLANNER, self::FLEET_COORDINATOR,
        self::WAREHOUSE, self::ADMIN, self::AUDITOR,
    ];
}
