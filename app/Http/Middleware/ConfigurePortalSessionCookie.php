<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ConfigurePortalSessionCookie
{
    private static ?string $baseCookieName = null;

    /**
     * Isolate session cookie names per portal subdomain so Customer, Operator,
     * and Admin can remain signed in simultaneously in one browser without
     * overwriting each other's session or CSRF token.
     */
    public function handle(Request $request, Closure $next): Response
    {
        self::$baseCookieName ??= (string) config('session.cookie', 'ecohorizon_session');

        $host = strtolower($request->getHost());
        $isolationMode = strtolower((string) config('services.portal.subdomain_isolation', 'auto'));
        $isolationDisabled = in_array($isolationMode, ['false', '0', 'off', 'no'], true);

        $cookieName = $isolationDisabled ? self::$baseCookieName : match (true) {
            str_starts_with($host, 'admin.') => 'ecohorizon_admin_session',
            str_starts_with($host, 'operator.') => 'ecohorizon_operator_session',
            str_starts_with($host, 'customer.') => 'ecohorizon_customer_session',
            default => self::$baseCookieName,
        };

        // Keep session cookies strictly host-only (domain = null) so
        // subdomains never collide or leak across portals.
        config([
            'session.cookie' => $cookieName,
            'session.domain' => null,
        ]);

        return $next($request);
    }
}
