<x-app-layout :title="__('Delay Threshold Rules — EcoHorizon Global')">
    <x-slot:header>
        {{ __('Delay Threshold Rules') }}
    </x-slot:header>

    <div class="max-w-3xl mx-auto space-y-6">
        <div class="pb-4 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">{{ __('Delay Threshold & SLA Escalation Configuration') }}</h1>
                <p class="text-sm text-slate-500 mt-1">
                    {{ __('Configure the ETA grace tolerance and automatic severity brackets applied across ETA monitoring and delivery exceptions.') }}
                </p>
            </div>
            <a href="{{ route('admin.audit-logs.index', ['action' => 'UPDATE_DELAY_THRESHOLD']) }}"
               class="inline-flex items-center px-3 py-2 rounded-xl text-xs font-bold bg-slate-100 hover:bg-slate-200 text-slate-700">
                {{ __('View Change History') }}
            </a>
        </div>

        <form action="{{ route('admin.delay-thresholds.update') }}" method="POST"
              class="bg-white p-6 sm:p-8 rounded-2xl border border-slate-200 shadow-2xs space-y-6">
            @csrf
            @method('PUT')

            <div class="p-4 rounded-xl bg-sky-50 border border-sky-200 text-xs text-sky-900 space-y-1">
                <div class="font-bold">{{ __('How Threshold Rules Work') }}</div>
                <p>{{ __('Shipments past ETA beyond the Grace Period trigger delay detection. Severity brackets must stay strictly ascending (Low < Medium < High < Critical).') }}</p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                <div>
                    <label for="delay_grace_hours" class="block text-xs font-bold text-slate-700 uppercase mb-1">
                        {{ __('Delay Grace Period (Hours)') }} *
                    </label>
                    <input type="number" id="delay_grace_hours" name="delay_grace_hours" min="0" max="168" required
                           value="{{ old('delay_grace_hours', $thresholds['delay_grace_hours']) }}"
                           class="w-full px-3 py-2 text-sm font-mono rounded-xl border border-slate-300 focus:ring-2 focus:ring-brand-sky">
                    <p class="text-[11px] text-slate-500 mt-1">{{ __('Hours allowed past ETA before flagging as delayed (0 = immediate).') }}</p>
                </div>

                <div>
                    <label for="delay_low_max_hours" class="block text-xs font-bold text-slate-700 uppercase mb-1">
                        {{ __('Low Severity Max (Hours)') }} *
                    </label>
                    <input type="number" id="delay_low_max_hours" name="delay_low_max_hours" min="1" max="240" required
                           value="{{ old('delay_low_max_hours', $thresholds['delay_low_max_hours']) }}"
                           class="w-full px-3 py-2 text-sm font-mono rounded-xl border border-slate-300 focus:ring-2 focus:ring-brand-sky">
                    <p class="text-[11px] text-slate-500 mt-1">{{ __('0 up to this limit is classified as LOW.') }}</p>
                </div>

                <div>
                    <label for="delay_medium_max_hours" class="block text-xs font-bold text-slate-700 uppercase mb-1">
                        {{ __('Medium Severity Max (Hours)') }} *
                    </label>
                    <input type="number" id="delay_medium_max_hours" name="delay_medium_max_hours" min="2" max="480" required
                           value="{{ old('delay_medium_max_hours', $thresholds['delay_medium_max_hours']) }}"
                           class="w-full px-3 py-2 text-sm font-mono rounded-xl border border-slate-300 focus:ring-2 focus:ring-brand-sky">
                    <p class="text-[11px] text-slate-500 mt-1">{{ __('Above Low max up to this limit is classified as MEDIUM.') }}</p>
                </div>

                <div>
                    <label for="delay_high_max_hours" class="block text-xs font-bold text-slate-700 uppercase mb-1">
                        {{ __('High Severity Max (Hours)') }} *
                    </label>
                    <input type="number" id="delay_high_max_hours" name="delay_high_max_hours" min="3" max="720" required
                           value="{{ old('delay_high_max_hours', $thresholds['delay_high_max_hours']) }}"
                           class="w-full px-3 py-2 text-sm font-mono rounded-xl border border-slate-300 focus:ring-2 focus:ring-brand-sky">
                    <p class="text-[11px] text-slate-500 mt-1">{{ __('Above High max automatically escalates to CRITICAL.') }}</p>
                </div>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 pt-2 text-[11px] font-mono">
                <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-200 text-slate-700">
                    <span class="font-bold">LOW:</span> &le; {{ $thresholds['delay_low_max_hours'] }}h
                </div>
                <div class="p-2.5 rounded-xl bg-yellow-50 border border-yellow-200 text-yellow-800">
                    <span class="font-bold">MEDIUM:</span> {{ $thresholds['delay_low_max_hours'] + 1 }}–{{ $thresholds['delay_medium_max_hours'] }}h
                </div>
                <div class="p-2.5 rounded-xl bg-amber-50 border border-amber-200 text-amber-800">
                    <span class="font-bold">HIGH:</span> {{ $thresholds['delay_medium_max_hours'] + 1 }}–{{ $thresholds['delay_high_max_hours'] }}h
                </div>
                <div class="p-2.5 rounded-xl bg-red-50 border border-red-200 text-red-800">
                    <span class="font-bold">CRITICAL:</span> &gt; {{ $thresholds['delay_high_max_hours'] }}h
                </div>
            </div>

            <div class="flex justify-end gap-3 pt-4 border-t border-slate-100">
                <a href="{{ route('admin.dashboard') }}" class="px-4 py-2 rounded-xl text-xs font-bold bg-slate-100 text-slate-700">{{ __('Back to Control Tower') }}</a>
                <button type="submit" class="px-5 py-2 rounded-xl text-xs font-bold bg-brand-sky text-white hover:bg-sky-700">{{ __('Save Threshold Rules') }}</button>
            </div>
        </form>
    </div>
</x-app-layout>
