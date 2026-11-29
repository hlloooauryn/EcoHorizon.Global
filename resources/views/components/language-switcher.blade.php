@props(['variant' => 'light'])

@php
    $currentLocale = app()->getLocale();
    $isDark = $variant === 'dark';
@endphp

<div class="inline-flex items-center p-1 rounded-xl border text-xs font-semibold transition-all shrink-0 {{ $isDark ? 'bg-slate-800/90 border-slate-700 shadow-inner' : 'bg-slate-100/90 border-slate-200/90 shadow-2xs' }}" title="{{ __('Switch Language') }}">
    <!-- English Switcher (SVG Flag prevents Windows fallback "GB EN") -->
    <a href="{{ route('lang.switch', 'en') }}"
       class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg transition-all duration-200 whitespace-nowrap {{ $currentLocale === 'en' ? 'bg-brand-sky text-white font-bold shadow-xs' : ($isDark ? 'text-slate-400 hover:text-white hover:bg-slate-700/50' : 'text-slate-600 hover:text-slate-900 hover:bg-white/70') }}"
       aria-label="Switch to English">
        <svg class="w-3.5 h-2.5 rounded-[2px] shrink-0 overflow-hidden" viewBox="0 0 60 36" aria-hidden="true">
            <rect width="60" height="36" fill="#012169"/>
            <path d="M0,0 L60,36 M60,0 L0,36" stroke="#FFFFFF" stroke-width="7"/>
            <path d="M0,0 L60,36 M60,0 L0,36" stroke="#C8102E" stroke-width="3.5"/>
            <path d="M30,0 V36 M0,18 H60" stroke="#FFFFFF" stroke-width="10"/>
            <path d="M30,0 V36 M0,18 H60" stroke="#C8102E" stroke-width="6"/>
        </svg>
        <span class="text-[11px] uppercase tracking-wider font-mono font-bold">EN</span>
    </a>

    <!-- Indonesian Switcher (SVG Flag prevents Windows fallback "ID ID") -->
    <a href="{{ route('lang.switch', 'id') }}"
       class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg transition-all duration-200 whitespace-nowrap {{ $currentLocale === 'id' ? 'bg-brand-sky text-white font-bold shadow-xs' : ($isDark ? 'text-slate-400 hover:text-white hover:bg-slate-700/50' : 'text-slate-600 hover:text-slate-900 hover:bg-white/70') }}"
       aria-label="Switch to Indonesian">
        <svg class="w-3.5 h-2.5 rounded-[2px] shrink-0 overflow-hidden border border-slate-300/40" viewBox="0 0 60 36" aria-hidden="true">
            <rect width="60" height="18" y="0" fill="#CE1126"/>
            <rect width="60" height="18" y="18" fill="#FFFFFF"/>
        </svg>
        <span class="text-[11px] uppercase tracking-wider font-mono font-bold">ID</span>
    </a>
</div>
