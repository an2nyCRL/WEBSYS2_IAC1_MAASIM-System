<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;

class RequireIntegrationToken
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($request->bearerToken() && $request->user()?->currentAccessToken() instanceof PersonalAccessToken, 401, 'A valid integration bearer token is required.');
        abort_unless($request->user()->is_active && $request->user()->isApiDeveloper(), 403, 'This account cannot use the integration API.');

        return $next($request);
    }
}
