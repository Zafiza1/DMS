<?php

namespace App\Domain\Identity\Auth;

use Closure;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;

/**
 * Route middleware alias `abilities` (`abilities:web` on every office route; API-SPEC 3, SECURITY-PLAN 4.2).
 *
 * Unlike Sanctum's own `CheckAbilities`, a wildcard token (`['*']`) does not pass: the token must list every named
 * ability explicitly. A `field` token on an office route is therefore 403 `FORBIDDEN`, and so is a `*` token.
 * A request authenticated without a personal access token (first-party session, `actingAs` in tests) is not
 * a bearer token and passes; its permissions are still checked by the policies.
 */
class RequireTokenAbility
{
    public function handle(Request $request, Closure $next, string ...$abilities): Response
    {
        $token = $request->user()?->currentAccessToken();

        if ($token instanceof PersonalAccessToken) {
            $granted = (array) $token->abilities;
            if (in_array('*', $granted, true) || array_diff($abilities, $granted) !== []) {
                return response()->json([
                    'message' => 'Token ini tidak boleh dipakai untuk fungsi ini.',
                    'error' => ['code' => 'FORBIDDEN', 'message' => 'Token ini tidak boleh dipakai untuk fungsi ini.', 'details' => []],
                ], 403);
            }
        }

        return $next($request);
    }
}
