<?php

namespace App\Domain\Identity\Admin\Exceptions;

use Illuminate\Http\JsonResponse;
use RuntimeException;

/**
 * A business refusal of the role administration API with a stable catalogue code (API-SPEC 4 and 4a).
 * Same envelope as LocationProblem (`{message, error: {code, message, details}}`); T-058 will fold the codes into
 * the shared catalogue and renderer without changing callers.
 */
class AdminProblem extends RuntimeException
{
    /** @param list<array<string, mixed>> $details */
    public function __construct(
        public readonly int $status,
        public readonly string $errorCode,
        string $message,
        public readonly array $details = [],
    ) {
        parent::__construct($message);
    }

    /** 403 SOD-06: nobody changes their own roles, credentials or active flag; a confirmer is never the target. */
    public static function ownRole(): self
    {
        return new self(403, 'SOD_OWN_ROLE', 'Anda tidak dapat mengubah peran Anda sendiri.');
    }

    /** 403 SOD-07: the confirmer is never the requester (APR-0011: another Super Admin or a Manager confirms). */
    public static function sameUser(): self
    {
        return new self(403, 'CONFIRMATION_SAME_USER', 'Konfirmasi harus dari Super Admin atau Manager lain.');
    }

    public static function forbidden(): self
    {
        return new self(403, 'FORBIDDEN', 'Anda tidak berhak melakukan tindakan ini.');
    }

    /** 409: the change is not pending any more, expired (24 h), or the state it was written against has moved. */
    public static function stale(string $why = 'Perubahan peran sudah kedaluwarsa atau diubah orang lain.'): self
    {
        return new self(409, 'ROLE_CHANGE_STALE', $why);
    }

    /** 409 SOD-08 after `dms:close-setup-mode`: fewer than two active holders would remain. */
    public static function lastPrivileged(string $role): self
    {
        return new self(409, 'LAST_PRIVILEGED_ROLE', 'Minimal dua Super Admin dan dua Manager aktif harus tersisa.', [
            ['field' => 'roles', 'issue' => 'LAST_PRIVILEGED_ROLE', 'message' => 'Peran yang tidak boleh kurang dari dua pemegang aktif: '.$role.'.', 'role' => $role],
        ]);
    }

    /** 409: one pending change per target (partial unique index uq_rcr_one_pending_per_user). */
    public static function pendingExists(string $changeId): self
    {
        return new self(409, 'CONFLICT', 'Masih ada perubahan yang menunggu konfirmasi untuk pengguna ini.', [
            ['field' => 'changeId', 'issue' => 'ROLE_CHANGE_PENDING', 'message' => 'Selesaikan atau batalkan perubahan yang menunggu lebih dulu.', 'changeId' => $changeId],
        ]);
    }

    public static function noChange(): self
    {
        return self::validation('roles', 'NO_CHANGE', 'Tidak ada perubahan peran yang perlu dilakukan.');
    }

    public static function validation(string $field, string $issue, string $message): self
    {
        return new self(422, 'VALIDATION_FAILED', $message, [['field' => $field, 'issue' => $issue, 'message' => $message]]);
    }

    public function render(): JsonResponse
    {
        $body = [
            'message' => $this->getMessage(),
            'error' => ['code' => $this->errorCode, 'message' => $this->getMessage(), 'details' => $this->details],
        ];
        if ($this->status === 422) {
            $errors = [];
            foreach ($this->details as $detail) {
                $errors[$detail['field'] ?? 'roles'][] = $detail['message'] ?? $this->getMessage();
            }
            $body['errors'] = $errors;
        }

        return response()->json($body, $this->status);
    }
}
