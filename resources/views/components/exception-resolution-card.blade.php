@props(['exception'])

@php
    $status = strtoupper((string) ($exception->status ?: \App\Models\DeliveryException::STATUS_OPEN));
    $isInvestigating = $status === \App\Models\DeliveryException::STATUS_INVESTIGATING;
    $isResolved = (bool) $exception->is_resolved || $status === \App\Models\DeliveryException::STATUS_RESOLVED;
@endphp

<div id="resolvePanel-{{ $exception->id }}"
     class="{{ $isInvestigating ? 'bg-gradient-to-br from-emerald-50/90 via-teal-50/40 to-white border-emerald-400' : 'bg-gradient-to-br from-amber-50/90 via-orange-50/40 to-white border-amber-400' }} p-5 rounded-2xl border-2 shadow-sm space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <h3 class="text-xs font-extrabold {{ $isInvestigating ? 'text-emerald-900' : 'text-amber-900' }} uppercase tracking-wider flex items-center gap-1.5">
            <span class="w-2.5 h-2.5 rounded-full {{ $isInvestigating ? 'bg-emerald-500 animate-pulse' : 'bg-amber-500 animate-ping' }}"></span>
            {{ __('Operational Exception') }} #{{ $exception->id }}
        </h3>
        <div class="flex items-center gap-1.5">
            <span class="px-2 py-0.5 rounded text-[10px] font-mono font-bold uppercase {{ $isInvestigating ? 'bg-sky-100 text-sky-800 border border-sky-200' : 'bg-amber-200 text-amber-900 border border-amber-300' }}">
                {{ $status }}
            </span>
            <span class="px-2 py-0.5 rounded text-[10px] font-extrabold uppercase {{ $exception->severity === 'critical' ? 'bg-red-100 text-red-700 border border-red-200' : 'bg-amber-100 text-amber-800 border border-amber-200' }}">
                {{ __(ucfirst((string) $exception->severity)) }}
            </span>
        </div>
    </div>

    <div class="p-3 bg-white/85 rounded-xl border {{ $isInvestigating ? 'border-emerald-200/70' : 'border-amber-200/80' }} text-xs space-y-1.5">
        <div class="font-bold text-slate-800">{{ __($exception->humanCategoryLabel()) }}</div>
        <p class="text-slate-600 text-[11px] leading-relaxed">{{ $exception->description }}</p>
        <div class="flex flex-wrap items-center gap-x-4 gap-y-1 pt-1 border-t border-slate-100 text-[10px] font-mono text-slate-500">
            @if($exception->detected_at)
                <span>{{ __('Detected:') }} <strong class="text-slate-700">{{ $exception->detected_at->copy()->setTimezone('UTC')->format('Y-m-d H:i') }} UTC</strong></span>
            @endif
            @if($exception->resolved_at)
                <span>{{ __('Resolved:') }} <strong class="text-emerald-700">{{ $exception->resolved_at->copy()->setTimezone('UTC')->format('Y-m-d H:i') }} UTC</strong></span>
            @endif
        </div>
    </div>

    @if(!$isResolved)
        @if(!$isInvestigating)
            <div class="space-y-2.5">
                <p class="text-[11px] text-amber-800">
                    {{ __('Sequential workflow requires starting investigation (OPEN → INVESTIGATING) before this exception can be resolved.') }}
                </p>
                <form action="{{ route('exceptions.investigate', $exception->id) }}" method="POST">
                    @csrf
                    <button type="submit"
                            class="w-full py-2.5 rounded-xl text-xs font-bold text-white bg-amber-600 hover:bg-amber-700 transition-all shadow-sm flex items-center justify-center gap-1.5 cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                        <span>{{ __('Start Investigation (Move to INVESTIGATING)') }}</span>
                    </button>
                </form>
            </div>
        @else
            <form action="{{ route('exceptions.resolve', $exception->id) }}" method="POST" class="space-y-3">
                @csrf
                <div>
                    <label class="block text-[10px] font-bold uppercase text-slate-700 mb-1">
                        {{ __('Resolution Outcome & Notes') }} *
                    </label>
                    <textarea name="resolution_notes" required rows="2"
                              class="w-full py-1.5 px-2.5 text-xs rounded-lg border border-emerald-300 bg-white focus:ring-2 focus:ring-emerald-500 focus:outline-none"
                              placeholder="{{ __('e.g. Customs clearance completed or reroute confirmed...') }}"></textarea>
                </div>

                <div>
                    <label class="block text-[10px] font-bold uppercase text-slate-700 mb-1">
                        {{ __('Resume Shipment Status To') }} *
                    </label>
                    <select name="resume_status" required class="w-full py-2 px-2.5 text-xs rounded-lg border border-emerald-300 bg-white font-medium">
                        <option value="IN_TRANSIT" selected>IN_TRANSIT ({{ __('Resume En Route') }})</option>
                        <option value="CUSTOMS_CLEARANCE">CUSTOMS_CLEARANCE ({{ __('Continue Clearance') }})</option>
                        <option value="AWAITING_CUSTOMER_PICKUP">AWAITING_CUSTOMER_PICKUP ({{ __('Ready for Collection') }})</option>
                        <option value="OUT_FOR_DELIVERY">OUT_FOR_DELIVERY ({{ __('Out for Final Mile') }})</option>
                    </select>
                </div>

                <button type="submit"
                        class="w-full py-2.5 rounded-xl text-xs font-bold text-white bg-emerald-600 hover:bg-emerald-700 transition-all shadow-md flex items-center justify-center gap-1.5 cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                    <span>{{ __('Confirm Resolution & Resume Operations') }}</span>
                </button>
            </form>
        @endif
    @endif
</div>
