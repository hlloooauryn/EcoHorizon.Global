<?php

namespace App\Services;

use Illuminate\Http\Request;

class PortalHostService
{
    /**
     * Determine whether per-host portal isolation is explicitly disabled.
     */
    public static function isIsolationDisabled(): bool
    {
        $mode = strtolower(trim((string) config('services.portal.subdomain_isolation', 'auto')));

        return in_array($mode, ['false', '0', 'off', 'no'], true);
    }

    /**
     * Resolve the dedicated portal role ('admin', 'operator', 'customer') for a request host,
     * or null when operating in generic single-domain fallback mode.
     */
    public static function resolvePortalRoleForHost(?string $host = null): ?string
    {
        if (self::isIsolationDisabled()) {
            return null;
        }

        $host = strtolower(trim((string) ($host ?? request()->getHost())));
        if ($host === '') {
            return null;
        }

        $adminHost = strtolower(trim((string) config('services.portal.admin_host', '')));
        $operatorHost = strtolower(trim((string) config('services.portal.operator_host', '')));
        $customerHost = strtolower(trim((string) config('services.portal.customer_host', '')));
        $rootDomain = strtolower(trim((string) config('services.portal.root_domain', '')));

        if ($adminHost !== '' && $host === $adminHost) {
            return 'admin';
        }
        if ($operatorHost !== '' && $host === $operatorHost) {
            return 'operator';
        }
        if ($customerHost !== '' && $host === $customerHost) {
            return 'customer';
        }

        if (str_starts_with($host, 'admin.') || preg_match('/-admin\.vercel\.app$/', $host) === 1) {
            return 'admin';
        }
        if (str_starts_with($host, 'operator.') || preg_match('/-operator\.vercel\.app$/', $host) === 1) {
            return 'operator';
        }
        if (str_starts_with($host, 'customer.')) {
            return 'customer';
        }

        if (in_array($host, ['localhost', '127.0.0.1', 'eco-horizon-global.vercel.app', 'eco-horizon.vercel.app'], true)) {
            return 'customer';
        }

        if ($rootDomain !== '' && $host === $rootDomain) {
            return 'customer';
        }

        return null;
    }

    /**
     * Map a request host to its permitted user roles during web authentication.
     *
     * @return array<int, string>|null
     */
    public static function expectedRolesForHost(?string $host = null): ?array
    {
        return match (self::resolvePortalRoleForHost($host)) {
            'admin' => ['admin'],
            'operator' => ['operator', 'staff'],
            'customer' => ['customer', 'user'],
            default => null,
        };
    }

    /**
     * Resolve whether a host is dedicated strictly to Admin or Operator operations.
     */
    public static function isInternalPortalHost(?string $host = null): bool
    {
        return in_array(self::resolvePortalRoleForHost($host), ['admin', 'operator'], true);
    }

    /**
     * Return an isolated host-only session cookie name for the current portal host.
     */
    public static function sessionCookieNameForHost(?string $host, string $defaultCookie): string
    {
        return match (self::resolvePortalRoleForHost($host)) {
            'admin' => 'ecohorizon_admin_session',
            'operator' => 'ecohorizon_operator_session',
            'customer' => 'ecohorizon_customer_session',
            default => $defaultCookie,
        };
    }

    /**
     * Resolve the canonical public Landing & Customer Portal base URL (always trailing slash).
     */
    public static function publicLandingUrl(?Request $request = null): string
    {
        $request ??= request();
        $host = strtolower($request->getHost());
        $portalRole = self::resolvePortalRoleForHost($host);

        if ($portalRole === null || $portalRole === 'customer') {
            if (str_starts_with($host, 'customer.')) {
                $targetHost = substr($host, strlen('customer.'));
                return self::buildOrigin($request, $targetHost) . '/';
            }

            return $request->getSchemeAndHttpHost() . '/';
        }

        foreach (['admin.', 'operator.'] as $prefix) {
            if (str_starts_with($host, $prefix)) {
                $targetHost = substr($host, strlen($prefix));
                if ($targetHost !== '') {
                    return self::buildOrigin($request, $targetHost) . '/';
                }
            }
        }

        $rootDomain = strtolower(trim((string) config('services.portal.root_domain', '')));
        if ($rootDomain !== '') {
            return self::buildOrigin($request, $rootDomain) . '/';
        }

        $customerHost = strtolower(trim((string) config('services.portal.customer_host', 'eco-horizon-global.vercel.app')));
        $targetHost = $customerHost !== '' ? $customerHost : 'eco-horizon-global.vercel.app';

        return 'https://' . $targetHost . '/';
    }

    /**
     * Build origin URL preserving scheme and non-standard local dev ports.
     */
    private static function buildOrigin(Request $request, string $targetHost): string
    {
        $port = $request->getPort();
        $portSuffix = in_array($port, [80, 443, null], true) ? '' : ':' . $port;

        return $request->getScheme() . '://' . $targetHost . $portSuffix;
    }
}
