@props([
    'mapId' => 'corridorMap',
    'heightClass' => 'h-[500px]',
    'showBasemapSwitcher' => true,
    'prefix' => 'ehgMap',
])

<div class="relative w-full {{ $heightClass }} bg-[#08162b] isolate overflow-hidden">
    <div id="{{ $mapId }}" class="absolute inset-0 w-full h-full z-0"></div>

    @if($showBasemapSwitcher)
        <div class="absolute top-3 right-3 z-20 inline-flex items-center gap-1 rounded-xl border border-slate-200/90 bg-white/95 backdrop-blur-md p-1 shadow-md">
            <button type="button" id="{{ $prefix }}_btnEsri" data-tile-btn="esri_satellite"
                    class="cursor-pointer px-2.5 py-1 rounded-lg bg-brand-sky text-white shadow-2xs font-bold text-[11px]">
                {{ __('Esri Satellite') }}
            </button>
            <button type="button" id="{{ $prefix }}_btnGoogle" data-tile-btn="google_satellite"
                    class="cursor-pointer px-2.5 py-1 rounded-lg text-slate-600 hover:text-slate-900 font-medium text-[11px]">
                {{ __('Google Satellite') }}
            </button>
            <button type="button" id="{{ $prefix }}_btnVector" data-tile-btn="vector"
                    class="cursor-pointer px-2.5 py-1 rounded-lg text-slate-600 hover:text-slate-900 font-medium text-[11px]">
                {{ __('OpenStreetMap') }}
            </button>
        </div>
    @endif

    <div class="hidden sm:flex absolute top-14 right-3 z-20 bg-[#0284C7]/90 backdrop-blur-md text-white text-[10px] font-medium px-2.5 py-1 rounded-full border border-white/25 pointer-events-none shadow-xs">
        {{ __('2-finger swipe to pan • Pinch to zoom') }}
    </div>

    <div class="absolute bottom-3 left-3 z-20 max-w-[calc(100%-24px)]">
        <x-map-legend />
    </div>
</div>
