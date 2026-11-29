<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class EnsureAnonymousIdentity
{
    public function handle(Request $request, Closure $next): Response
    {
        $anonymousId = $request->cookie('anonymous_id');
        if (! is_string($anonymousId) || ! Str::isUuid($anonymousId)) {
            $anonymousId = (string) Str::uuid();
            Cookie::queue(cookie(
                'anonymous_id',
                $anonymousId,
                60 * 24 * 365,
                '/',
                null,
                $request->isSecure(),
                true,
                false,
                'Lax',
            ));
        }

        $request->attributes->set('anonymous_id', $anonymousId);

        return $next($request);
    }
}
