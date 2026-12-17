<?php

namespace App\Domain\Field\Assist\Http\Controllers;

use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Field\Assist\Services\FieldAssistService;
use App\Domain\Field\Models\FieldEvent;
use App\Domain\Field\Models\FieldEventDiscard;
use App\Domain\Identity\Auth\DummyPasswordHash;
use App\Domain\Identity\Auth\LoginThrottle;
use App\Domain\Identity\Auth\PasswordPolicy;
use App\Models\User;
use App\Support\Errors\ApiProblem;
use App\Support\Errors\ErrorCatalogue;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Laravel\Sanctum\PersonalAccessToken;

/** Supervisor assist (T-076, SP 4.6): issue (fresh password check) plus the two routes the assist token may call. */
class FieldAssistController extends Controller
{
    private const MAX_BODY_BYTES = 1_048_576;

    private const ISO_WITH_OFFSET = '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(\.\d+)?(Z|[+-]\d{2}:\d{2})$/';

    public function __construct(private readonly FieldAssistService $assist) {}

    /** POST /auth/field-assist: the Supervisor's own web credentials, checked first and counted by the same lockout as a login. */
    public function issue(Request $request): JsonResponse
    {
        $data = $request->validate([
            'username' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string', 'max:'.PasswordPolicy::MAX_LENGTH],
            'device_id' => ['required', 'uuid'],
            'previous_user_id' => ['required', 'uuid'],
        ]);
        $throttle = LoginThrottle::for(LoginThrottle::SCOPE_FIELD, $data['username'], $request->ip());
        $throttle->ensureAvailable();
        $login = mb_strtolower(trim($data['username']));
        // APR-0018: the username; the e-mail is still accepted for accounts and app builds from before it.
        $user = User::whereRaw('lower(username) = ?', [$login])->first() ?? User::whereRaw('lower(email) = ?', [$login])->first();
        $passwordOk = Hash::check($data['password'], $user?->password ?? DummyPasswordHash::value());
        if (! $user || ! $passwordOk || ! $user->is_active) {
            $locked = $throttle->recordFailure();
            AuditLogger::record('auth.login_failed', $user ?? new User, null, ['scope' => 'assist', 'failures' => $throttle->failures()], $user?->id);
            if ($locked) {
                AuditLogger::record('auth.locked', $user ?? new User, null, ['scope' => 'assist', 'lockSeconds' => LoginThrottle::LOCK_SECONDS], $user?->id);
                throw LoginThrottle::tooMany(LoginThrottle::LOCK_SECONDS);
            }
            throw new ApiProblem(401, 'UNAUTHENTICATED', ErrorCatalogue::message('INVALID_CREDENTIALS'), [['field' => 'username', 'issue' => 'INVALID_CREDENTIALS', 'message' => ErrorCatalogue::message('INVALID_CREDENTIALS')]]);
        }
        $throttle->clear();

        [$session, $token] = $this->assist->issue($user, $data['device_id'], $data['previous_user_id']);

        return response()->json([
            'token' => $token->plainTextToken,
            'sessionId' => $session->id,
            'issuedAt' => $session->issued_at->toIso8601String(),
            'expiresAt' => $session->expires_at->toIso8601String(),
            'deviceId' => $session->device_id,
            'previousUserId' => $session->driver_user_id,
        ], 201)->header('Cache-Control', 'no-store');
    }

    /** POST /field/assist/upload-queue */
    public function uploadQueue(Request $request): JsonResponse
    {
        if (strlen((string) $request->getContent()) > self::MAX_BODY_BYTES) {
            throw ApiProblem::of('UPLOAD_TOO_LARGE', status: 413);
        }
        $session = $request->attributes->get('assist_session');
        $driverId = $session->driver_user_id;
        $data = $request->validate([
            'sentAt' => ['required', 'string', 'regex:'.self::ISO_WITH_OFFSET],
            'events' => ['required_without:discards', 'array', 'max:20'],
            'events.*.user_id' => ['required', 'uuid', Rule::in([$driverId])], // the original user: a record for anybody else is not this session's queue
            'events.*.client_event_id' => ['required', 'uuid'],
            'events.*.trip_id' => ['required', 'uuid'],
            'events.*.plan_version' => ['required', 'integer', 'min:0'],
            'events.*.type' => ['required', 'string', Rule::in(FieldEvent::TYPES)],
            'events.*.client_at' => ['required', 'string', 'regex:'.self::ISO_WITH_OFFSET],
            'events.*.payload' => ['present', 'array'],
            'events.*.on_behalf_of' => ['nullable', 'uuid'],
            'discards' => ['required_without:events', 'array', 'max:50'],
            'discards.*.client_event_id' => ['required', 'uuid'],
            'discards.*.type' => ['required', 'string', Rule::in(FieldEvent::TYPES)],
            'discards.*.trip_id' => ['required', 'uuid'],
            'discards.*.client_at' => ['required', 'string', 'regex:'.self::ISO_WITH_OFFSET],
            'discards.*.reason' => ['required', 'string', Rule::in(array_values(array_diff(FieldEventDiscard::REASONS, ['WIPED_WITH_UNSENT'])))],
            'discards.*.reason_text' => ['nullable', 'string', 'max:255', 'required_if:discards.*.reason,LAINNYA'],
            'discards.*.summary' => ['required', 'string', 'max:255'],
        ]);
        $token = $request->attributes->get('assist_token');
        $out = $this->assist->uploadQueue($session, $token, Carbon::parse($data['sentAt']), array_values($data['events'] ?? []), array_values($data['discards'] ?? []));

        return response()->json($out);
    }

    /** POST /field/assist/wipe-confirmation */
    public function wipeConfirmation(Request $request): JsonResponse
    {
        $session = $request->attributes->get('assist_session');
        $data = $request->validate([
            'device_id' => ['required', 'uuid', Rule::in([$session->device_id])],
            'previous_user_id' => ['required', 'uuid', Rule::in([$session->driver_user_id])],
            'event_count' => ['required', 'integer', 'min:0', 'max:1000'],
            'client_event_ids' => ['present', 'array', 'max:1000'],
            'client_event_ids.*' => ['uuid', 'distinct'],
        ]);
        if ((int) $data['event_count'] !== count($data['client_event_ids'])) {
            throw ApiProblem::of('VALIDATION_FAILED', details: [['field' => 'event_count', 'issue' => 'COUNT_MISMATCH', 'message' => 'event_count harus sama dengan jumlah client_event_ids.']]);
        }
        $token = $request->attributes->get('assist_token');
        $this->assist->confirmWipe($session, $token instanceof PersonalAccessToken ? $token : throw ApiProblem::of('FORBIDDEN'), $data['client_event_ids']);

        return response()->json(['ok' => true]);
    }
}
