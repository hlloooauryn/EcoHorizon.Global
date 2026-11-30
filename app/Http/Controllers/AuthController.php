<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use App\Services\PortalHostService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function showLogin(Request $request)
    {
        if (Auth::check()) {
            $expectedRoles = PortalHostService::expectedRolesForHost($request->getHost());
            if ($expectedRoles === null || in_array(Auth::user()->role, $expectedRoles, true)) {
                return $this->redirectBasedOnRole(Auth::user());
            }

            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return view('auth.login');
    }

    public function showRegister(Request $request)
    {
        if (PortalHostService::isInternalPortalHost($request->getHost())) {
            return redirect()->away(rtrim(PortalHostService::publicLandingUrl($request), '/') . '/register');
        }

        if (Auth::check()) {
            return $this->redirectBasedOnRole(Auth::user());
        }

        return view('auth.register');
    }

    public function register(Request $request)
    {
        if (PortalHostService::isInternalPortalHost($request->getHost())) {
            return redirect()->away(rtrim(PortalHostService::publicLandingUrl($request), '/') . '/register');
        }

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

        $user = new User([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'company_name' => $validated['company_name'],
            'phone' => $fullPhone !== '' ? $fullPhone : null,
            'password' => $validated['password'],
            'status' => 'active',
        ]);
        $user->role = 'customer';
        $user->save();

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
        $expectedRoles = PortalHostService::expectedRolesForHost($request->getHost());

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

    public function portalHandoff()
    {
        return redirect()->route('login');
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

