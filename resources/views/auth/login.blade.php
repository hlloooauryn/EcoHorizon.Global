@php
    $portalRole = \App\Services\PortalHostService::resolvePortalRoleForHost(request()->getHost());
    $publicHomeUrl = \App\Services\PortalHostService::publicLandingUrl(request());
    $portalContext = match ($portalRole) {
        'admin' => [
            'badge' => __('Admin Control Tower'),
            'badge_class' => 'bg-sky-50 text-sky-700 border-sky-200',
            'allow_register' => false,
            'home_url' => $publicHomeUrl,
        ],
        'operator' => [
            'badge' => __('Operations Desk'),
            'badge_class' => 'bg-teal-50 text-teal-700 border-teal-200',
            'allow_register' => false,
            'home_url' => $publicHomeUrl,
        ],
        'customer' => [
            'badge' => __('Customer Radar'),
            'badge_class' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
            'allow_register' => true,
            'home_url' => $publicHomeUrl,
        ],
        default => [
            'badge' => __('Unified Role Sign In'),
            'badge_class' => 'bg-slate-100 text-slate-700 border-slate-200',
            'allow_register' => true,
            'home_url' => $publicHomeUrl,
        ],
    };
@endphp
<x-guest-layout title="{{ __('Sign In — EcoHorizon Global') }}">
    <div class="min-h-[calc(100vh-140px)] flex items-center justify-center py-8 sm:py-12 px-4 sm:px-6 lg:px-8">
        <div class="max-w-md w-full space-y-6 bg-white p-6 sm:p-10 rounded-3xl border border-slate-200/90 shadow-lg shadow-slate-200/50">
            <div class="text-center">
                <a href="{{ $portalContext['home_url'] }}" class="inline-block mb-3">
                    <x-logo class="h-10 w-auto" />
                </a>
                <div class="mb-2">
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase tracking-wider border {{ $portalContext['badge_class'] }}">
                        {{ $portalContext['badge'] }}
                    </span>
                </div>
                <h2 class="text-2xl font-bold tracking-tight text-slate-900">{{ __('Sign in to EcoHorizon Global') }}</h2>
                <p class="mt-1.5 text-xs text-slate-500">
                    {{ __('Access real-time cargo visibility, dispatch operations, and carbon telemetry.') }}
                </p>
            </div>

            <form class="space-y-4" action="{{ route('login') }}" method="POST">
                @csrf

                <div>
                    <label for="email" class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1">{{ __('Email Address') }}</label>
                    <input id="email"
                           name="email"
                           type="email"
                           autocomplete="email"
                           required
                           autofocus
                           value="{{ old('email') }}"
                           class="w-full px-3.5 py-2.5 rounded-xl border {{ $errors->has('email') ? 'border-red-300 ring-1 ring-red-300' : 'border-slate-300' }} text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-brand-sky focus:border-brand-sky bg-white"
                           placeholder="name@company.com">
                    @error('email')
                        <p class="mt-1 text-xs text-red-600 font-medium">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password" class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1">{{ __('Password') }}</label>
                    <input id="password"
                           name="password"
                           type="password"
                           autocomplete="current-password"
                           required
                           class="w-full px-3.5 py-2.5 rounded-xl border {{ $errors->has('password') ? 'border-red-300 ring-1 ring-red-300' : 'border-slate-300' }} text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-brand-sky focus:border-brand-sky bg-white"
                           placeholder="••••••••">
                    @error('password')
                        <p class="mt-1 text-xs text-red-600 font-medium">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex items-center justify-between text-xs">
                    <label class="flex items-center text-slate-600 cursor-pointer">
                        <input type="checkbox" name="remember" class="w-4 h-4 rounded border-slate-300 text-brand-sky focus:ring-brand-sky">
                        <span class="ml-2 font-medium">{{ __('Remember this device') }}</span>
                    </label>
                    <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">
                        {{ __('Role-Based Portal') }}
                    </span>
                </div>

                <div>
                    <button type="submit"
                            class="w-full py-2.5 px-4 rounded-xl text-sm font-semibold text-white bg-gradient-to-r from-brand-sky via-brand-teal to-brand-emerald hover:opacity-95 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-brand-sky shadow-md shadow-sky-600/20 transition-all cursor-pointer">
                        {{ __('Sign In to Dashboard') }}
                    </button>
                </div>
            </form>

            @if($portalContext['allow_register'])
                <div class="text-center text-xs text-slate-600 pt-3 border-t border-slate-100">
                    <span>{{ __("Don't have a customer account?") }}</span>
                    <a href="{{ route('register') }}" class="font-bold text-brand-sky hover:underline ml-1">
                        {{ __('Create an Account') }} &rarr;
                    </a>
                </div>
            @endif

            <div class="flex items-center justify-center text-xs text-slate-500 pt-2 border-t border-slate-100">
                <a href="{{ $portalContext['home_url'] }}" class="hover:text-brand-sky transition-colors inline-flex items-center gap-1">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                    <span>{{ __('Back to Public Tracking & Landing Page') }}</span>
                </a>
            </div>
        </div>
    </div>
</x-guest-layout>
