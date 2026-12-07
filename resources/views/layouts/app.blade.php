<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-slate-50">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title ?? __('EcoHorizon Global Cockpit') }}</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        [x-cloak] { display: none !important; }
        svg { max-width: 100%; display: inline-block; vertical-align: middle; }
    </style>
</head>
<body class="h-full flex antialiased text-[#0F172A] bg-[#F8FAFC] overflow-x-hidden" x-data="{ mobileNavOpen: false }">
    @php
        $user = auth()->user();
        $isAdmin = $user->isAdmin();
        $isOperator = $user->isOperator() && !$isAdmin;
        $isCustomer = $user->isCustomer();
        $dashboardRoute = $isAdmin ? route('admin.dashboard') : ($isOperator ? route('operator.dashboard') : route('customer.dashboard'));
        $isDashboard = request()->routeIs('*.dashboard');
        $portalHomeUrl = \App\Services\PortalHostService::publicLandingUrl(request());
        $navActiveClass = 'bg-white text-[#0284C7] font-bold shadow-sm';
        $navInactiveClass = 'text-white/90 hover:bg-white/15 hover:text-white';
    @endphp

    <!-- Mobile Backdrop -->
    <div x-cloak x-show="mobileNavOpen" x-transition.opacity
         @click="mobileNavOpen = false"
         class="fixed inset-0 z-40 bg-slate-900/50 backdrop-blur-sm lg:hidden print:hidden"></div>

    <!-- Unified Role-Aware Ocean Gradient Sidebar (Desktop fixed + Mobile slide drawer) -->
    <aside :class="mobileNavOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
           class="fixed inset-y-0 left-0 z-50 w-64 bg-gradient-to-b from-[#0284C7] via-[#0891B2] to-[#0D9488] text-white flex flex-col shrink-0 border-r border-teal-700/30 shadow-xl transition-transform duration-200 ease-out lg:static lg:shadow-lg print:hidden">
        <div class="h-16 flex items-center justify-between px-6 border-b border-white/15">
            <a href="{{ $portalHomeUrl }}" class="flex items-center gap-2">
                <x-logo class="h-8 w-auto" :light="true" />
            </a>
            <button type="button" @click="mobileNavOpen = false"
                    class="lg:hidden p-1.5 rounded-lg text-white/85 hover:text-white hover:bg-white/15 cursor-pointer"
                    aria-label="{{ __('Close navigation menu') }}">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <!-- Mobile Quick Search Inside Drawer -->
        <div class="px-4 pt-3 pb-1 sm:hidden">
            <form action="{{ route('tracking.index') }}" method="GET" class="relative flex items-center">
                <input type="text" name="tracking_number" placeholder="{{ __('Search tracking #, item, or HS code...') }}"
                       class="w-full pl-8 pr-3 py-2 text-xs rounded-xl bg-white/15 border border-white/25 text-white placeholder-sky-100/80 focus:bg-white focus:text-slate-900 focus:outline-none">
                <svg class="w-3.5 h-3.5 text-sky-100 absolute left-2.5 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
            </form>
        </div>

        <!-- Role Identity Badge Panel -->
        <div class="px-6 py-4 border-b border-white/15 bg-white/10 backdrop-blur-sm">
            <div class="text-[11px] uppercase tracking-wider font-semibold text-sky-100/85">{{ __('Signed in as') }}</div>
            <div class="font-bold text-white truncate mt-0.5">{{ $user->name }}</div>
            <div class="mt-1.5 flex items-center justify-between gap-2">
                <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider bg-white/20 text-white border border-white/30">
                    {{ __($user->role_display_name) }}
                </span>
                <span class="text-[11px] text-sky-100/85 truncate max-w-[110px]" title="{{ $user->company_name }}">
                    {{ $user->company_name ?? 'EcoHorizon Network' }}
                </span>
            </div>
        </div>

        <!-- Role-Segregated Navigation Menu -->
        <nav class="flex-1 px-4 py-4 space-y-1.5 overflow-y-auto text-sm font-medium">
            @if($isAdmin)
                <div class="px-3 pb-1 text-[10px] font-bold uppercase tracking-wider text-sky-100/75">{{ __('Control Tower') }}</div>
                <a href="{{ route('admin.dashboard') }}"
                   class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition-all {{ request()->routeIs('admin.dashboard') ? $navActiveClass : $navInactiveClass }}">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                    <span>{{ __('Control Tower') }}</span>
                </a>
                <a href="{{ route('shipments.index') }}"
                   class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition-all {{ request()->routeIs('shipments.*') && !request('exception_status') ? $navActiveClass : $navInactiveClass }}">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                    <span>{{ __('All Shipments') }}</span>
                </a>
                <a href="{{ route('tracking.index') }}"
                   class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition-all {{ request()->routeIs('tracking.*') ? $navActiveClass : $navInactiveClass }}">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    <span>{{ __('Live Tracking') }}</span>
                </a>
                <a href="{{ route('shipments.index', ['exception_status' => 'active']) }}"
                   class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition-all {{ request('exception_status') === 'active' ? 'bg-white text-red-700 font-bold shadow-sm' : $navInactiveClass }}">
                    <svg class="w-4 h-4 shrink-0 {{ request('exception_status') === 'active' ? 'text-red-600' : 'text-amber-200' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                    <span>{{ __('Active Exceptions') }}</span>
                </a>
                <a href="{{ route('operator.reports.index') }}"
                   class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition-all {{ request()->routeIs('operator.reports.*') ? $navActiveClass : $navInactiveClass }}">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    <span>{{ __('Executive SLA Report') }}</span>
                </a>

                <div class="pt-3 pb-1">
                    <div class="text-[10px] font-bold uppercase tracking-wider text-sky-100/75 px-3">{{ __('Platform Governance') }}</div>
                </div>
                <a href="{{ route('admin.users.index') }}"
                   class="flex items-center gap-3 px-3 py-2 rounded-lg text-xs transition-colors {{ request()->routeIs('admin.users.*') ? $navActiveClass : 'text-white/85 hover:bg-white/15 hover:text-white' }}">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                    <span>{{ __('User Management') }}</span>
                </a>
                <a href="{{ route('admin.carriers.index') }}"
                   class="flex items-center gap-3 px-3 py-2 rounded-lg text-xs transition-colors {{ request()->routeIs('admin.carriers.*') ? $navActiveClass : 'text-white/85 hover:bg-white/15 hover:text-white' }}">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10a1 1 0 001 1h1m8-1a1 1 0 01-1 1H9m4-1V8a1 1 0 011-1h2.586a1 1 0 01.707.293l3.414 3.414a1 1 0 01.293.707V16a1 1 0 01-1 1h-1"/></svg>
                    <span>{{ __('Master Carriers') }}</span>
                </a>
                <a href="{{ route('admin.locations.index') }}"
                   class="flex items-center gap-3 px-3 py-2 rounded-lg text-xs transition-colors {{ request()->routeIs('admin.locations.*') ? $navActiveClass : 'text-white/85 hover:bg-white/15 hover:text-white' }}">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/></svg>
                    <span>{{ __('Master Locations') }}</span>
                </a>
                <a href="{{ route('admin.emission-factors.index') }}"
                   class="flex items-center gap-3 px-3 py-2 rounded-lg text-xs transition-colors {{ request()->routeIs('admin.emission-factors.*') ? $navActiveClass : 'text-white/85 hover:bg-white/15 hover:text-white' }}">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3.055 11H5a2 2 0 012 2v1a2 2 0 002 2 2 2 0 012 2v2.945M8 3.935V5.5A2.5 2.5 0 0010.5 8h.5a2 2 0 012 2 2 2 0 104 0 2 2 0 012-2h1.064M15 20.488V18a2 2 0 012-2h3.064M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>{{ __('Emission Factors') }}</span>
                </a>
                <a href="{{ route('admin.delay-thresholds.edit') }}"
                   class="flex items-center gap-3 px-3 py-2 rounded-lg text-xs transition-colors {{ request()->routeIs('admin.delay-thresholds.*') ? $navActiveClass : 'text-white/85 hover:bg-white/15 hover:text-white' }}">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>{{ __('Delay Thresholds') }}</span>
                </a>
                <a href="{{ route('admin.audit-logs.index') }}"
                   class="flex items-center gap-3 px-3 py-2 rounded-lg text-xs transition-colors {{ request()->routeIs('admin.audit-logs.*') ? $navActiveClass : 'text-white/85 hover:bg-white/15 hover:text-white' }}">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    <span>{{ __('Audit Trail Logs') }}</span>
                </a>

            @elseif($isOperator)
                <div class="px-3 pb-1 text-[10px] font-bold uppercase tracking-wider text-sky-100/75">{{ __('Operations Desk') }}</div>
                <a href="{{ route('operator.dashboard') }}"
                   class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition-all {{ request()->routeIs('operator.dashboard') ? $navActiveClass : $navInactiveClass }}">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                    <span>{{ __('Operations Desk') }}</span>
                </a>
                <a href="{{ route('shipments.index') }}"
                   class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition-all {{ request()->routeIs('shipments.*') && !request('exception_status') ? $navActiveClass : $navInactiveClass }}">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                    <span>{{ __('Shipments') }}</span>
                </a>
                <a href="{{ route('tracking.index') }}"
                   class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition-all {{ request()->routeIs('tracking.*') ? $navActiveClass : $navInactiveClass }}">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    <span>{{ __('Tracking') }}</span>
                </a>
                <a href="{{ route('shipments.index', ['exception_status' => 'active']) }}"
                   class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition-all {{ request('exception_status') === 'active' ? 'bg-white text-red-700 font-bold shadow-sm' : $navInactiveClass }}">
                    <svg class="w-4 h-4 shrink-0 {{ request('exception_status') === 'active' ? 'text-red-600' : 'text-amber-200' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                    <span>{{ __('Exception Queue') }}</span>
                </a>
                <a href="{{ route('sustainability.index') }}"
                   class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition-all {{ request()->routeIs('sustainability.*') ? $navActiveClass : $navInactiveClass }}">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17a2 2 0 11-4 0 2 2 0 014 0zM19 17a2 2 0 11-4 0 2 2 0 014 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10a1 1 0 001 1h1m8-1a1 1 0 01-1 1H9m4-1V8a1 1 0 011-1h2.586a1 1 0 01.707.293l3.414 3.414a1 1 0 01.293.707V16a1 1 0 01-1 1h-1"/></svg>
                    <span>{{ __('Carriers') }}</span>
                </a>
                <a href="{{ route('operator.reports.index') }}"
                   class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition-all {{ request()->routeIs('operator.reports.*') ? $navActiveClass : $navInactiveClass }}">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    <span>{{ __('SLA Reports') }}</span>
                </a>

            @else
                <div class="px-3 pb-1 text-[10px] font-bold uppercase tracking-wider text-sky-100/75">{{ __('Client Freight Portal') }}</div>
                <a href="{{ route('customer.dashboard') }}"
                   class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition-all {{ request()->routeIs('customer.dashboard') ? $navActiveClass : $navInactiveClass }}">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                    <span>{{ __('My Freight Radar') }}</span>
                </a>
                <a href="{{ route('shipments.index') }}"
                   class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition-all {{ request()->routeIs('shipments.*') ? $navActiveClass : $navInactiveClass }}">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                    <span>{{ __('My Shipments') }}</span>
                </a>
                <a href="{{ route('tracking.index') }}"
                   class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition-all {{ request()->routeIs('tracking.*') ? $navActiveClass : $navInactiveClass }}">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    <span>{{ __('Track My Cargo') }}</span>
                </a>
                <a href="{{ route('sustainability.index') }}"
                   class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition-all {{ request()->routeIs('sustainability.*') ? $navActiveClass : $navInactiveClass }}">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3.055 11H5a2 2 0 012 2v1a2 2 0 002 2 2 2 0 012 2v2.945M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>{{ __('My ESG Analytics') }}</span>
                </a>
                <a href="{{ route('customer.reports.index') }}"
                   class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition-all {{ request()->routeIs('customer.reports.*') ? $navActiveClass : $navInactiveClass }}">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    <span>{{ __('My ESG Statement') }}</span>
                </a>
            @endif
        </nav>

        <!-- Sidebar Sign Out Only (Single Switcher Lives in Topbar) -->
        <div class="p-4 border-t border-white/15">
            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit"
                        class="w-full flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium text-white/85 hover:text-white hover:bg-white/15 transition-colors cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                    <span>{{ __('Sign Out') }}</span>
                </button>
            </form>
        </div>
    </aside>

    <!-- Main Workspace Area -->
    <div class="flex-1 flex flex-col min-w-0 overflow-y-auto print:overflow-visible">
        <!-- Unified Topbar -->
        <header class="h-16 bg-white border-b border-slate-200 px-4 sm:px-6 lg:px-8 flex items-center justify-between gap-2 sm:gap-3 sticky top-0 z-30 shadow-sm print:hidden">
            <div class="flex items-center gap-2.5 sm:gap-3 min-w-0 flex-1">
                <button type="button" @click="mobileNavOpen = !mobileNavOpen"
                        class="lg:hidden p-2 rounded-xl text-slate-600 hover:text-brand-sky hover:bg-slate-100 border border-slate-200 cursor-pointer shrink-0"
                        aria-label="{{ __('Open navigation menu') }}">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
                </button>
                @php $resolvedHeader = isset($header) ? __(trim(strip_tags((string) $header))) : __('Dashboard'); @endphp
                <h1 class="text-sm sm:text-lg xl:text-xl font-extrabold text-slate-900 tracking-tight truncate" title="{{ $resolvedHeader }}">{{ $resolvedHeader }}</h1>
            </div>

            <div class="flex items-center gap-1.5 sm:gap-3 shrink-0">
                <a href="{{ $portalHomeUrl }}"
                   class="inline-flex items-center gap-1.5 px-2.5 sm:px-3 py-1.5 rounded-xl text-xs font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 border border-slate-200/90 transition-all shadow-sm whitespace-nowrap shrink-0"
                   title="{{ __('Back to Landing Page') }}">
                    <svg class="w-3.5 h-3.5 text-brand-sky shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                    <span class="hidden md:inline">{{ __('Landing Page') }}</span>
                </a>

                <!-- Single Authoritative Language Switcher -->
                <x-language-switcher />

                <!-- Role-Scoped Tracking Search -->
                <form action="{{ route('tracking.index') }}" method="GET" class="relative hidden sm:flex items-center shrink-0">
                    <input type="text" name="tracking_number" placeholder="{{ __('Search tracking #, item, or HS code...') }}"
                           class="w-40 lg:w-52 xl:w-64 pl-8 pr-3 py-1.5 text-xs rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-sky focus:border-brand-sky text-slate-800 transition-all">
                    <svg class="w-3.5 h-3.5 text-slate-400 absolute left-2.5 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                </form>

                <!-- Real DB Notifications Dropdown -->
                <div class="relative" x-data="{ notifOpen: false }" @click.away="notifOpen = false">
                    <button type="button" @click="notifOpen = !notifOpen"
                            class="relative p-2 rounded-xl text-slate-500 hover:text-slate-700 hover:bg-slate-100 transition-colors flex items-center justify-center cursor-pointer"
                            title="{{ __('Notifications') }}">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
                        @if(($headerUnreadCount ?? 0) > 0)
                            <span class="absolute -top-0.5 -right-0.5 min-w-[18px] h-[18px] px-1 bg-red-600 text-white text-[10px] font-bold rounded-full flex items-center justify-center ring-2 ring-white">
                                {{ $headerUnreadCount > 9 ? '9+' : $headerUnreadCount }}
                            </span>
                        @endif
                    </button>

                    <div x-cloak x-show="notifOpen" x-transition
                         class="absolute right-0 mt-2 w-[calc(100vw-2rem)] sm:w-80 bg-white rounded-2xl border border-slate-200 shadow-xl z-50 overflow-hidden">
                        <div class="px-4 py-3 border-b border-slate-100 bg-slate-50 flex items-center justify-between">
                            <span class="text-xs font-bold text-slate-800">{{ __('Notifications') }}</span>
                            @if(($headerUnreadCount ?? 0) > 0)
                                <form action="{{ route('notifications.read-all') }}" method="POST">
                                    @csrf
                                    <button type="submit" class="text-[11px] font-semibold text-brand-sky hover:underline cursor-pointer">
                                        {{ __('Mark all as read') }}
                                    </button>
                                </form>
                            @endif
                        </div>
                        <div class="max-h-72 overflow-y-auto divide-y divide-slate-100">
                            @forelse(($headerNotifications ?? collect()) as $notif)
                                <form action="{{ route('notifications.read', $notif->id) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="w-full text-left px-4 py-3 hover:bg-slate-50 transition-colors flex items-start gap-2.5 cursor-pointer {{ $notif->is_read ? 'opacity-70' : 'bg-sky-50/40' }}">
                                        <span class="w-2 h-2 rounded-full mt-1.5 shrink-0 {{ $notif->is_read ? 'bg-slate-300' : 'bg-brand-sky' }}"></span>
                                        <div class="min-w-0 flex-1">
                                            <div class="text-xs font-bold text-slate-900 truncate">{{ $notif->title }}</div>
                                            <div class="text-[11px] text-slate-600 line-clamp-2 mt-0.5">{{ $notif->message }}</div>
                                            <div class="text-[10px] text-slate-400 font-mono mt-1">
                                                {{ $notif->created_at?->copy()->setTimezone('UTC')->format('Y-m-d H:i') }} UTC
                                            </div>
                                        </div>
                                    </button>
                                </form>
                            @empty
                                <div class="px-4 py-6 text-center text-xs text-slate-400">
                                    {{ __('All caught up — no notifications.') }}
                                </div>
                            @endforelse
                        </div>
                    </div>
                </div>

                <!-- User Profile Pill -->
                <div class="flex items-center gap-2.5 pl-3 border-l border-slate-200">
                    <div class="w-8 h-8 rounded-full bg-brand-sky text-white flex items-center justify-center font-bold text-xs shadow-xs">
                        {{ strtoupper(substr($user->name, 0, 2)) }}
                    </div>
                    <div class="hidden md:block">
                        <div class="text-xs font-bold text-slate-800 leading-tight">{{ $user->name }}</div>
                        <div class="text-[10px] text-slate-400">{{ __($user->role_display_name) }}</div>
                    </div>
                </div>
            </div>
        </header>

        <!-- Flash Messages -->
        @if(session('success'))
            <div class="px-6 sm:px-8 pt-4">
                <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 flex items-start gap-3 shadow-sm">
                    <svg class="w-5 h-5 text-emerald-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                    <div class="text-sm font-medium">{{ session('success') }}</div>
                </div>
            </div>
        @endif

        @if(session('error'))
            <div class="px-6 sm:px-8 pt-4">
                <div class="p-4 rounded-xl bg-red-50 border border-red-200 text-red-800 flex items-start gap-3 shadow-sm">
                    <svg class="w-5 h-5 text-red-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <div class="text-sm font-medium">{{ session('error') }}</div>
                </div>
            </div>
        @endif

        @if($errors->any())
            <div class="px-6 sm:px-8 pt-4">
                <div class="p-4 rounded-xl bg-red-50 border border-red-200 text-red-800 shadow-sm">
                    <div class="font-semibold text-sm mb-1">{{ __('Please correct the following errors:') }}</div>
                    <ul class="list-disc list-inside text-xs space-y-1">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        @endif

        <main class="p-4 sm:p-6 lg:p-8 flex-1 print:p-0">
            {{ $slot }}
        </main>
    </div>

    <script>
        (function () {
            const refreshPortalCsrf = async () => {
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
                    // Ignore transient offline error
                }
            };

            document.addEventListener('visibilitychange', () => {
                if (document.visibilityState === 'visible') {
                    refreshPortalCsrf();
                }
            });
            setInterval(refreshPortalCsrf, 10 * 60 * 1000);
        })();
    </script>
</body>
</html>
