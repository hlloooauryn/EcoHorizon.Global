@props([
    'selected' => [],
])

@php
    $selectedUpper = array_map(fn ($t) => strtoupper(trim((string) $t)), is_array($selected) ? $selected : []);
    $tags = [
        'FRAGILE' => ['emoji' => '🍷', 'label' => __('Fragile'), 'accent' => 'text-red-600'],
        'KEEP_DRY' => ['emoji' => '☔', 'label' => __('Keep Dry'), 'accent' => 'text-blue-600'],
        'THIS_WAY_UP' => ['emoji' => '⬆️', 'label' => __('This Way Up'), 'accent' => 'text-amber-600'],
        'TEMPERATURE_CONTROLLED' => ['emoji' => '❄️', 'label' => __('Temperature Controlled'), 'accent' => 'text-sky-600'],
        'DO_NOT_STACK' => ['emoji' => '⚠️', 'label' => __('Do Not Stack'), 'accent' => 'text-purple-600'],
    ];
@endphp

<div>
    <input type="hidden" name="handling_tags_submitted" value="1">
    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
        {{ __('Cargo Handling Precautions & Warnings') }}
    </label>
    <div class="flex flex-wrap gap-2">
        @foreach($tags as $code => $meta)
            <label class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-xl border border-slate-200 bg-slate-50 hover:bg-slate-100 text-xs font-medium cursor-pointer transition-colors">
                <input type="checkbox"
                       name="handling_tags[]"
                       value="{{ $code }}"
                       {{ in_array($code, $selectedUpper, true) ? 'checked' : '' }}
                       class="rounded {{ $meta['accent'] }}">
                <span>{{ $meta['emoji'] }} {{ $meta['label'] }}</span>
            </label>
        @endforeach
    </div>
</div>
