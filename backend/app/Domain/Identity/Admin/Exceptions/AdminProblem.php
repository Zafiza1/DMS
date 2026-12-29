<?php

namespace App\Domain\Identity\Admin\Exceptions;

use App\Support\Errors\ApiProblem;
use App\Support\Errors\ErrorCatalogue;
use App\Support\Language\Language;

/**
 * A business refusal of the role administration API with a stable catalogue code (API-SPEC 4 and 4a).
 *
 * Rendered by the shared exception renderer (T-058, `App\Support\Errors`); this class only names the cases.
 */
class AdminProblem extends ApiProblem
{
    /** 403 SOD-06: nobody changes their own roles, credentials or active flag; a confirmer is never the target. */
    public static function ownRole(): self
    {
        return self::of('SOD_OWN_ROLE');
    }

    /** 403 APR-0018: the primary Super Admin's roles, permissions, credentials and active flag are locked. */
    public static function primaryLocked(): self
    {
        return self::of('PRIMARY_SUPER_ADMIN_LOCKED');
    }

    /** 403 SOD-07: the confirmer is never the requester (APR-0011: another Super Admin or a Manager confirms). */
    public static function sameUser(): self
    {
        return self::of('CONFIRMATION_SAME_USER');
    }

    public static function forbidden(): self
    {
        return self::of('FORBIDDEN');
    }

    /** 409: the change is not pending any more, expired (24 h), or the state it was written against has moved. */
    public static function stale(): self
    {
        return self::of('ROLE_CHANGE_STALE');
    }

    /** 409 SOD-08 after `dms:close-setup-mode`: fewer than two active holders would remain. */
    public static function lastPrivileged(string $role): self
    {
        $message = ErrorCatalogue::message('LAST_PRIVILEGED_ROLE', ['role' => $role]);

        return self::of('LAST_PRIVILEGED_ROLE', ['role' => $role], [
            ['field' => 'roles', 'issue' => 'LAST_PRIVILEGED_ROLE', 'message' => $message, 'role' => $role],
        ]);
    }

    /** 409: one pending change per target (partial unique index uq_rcr_one_pending_per_user). */
    public static function pendingExists(string $changeId): self
    {
        $message = ErrorCatalogue::message('ROLE_CHANGE_PENDING');

        return new self(409, 'CONFLICT', $message, [
            ['field' => 'changeId', 'issue' => 'ROLE_CHANGE_PENDING', 'message' => $message, 'changeId' => $changeId],
        ]);
    }

    /** 422 NOTE_REQUIRED: a role change needs a reason of at least 5 characters. */
    public static function noteRequired(): self
    {
        return self::of('NOTE_REQUIRED', details: [
            ['field' => 'reason', 'issue' => 'NOTE_REQUIRED', 'message' => Language::pick('Alasan perubahan peran wajib diisi (minimal 5 karakter).', 'A reason for the role change is required (at least 5 characters).')],
        ]);
    }

    public static function noChange(string $field = 'roles'): self
    {
        return self::refusal($field, 'NO_CHANGE', ErrorCatalogue::message('NO_CHANGE'));
    }

    public static function roleInAddAndRemove(): self
    {
        return self::refusal('remove', 'ROLE_IN_ADD_AND_REMOVE', ErrorCatalogue::message('ROLE_IN_ADD_AND_REMOVE'));
    }

    public static function roleUnavailable(): self
    {
        return self::refusal('add', 'ROLE_UNAVAILABLE', ErrorCatalogue::message('ROLE_UNAVAILABLE'));
    }

    public static function oneSensitiveChange(): self
    {
        return self::refusal('is_active', 'ONE_SENSITIVE_CHANGE', ErrorCatalogue::message('ONE_SENSITIVE_CHANGE'));
    }

    /** 422 VALIDATION_FAILED with one issue code of the catalogue in `details[0].issue`. */
    private static function refusal(string $field, string $issue, string $message): self
    {
        return new self(422, 'VALIDATION_FAILED', $message, [['field' => $field, 'issue' => $issue, 'message' => $message]]);
    }
}
