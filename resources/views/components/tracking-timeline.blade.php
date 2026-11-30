@props([
    'events' => collect(),
    'shipment',
    'emptyText' => null,
])

@php
    $chronologicalEvents = $events->sortBy([['event_time', 'asc'], ['id', 'asc']])->values();
    $showRecordedActor = auth()->check() && auth()->user()->canManageShipments();
@endphp

@if($chronologicalEvents->isEmpty())
    <div class="p-8 text-center text-xs text-slate-400">
        {{ $emptyText ?? __('No tracking events logged yet.') }}
    </div>
@else
    <div class="relative border-l-2 border-slate-200 ml-2.5 space-y-4">
        @foreach($chronologicalEvents as $event)
            @php
                $evType = strtoupper((string) $event->event_type);
                $evStatus = strtoupper((string) ($event->status_after_event ?? ''));
                $isException = in_array($evType, ['EXCEPTION_LOGGED', 'DELAYED'], true)
                    || in_array($evStatus, ['DELAYED', 'DELIVERY_EXCEPTION', 'CRITICAL_EXCEPTION'], true);
                $isRecovery = $evType === 'EXCEPTION_RESOLVED';
                $isCompletion = in_array($evType, ['DELIVERED', 'DELIVERY_CONFIRMATION', 'HANDOVER'], true)
                    || $evStatus === 'DELIVERED'
                    || ($shipment->isDelivered() && $loop->last && !$isException);

                $dotClass = match (true) {
                    $isException => 'bg-amber-500 ring-4 ring-amber-100',
                    $isRecovery => 'bg-teal-500 ring-4 ring-teal-100',
                    $isCompletion => 'bg-emerald-500 ring-4 ring-emerald-100',
                    $loop->last => 'bg-[#0284C7] ring-4 ring-sky-100',
                    default => 'bg-slate-400',
                };

                $cardClass = match (true) {
                    $isException => 'bg-amber-50/70 border-amber-200',
                    $isRecovery => 'bg-teal-50/50 border-teal-200',
                    $isCompletion => 'bg-emerald-50/50 border-emerald-200',
                    default => 'bg-slate-50/70 border-slate-100',
                };
            @endphp

            <div class="relative pl-5">
                <div class="absolute -left-[9px] top-3 w-4 h-4 rounded-full border-2 border-white {{ $dotClass }}"></div>

                <div class="p-3 rounded-xl border {{ $cardClass }}">
                    <div class="flex flex-wrap items-center justify-between gap-1.5 mb-1">
                        <div class="flex flex-wrap items-center gap-1.5">
                            @if($isException)
                                <span class="px-1.5 py-0.5 rounded text-[9px] font-extrabold uppercase bg-amber-200 text-amber-900">
                                    {{ __('Disruption') }}
                                </span>
                            @elseif($isRecovery)
                                <span class="px-1.5 py-0.5 rounded text-[9px] font-extrabold uppercase bg-teal-100 text-teal-800">
                                    {{ __('Resolved') }}
                                </span>
                            @endif

                            <span class="text-xs font-bold {{ $isCompletion ? 'text-emerald-700' : ($isException ? 'text-amber-900' : 'text-slate-900') }}">
                                {{ __(str_replace('_', ' ', $event->event_type)) }}
                            </span>

                            @if($event->status_after_event)
                                <span class="px-1.5 py-0.5 rounded text-[9px] font-mono font-bold bg-white/90 text-slate-700 border border-slate-200">
                                    {{ $event->status_after_event }}
                                </span>
                            @endif
                        </div>
                        <span class="text-[10px] font-mono text-slate-500">
                            {{ $event->event_time ? $event->event_time->copy()->setTimezone('UTC')->format('M d, Y H:i') . ' UTC' : '—' }}
                        </span>
                    </div>

                    <div class="text-[11px] font-semibold text-slate-700 flex flex-wrap items-center gap-2">
                        <span>{{ $event->location?->name ?? $event->location_name ?? __('Terminal Relay') }}</span>
                        @if($event->latitude !== null && $event->longitude !== null)
                            <span class="text-[10px] font-mono text-slate-400">
                                ({{ number_format((float) $event->latitude, 4) }}, {{ number_format((float) $event->longitude, 4) }})
                            </span>
                        @endif
                    </div>

                    <p class="text-xs text-slate-600 leading-relaxed mt-1">{{ __($event->description ?? 'Checkpoint verification logged.') }}</p>

                    @if($event->proof_notes)
                        <div class="mt-1.5 text-[11px] font-mono text-slate-700 bg-white/80 p-2 rounded border border-slate-200">
                            {{ __('Evidence:') }} {{ $event->proof_notes }}
                        </div>
                    @endif

                    @if($showRecordedActor && $event->recordedBy)
                        <div class="mt-1.5 pt-1.5 border-t border-slate-200/70 flex items-center gap-1.5 text-[10px] font-mono text-slate-500">
                            <span class="font-semibold text-slate-600">{{ __('Recorded by:') }}</span>
                            <span>{{ $event->recordedBy->name }}</span>
                        </div>
                    @endif
                </div>
            </div>
        @endforeach
    </div>
@endif
