<?php

namespace App\Domain\Integrations\Erp\DeliveryStatus;

use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Lets only the ERP in, by its status key as a Bearer token. A user token is not enough. */
class RequireErpStatusKey
{
    public function __construct(private readonly ErpStatusKey $key) {}

    public function handle(Request $request, Closure $next): Response
    {
        return $this->key->accepts($request->bearerToken()) ? $next($request) : throw new AuthenticationException;
    }
}
