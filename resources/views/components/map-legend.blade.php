<div {{ $attributes->merge(['class' => 'bg-gradient-to-r from-[#0284C7]/95 via-[#0891B2]/95 to-[#0D9488]/95 backdrop-blur-md px-3 py-1 rounded-full border border-white/25 shadow-lg inline-flex flex-wrap items-center gap-2.5 text-[10px] font-semibold text-white']) }}>
    <span class="font-bold uppercase tracking-wider text-sky-100">{{ __('Legend') }}</span>
    <span class="h-3 w-px bg-white/25"></span>

    <span class="inline-flex items-center gap-1" title="{{ __('Active Shipment Position') }}">
        <span class="w-2.5 h-2.5 rounded-full bg-white border-2 border-[#0284C7] shadow-xs"></span>
        <span class="hidden sm:inline">{{ __('Position') }}</span>
    </span>
    <span class="inline-flex items-center gap-1" title="{{ __('Next Waypoint') }}">
        <span class="w-1.5 h-1.5 rounded-full bg-sky-200 border border-white"></span>
        <span class="hidden md:inline">{{ __('Waypoint') }}</span>
    </span>
    <span class="inline-flex items-center gap-1" title="{{ __('Final Destination') }}">
        <span class="w-2.5 h-2.5 rotate-45 rounded-[2px] bg-[#10B981] border border-white"></span>
        <span class="hidden sm:inline">{{ __('Destination') }}</span>
    </span>

    <span class="h-3 w-px bg-white/25"></span>

    <span class="inline-flex items-center gap-1" title="{{ __('In Transit') }}">
        <span class="w-2 h-2 rounded-full bg-sky-300 ring-1 ring-white/50"></span>
        <span class="hidden lg:inline">{{ __('In Transit') }}</span>
    </span>
    <span class="inline-flex items-center gap-1" title="{{ __('Delayed / Customs Hold') }}">
        <span class="w-2 h-2 rounded-full bg-amber-400 ring-1 ring-white/50"></span>
        <span class="hidden lg:inline">{{ __('Delayed') }}</span>
    </span>
    <span class="inline-flex items-center gap-1" title="{{ __('Delivered') }}">
        <span class="w-2 h-2 rounded-full bg-emerald-400 ring-1 ring-white/50"></span>
        <span class="hidden lg:inline">{{ __('Delivered') }}</span>
    </span>
</div>
