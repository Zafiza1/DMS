<?php

namespace App\Support\Errors;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** API-SPEC 4: a JSON body that cannot be decoded answers 400 `BAD_REQUEST`, not a confusing 422. */
class RejectMalformedJson
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isJson()) {
            $body = $request->getContent();
            if ($body !== '' && ! json_validate($body)) {
                throw ApiProblem::of('BAD_REQUEST');
            }
        }

        return $next($request);
    }
}
