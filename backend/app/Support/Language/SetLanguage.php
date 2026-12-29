<?php

namespace App\Support\Language;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Laravel's own texts (validation messages) follow the language of the request too. */
final class SetLanguage
{
    public function handle(Request $request, Closure $next): Response
    {
        app()->setLocale(Language::current());

        return $next($request);
    }
}
