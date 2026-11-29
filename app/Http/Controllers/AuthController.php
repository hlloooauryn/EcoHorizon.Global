<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function showLogin()
    {
        if (Auth::check()) {
            return $this->redirectBasedOnRole(Auth::user());
        }

        return view('auth.login');
    }

    public function showRegister()
    {
        if (Auth::check()) {
            return $this->redirectBasedOnRole(Auth::user());
        }

        return view('auth.register');
    }

    public function register(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'company_name' => ['required', 'string', 'max:255'],
            'phone_country_code' => ['nullable', 'string', 'max:10'],
            'phone_local' => ['nullable', 'string', 'max:40'],
            'phone' => ['nullable', 'string', 'max:50'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $fullPhone = trim((string) ($validated['phone'] ?? ''));
        if ($fullPhone === '' && !empty($validated['phone_local'])) {
            $fullPhone = trim(($validated['phone_country_code'] ?? '+62') . ' ' . $validated['phone_local']);
        }

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'company_name' => $validated['company_name'],
            'phone' => $fullPhone !== '' ? $fullPhone : null,
            'password' => $validated['password'],
            'role' => 'customer',
            'status' => 'active',
        ]);

        AuditLog::create([
            'user_id' => $user->id,
            'action' => 'REGISTER',
            'auditable_type' => User::class,
            'auditable_id' => $user->id,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'description' => "Customer {$user->email} ({$user->company_name}) registered new account.",
            'created_at' => now(),
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        if (!app()->runningUnitTests() && !str_starts_with(strtolower($request->getHost()), 'customer.')) {
            return $this->redirectToPortalHandoff($request, $user, false);
        }

        return redirect()->route('customer.dashboard')
            ->with('success', __('Welcome to EcoHorizon Global! Your customer account has been created.'));
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $email = trim($credentials['email']);
        $password = $credentials['password'];
        $remember = $request->boolean('remember');
        $host = strtolower($request->getHost());
        $expectedRoles = $this->expectedRolesForHost($host);

        if (Auth::attempt(['email' => $email, 'password' => $password], $remember)) {
            $user = Auth::user();

            if ($expectedRoles !== null && !in_array($user->role, $expectedRoles, true)) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                throw ValidationException::withMessages([
                    'email' => __('Account not found.'),
                ]);
            }

            if ($user->status !== 'active') {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                throw ValidationException::withMessages([
                    'email' => __('Your account is suspended. Please contact the administrator.'),
                ]);
            }

            // When signing in from the shared root host (localhost / 127.0.0.1) in a real browser,
            // transfer into the role's dedicated .localhost subdomain so 3 portals stay isolated.
            if ($expectedRoles === null && !app()->runningUnitTests()) {
                return $this->redirectToPortalHandoff($request, $user, $remember);
            }

            $request->session()->regenerate();

            AuditLog::create([
                'user_id' => $user->id,
                'action' => 'LOGIN',
                'auditable_type' => User::class,
                'auditable_id' => $user->id,
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'description' => "User {$user->email} logged into system.",
                'created_at' => now(),
            ]);

            return $this->redirectBasedOnRole($user);
        }

        throw ValidationException::withMessages([
            'email' => $expectedRoles !== null
                ? __('Account not found.')
                : __('The provided credentials do not match our records.'),
        ]);
    }

    public function portalHandoff(Request $request)
    {
        $rawToken = (string) $request->query('token', '');
        if ($rawToken === '') {
            return redirect()->route('login');
        }

        try {
            $payload = json_decode(Crypt::decryptString($rawToken), true, 512, JSON_THROW_ON_ERROR);
        } catch (\Throwable) {
            return redirect()->route('login')->with('error', __('Your sign-in handoff expired. Please sign in again.'));
        }

        $nonce = (string) ($payload['nonce'] ?? '');
        $prefix = (string) ($payload['prefix'] ?? '');
        $host = strtolower($request->getHost());

        if (
            $nonce === '' ||
            $prefix === '' ||
            !str_starts_with($host, $prefix . '.') ||
            (int) ($payload['exp'] ?? 0) < now()->timestamp ||
            !Cache::add('portal_handoff_' . hash('sha256', $nonce), true, 120)
        ) {
            return redirect()->route('login')->with('error', __('Your sign-in handoff expired. Please sign in again.'));
        }

        $user = User::find((int) ($payload['user_id'] ?? 0));
        $expectedRoles = $this->expectedRolesForHost($host);

        if (!$user || $user->status !== 'active' || ($expectedRoles !== null && !in_array($user->role, $expectedRoles, true))) {
            return redirect()->route('login')->with('error', __('Account not found.'));
        }

        Auth::login($user, (bool) ($payload['remember'] ?? false));
        $request->session()->regenerate();

        AuditLog::create([
            'user_id' => $user->id,
            'action' => 'LOGIN',
            'auditable_type' => User::class,
            'auditable_id' => $user->id,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'description' => "User {$user->email} logged into system via {$prefix} portal.",
            'created_at' => now(),
        ]);

        return $this->redirectBasedOnRole($user);
    }

    public function logout(Request $request)
    {
        if (Auth::check()) {
            AuditLog::create([
                'user_id' => Auth::id(),
                'action' => 'LOGOUT',
                'auditable_type' => User::class,
                'auditable_id' => Auth::id(),
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'description' => "User " . Auth::user()->email . " signed out.",
                'created_at' => now(),
            ]);
        }

        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', __('You have been safely signed out.'));
    }

    protected function subdomainIsolationEnabled(string $host): bool
    {
        $mode = strtolower((string) config('services.portal.subdomain_isolation', 'auto'));
        if (in_array($mode, ['false', '0', 'off', 'no'], true)) {
            return false;
        }

        $rootDomain = strtolower(trim((string) config('services.portal.root_domain', '')));
        if ($rootDomain !== '') {
            return $host === $rootDomain || str_ends_with($host, '.' . $rootDomain);
        }

        return $host === 'localhost'
            || $host === '127.0.0.1'
            || str_ends_with($host, '.localhost');
    }

    protected function resolveSubdomainRoot(string $host): ?string
    {
        $rootDomain = strtolower(trim((string) config('services.portal.root_domain', '')));
        if ($rootDomain !== '') {
            return $rootDomain;
        }

        if ($host === 'localhost' || $host === '127.0.0.1' || str_ends_with($host, '.localhost')) {
            return 'localhost';
        }

        return null;
    }

    protected function expectedRolesForHost(string $host): ?array
    {
        $host = strtolower($host);
        if (!$this->subdomainIsolationEnabled($host)) {
            return null;
        }

        return match (true) {
            str_starts_with($host, 'admin.') => ['admin'],
            str_starts_with($host, 'operator.') => ['operator', 'staff'],
            str_starts_with($host, 'customer.') => ['customer', 'user'],
            default => null,
        };
    }

    protected function subdomainPrefixForRole(string $role): ?string
    {
        return match ($role) {
            'admin' => 'admin',
            'operator', 'staff' => 'operator',
            'customer', 'user' => 'customer',
            default => null,
        };
    }

    protected function redirectToPortalHandoff(Request $request, User $user, bool $remember)
    {
        $host = strtolower($request->getHost());
        $prefix = $this->subdomainPrefixForRole($user->role);
        $rootDomain = $this->resolveSubdomainRoot($host);

        if ($prefix === null || $rootDomain === null || !$this->subdomainIsolationEnabled($host)) {
            $request->session()->regenerate();

            AuditLog::create([
                'user_id' => $user->id,
                'action' => 'LOGIN',
                'auditable_type' => User::class,
                'auditable_id' => $user->id,
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'description' => "User {$user->email} logged into system.",
                'created_at' => now(),
            ]);

            return $this->redirectBasedOnRole($user);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        $port = $request->getPort();
        $portSuffix = in_array($port, [80, 443], true) ? '' : ':' . $port;
        $targetOrigin = $request->getScheme() . '://' . $prefix . '.' . $rootDomain . $portSuffix;

        $token = Crypt::encryptString(json_encode([
            'user_id' => $user->id,
            'remember' => $remember,
            'prefix' => $prefix,
            'nonce' => Str::random(24),
            'exp' => now()->addSeconds(45)->timestamp,
        ], JSON_THROW_ON_ERROR));

        return redirect()->away($targetOrigin . '/portal-handoff?token=' . urlencode($token));
    }

    protected function redirectBasedOnRole(User $user)
    {
        return match ($user->role) {
            'admin' => redirect()->intended(route('admin.dashboard')),
            'operator', 'staff' => redirect()->intended(route('operator.dashboard')),
            'customer', 'user' => redirect()->intended(route('customer.dashboard')),
            default => redirect()->intended(route('home')),
        };
    }
}

