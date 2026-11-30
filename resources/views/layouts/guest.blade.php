<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title ?? __('EcoHorizon Global — Global Multimodal Freight Visibility Platform') }}</title>
    <meta name="description" content="{{ __('Track sea, land, and air shipments with verified delivery stages, terminal handovers, and estimated carbon emissions.') }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        [x-cloak] { display: none !important; }
        svg { max-width: 100%; display: inline-block; vertical-align: middle; }
    </style>
</head>
<body class="min-h-full flex flex-col bg-[#F8FAFC] text-[#0F172A] font-sans antialiased selection:bg-brand-teal selection:text-white">

@php
    $guestHomeBase = rtrim(\App\Services\PortalHostService::publicLandingUrl(request()), '/');
@endphp
    <!-- Top Navigation -->
    <header class="sticky top-0 z-50 bg-white/95 backdrop-blur-md border-b border-slate-200/80 transition-all shadow-2xs print:hidden" x-data="{ mobileMenuOpen: false }">
        <div class="max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-10">
            <div class="flex items-center justify-between h-16 gap-2">
                <a href="{{ $guestHomeBase }}/" class="group transition-transform hover:scale-[1.01] shrink-0">
                    <x-logo class="h-8 sm:h-9 w-auto" />
                </a>

                <nav class="hidden md:flex items-center gap-7 text-sm font-medium text-slate-600">
                    <a href="{{ $guestHomeBase }}/#track-bar" onclick="setTimeout(() => { const el = document.getElementById('tracking-search-input'); if(el) el.focus(); }, 150)" class="hover:text-brand-sky transition-colors flex items-center gap-1.5">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                        {{ __('Track Shipment') }}
                    </a>
                    <a href="{{ $guestHomeBase }}/#multimodal" onclick="window.dispatchEvent(new CustomEvent('switch-to-modes'))" class="hover:text-brand-sky transition-colors">{{ __('Multimodal Modes') }}</a>
                    <a href="{{ $guestHomeBase }}/#multimodal" onclick="window.dispatchEvent(new CustomEvent('switch-to-sla'))" class="hover:text-brand-sky transition-colors">{{ __('Service Levels') }}</a>
                    <a href="{{ $guestHomeBase }}/#sustainability" class="hover:text-brand-emerald transition-colors flex items-center gap-1">
                        <span class="w-2 h-2 rounded-full bg-brand-emerald"></span>
                        {{ __('Sustainability (CO₂e)') }}
                    </a>
                </nav>

                <!-- Single Switcher + Auth CTA + Mobile Menu Toggle -->
                <div class="flex items-center gap-2 sm:gap-3">
                    <x-language-switcher />

                    @auth
                        <a href="{{ route('dashboard') }}"
                           class="inline-flex items-center gap-2 px-3 sm:px-4 py-2 rounded-lg text-xs sm:text-sm font-semibold bg-brand-navy text-white hover:bg-slate-800 transition-colors shadow-sm">
                            <span class="hidden sm:inline">{{ __('Portal Dashboard') }}</span>
                            <span class="sm:hidden">{{ __('Portal') }}</span>
                            <span class="px-1.5 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider bg-brand-sky text-white">
                                {{ __(auth()->user()->role_display_name) }}
                            </span>
                        </a>
                    @else
                        <a href="{{ route('login') }}"
                           class="inline-flex items-center gap-1.5 px-3 sm:px-4 py-2 rounded-lg text-xs sm:text-sm font-semibold bg-brand-sky text-white hover:bg-sky-700 transition-all shadow-sm shadow-sky-600/20">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1"/></svg>
                            <span class="hidden sm:inline">{{ __('Portal Sign In') }}</span>
                            <span class="sm:hidden">{{ __('Sign In') }}</span>
                        </a>
                    @endauth

                    <button type="button" @click="mobileMenuOpen = !mobileMenuOpen"
                            class="md:hidden p-2 rounded-lg text-slate-600 hover:bg-slate-100 border border-slate-200 cursor-pointer"
                            aria-label="{{ __('Toggle navigation menu') }}">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
                    </button>
                </div>
            </div>

            <!-- Mobile Dropdown Links -->
            <div x-cloak x-show="mobileMenuOpen" x-transition class="md:hidden pb-3 pt-2 border-t border-slate-100 grid grid-cols-2 gap-2 text-xs font-semibold text-slate-700">
                <a href="{{ $guestHomeBase }}/#track-bar" @click="mobileMenuOpen = false" class="px-3 py-2 rounded-xl bg-slate-50 hover:bg-sky-50 hover:text-brand-sky">{{ __('Track Shipment') }}</a>
                <a href="{{ $guestHomeBase }}/#multimodal" @click="mobileMenuOpen = false; window.dispatchEvent(new CustomEvent('switch-to-modes'))" class="px-3 py-2 rounded-xl bg-slate-50 hover:bg-sky-50 hover:text-brand-sky">{{ __('Multimodal Modes') }}</a>
                <a href="{{ $guestHomeBase }}/#multimodal" @click="mobileMenuOpen = false; window.dispatchEvent(new CustomEvent('switch-to-sla'))" class="px-3 py-2 rounded-xl bg-slate-50 hover:bg-sky-50 hover:text-brand-sky">{{ __('Service Levels') }}</a>
                <a href="{{ $guestHomeBase }}/#sustainability" @click="mobileMenuOpen = false" class="px-3 py-2 rounded-xl bg-emerald-50/60 text-emerald-700 hover:bg-emerald-100">{{ __('Sustainability (CO₂e)') }}</a>
            </div>
        </div>
    </header>

    @if(session('success'))
        <div class="max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-10 mt-4">
            <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 flex items-start gap-3 shadow-sm">
                <svg class="w-5 h-5 text-emerald-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                <div class="text-sm font-medium">{{ session('success') }}</div>
            </div>
        </div>
    @endif

    @if(session('error'))
        <div class="max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-10 mt-4">
            <div class="p-4 rounded-xl bg-red-50 border border-red-200 text-red-800 flex items-start gap-3 shadow-sm">
                <svg class="w-5 h-5 text-red-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <div class="text-sm font-medium">{{ session('error') }}</div>
            </div>
        </div>
    @endif

    <main class="flex-grow">
        {{ $slot }}
    </main>

    <!-- Clean 1-Row Enterprise Footer (No Duplicated Language Switcher) -->
    <footer class="bg-[#0F172A] text-slate-400 border-t border-slate-800 text-xs py-6">
        <div class="max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-10 flex flex-col sm:flex-row items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <span class="font-extrabold text-white text-sm tracking-tight">EcoHorizon<span class="text-brand-teal">.Global</span></span>
                <span class="text-slate-600">|</span>
                <span class="text-[11px]">&copy; {{ date('Y') }} EcoHorizon Global. {{ __('All rights reserved.') }}</span>
            </div>
            <div class="flex items-center gap-4 text-[11px]">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-emerald-500/10 text-emerald-400 border border-emerald-500/20 font-mono">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                    {{ __('GLEC Framework v3.0 & ISO 14083 Telemetry') }}
                </span>
            </div>
        </div>
    </footer>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            if (window.location.hash === '#track' || window.location.hash === '#track-bar') {
                setTimeout(() => {
                    const searchInput = document.getElementById('tracking-search-input');
                    if (searchInput) searchInput.focus();
                }, 200);
            }
            if (window.location.hash === '#services') {
                setTimeout(() => {
                    window.dispatchEvent(new CustomEvent('switch-to-sla'));
                }, 150);
            }

            // Proactive CSRF keepalive so copied URLs / idle tabs never hit 419 Page Expired
            const refreshCsrfTokens = async () => {
                try {
                    const res = await fetch('{{ route('csrf.refresh') }}', {
                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                        credentials: 'same-origin'
                    });
                    if (!res.ok) return;
                    const data = await res.json();
                    if (!data?.token) return;
                    const meta = document.querySelector('meta[name="csrf-token"]');
                    if (meta) meta.setAttribute('content', data.token);
                    document.querySelectorAll('input[name="_token"]').forEach((input) => {
                        input.value = data.token;
                    });
                } catch (_) {
                    // Silent network retry on next interval
                }
            };

            document.addEventListener('visibilitychange', () => {
                if (document.visibilityState === 'visible') {
                    refreshCsrfTokens();
                }
            });
            setInterval(refreshCsrfTokens, 10 * 60 * 1000);
        });
    </script>
</body>
</html>
