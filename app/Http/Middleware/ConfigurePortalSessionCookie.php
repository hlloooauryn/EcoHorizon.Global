<?php

namespace App\Http\Middleware;

use App\Services\PortalHostService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ConfigurePortalSessionCookie
{
    private static ?string $baseCookieName = null;

    /**
     * Isolate session cookie names per portal host so Customer, Operator,
     * and Admin can remain signed in simultaneously in one browser without
     * overwriting each other's session or CSRF token.
     */
    public function handle(Request $request, Closure $next): Response
    {
        self::$baseCookieName ??= (string) config('session.cookie', 'ecohorizon_session');

        $cookieName = PortalHostService::sessionCookieNameForHost(
            $request->getHost(),
            self::$baseCookieName
        );

        // Keep session cookies strictly host-only (domain = null) so
        // portal hosts never collide or leak across portals.
        config([
            'session.cookie' => $cookieName,
            'session.domain' => null,
        ]);

        return $next($request);
    }
}
