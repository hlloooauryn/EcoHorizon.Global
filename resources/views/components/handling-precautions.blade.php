@props([
    'instructions' => '',
    'compact' => false,
])

@php
    $upper = strtoupper((string) $instructions);
    $hasFragile = str_contains($upper, 'FRAGILE') || str_contains($upper, 'PECAH BELAH');
    $hasKeepDry = str_contains($upper, 'KEEP_DRY') || str_contains($upper, 'KEEP DRY') || str_contains($upper, 'JANGAN BASAH');
    $hasThisWayUp = str_contains($upper, 'THIS_WAY_UP') || str_contains($upper, 'THIS WAY UP') || str_contains($upper, 'JANGAN DIBALIK');
    $hasTemp = str_contains($upper, 'TEMPERATURE') || str_contains($upper, 'SUHU');
    $hasNoStack = str_contains($upper, 'DO_NOT_STACK') || str_contains($upper, 'JANGAN DITUMPUK');
    $hasAnyWarning = $hasFragile || $hasKeepDry || $hasThisWayUp || $hasTemp || $hasNoStack;
    $cleanNote = trim((string) preg_replace('/\[HANDLING:.*?\]/', '', (string) $instructions));
@endphp

@if($hasAnyWarning || $cleanNote !== '')
    <div {{ $attributes->merge(['class' => $compact ? 'space-y-1.5' : 'bg-white p-5 rounded-2xl border border-slate-200/90 shadow-2xs space-y-2']) }}>
        <span class="text-[10px] uppercase font-bold text-slate-400 tracking-wider flex items-center gap-1.5">
            <svg class="w-3.5 h-3.5 text-amber-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
            {{ __('Handling Precautions & Security Protocol') }}
        </span>
        <div class="flex flex-wrap gap-1.5 pt-0.5">
            @if($hasFragile)
                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-xs font-bold bg-red-50 text-red-700 border border-red-200">
                    {{ __('Fragile') }}
                </span>
            @endif
            @if($hasKeepDry)
                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-xs font-bold bg-blue-50 text-blue-700 border border-blue-200">
                    {{ __('Keep Dry') }}
                </span>
            @endif
            @if($hasThisWayUp)
                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-xs font-bold bg-amber-50 text-amber-700 border border-amber-200">
                    {{ __('This Way Up') }}
                </span>
            @endif
            @if($hasTemp)
                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-xs font-bold bg-sky-50 text-sky-700 border border-sky-200">
                    {{ __('Temperature Controlled') }}
                </span>
            @endif
            @if($hasNoStack)
                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-xs font-bold bg-purple-50 text-purple-700 border border-purple-200">
                    {{ __('Do Not Stack') }}
                </span>
            @endif
        </div>
        @if($cleanNote !== '')
            <p class="text-xs text-slate-500 pt-1 italic">"{{ $cleanNote }}"</p>
        @endif
    </div>
@endif
