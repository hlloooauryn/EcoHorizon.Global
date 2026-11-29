<x-app-layout :title="__('Shipment :number — EcoHorizon Global', ['number' => $shipment->tracking_number])">
    <x-slot:header>
        {{ __('Shipment Registry') }}
    </x-slot:header>

    @php
        $destTypeLabel = match($shipment->destination_type) {
            'business_warehouse' => __('Business Warehouse (B2B)'),
            'fulfillment_center' => __('Fulfillment Center'),
            'seaport_terminal' => __('Seaport Container Terminal'),
            'airport_terminal' => __('Airport Cargo Terminal'),
            default => ucwords(str_replace('_', ' ', (string) $shipment->destination_type)),
        };

        $currentStatus = (string) $shipment->current_status;
        $normalizedStepIdx = match(true) {
            $currentStatus === 'DELIVERED' || $currentStatus === 'COMPLETED' => 4,
            in_array($currentStatus, ['IN_TRANSIT', 'ARRIVED_AT_TRANSIT_HUB', 'ARRIVED_AT_DESTINATION_TERMINAL', 'CUSTOMS_CLEARANCE', 'AWAITING_CUSTOMER_PICKUP', 'OUT_FOR_DELIVERY', 'DELAYED', 'DELIVERY_EXCEPTION', 'CRITICAL_EXCEPTION'], true) => 3,
            $currentStatus === 'PICKED_UP' => 2,
            $currentStatus === 'BOOKED' => 1,
            default => 0,
        };
        $stepperNodes = [
            ['key' => 'CREATED',    'label' => __('Created')],
            ['key' => 'BOOKED',     'label' => __('Booked')],
            ['key' => 'PICKED_UP',  'label' => __('Picked Up')],
            ['key' => 'IN_TRANSIT', 'label' => __('In Transit')],
            ['key' => 'DELIVERED',  'label' => __('Delivered')],
        ];
    @endphp

    <div class="space-y-6">

        <!-- Flash Alerts -->
        @if(session('success'))
            <div class="p-3.5 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-semibold flex items-center gap-2 shadow-2xs">
                <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                <span>{{ session('success') }}</span>
            </div>
        @endif
        @if(session('error') || $errors->any())
            <div class="p-3.5 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-semibold flex items-center gap-2 shadow-2xs">
                <svg class="w-4 h-4 text-rose-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                <span>{{ session('error') ?? $errors->first() }}</span>
            </div>
        @endif

        <!-- Compact 5-Stage Horizontal Status Stepper -->
        <div class="bg-white px-5 py-3 rounded-2xl border border-slate-200/90 shadow-2xs">
            <div class="flex items-center justify-between gap-1">
                @foreach($stepperNodes as $i => $node)
                    @php
                        $isDone = $i < $normalizedStepIdx || ($i === 4 && $normalizedStepIdx === 4);
                        $isCurrent = $i === $normalizedStepIdx && !($i === 4 && $isDone);
                        $isLast = $i === count($stepperNodes) - 1;
                    @endphp
                    <div class="flex flex-col items-center {{ $isLast ? '' : 'flex-1' }} min-w-0">
                        <div class="flex items-center w-full {{ $isLast ? 'justify-center' : '' }}">
                            <div class="w-6 h-6 rounded-full flex items-center justify-center text-[11px] font-bold shrink-0
                                {{ $isDone ? 'bg-emerald-500 text-white' : ($isCurrent ? 'bg-brand-sky text-white ring-4 ring-sky-100' : 'bg-slate-100 text-slate-400 border border-slate-200') }}">
                                {{ $isDone ? '✓' : ($i + 1) }}
                            </div>
                            @if(!$isLast)
                                <div class="flex-1 h-0.5 mx-1.5 {{ $i < $normalizedStepIdx ? 'bg-emerald-400' : 'bg-slate-200' }}"></div>
                            @endif
                        </div>
                        <span class="text-[10px] font-semibold mt-1 text-center truncate max-w-full {{ $isDone ? 'text-emerald-700' : ($isCurrent ? 'text-brand-sky font-bold' : 'text-slate-400') }}">
                            {{ $node['label'] }}
                        </span>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- Top Header & Status Summary -->
        <div class="bg-white p-5 sm:p-6 rounded-2xl border border-slate-200/90 shadow-2xs">
            <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-5 pb-5 border-b border-slate-200">
                <div class="space-y-1.5">
                    <div class="flex items-center gap-2 text-xs font-semibold uppercase tracking-wider text-slate-500">
                        <a href="{{ route('shipments.index') }}" class="hover:text-brand-sky">{{ __('Shipment Registry') }}</a>
                        <span>/</span>
                        <span class="font-mono text-brand-sky font-bold">{{ $shipment->tracking_number }}</span>
                    </div>

                    <div class="flex flex-wrap items-center gap-2.5">
                        <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 font-mono tracking-tight">
                            {{ $shipment->tracking_number }}
                        </h1>
                        <x-status-badge :status="$shipment->current_status" />
                        <span class="inline-flex px-2.5 py-1 rounded-full text-xs font-bold bg-slate-100 text-slate-800 border border-slate-200">
                            {{ __($shipment->serviceLevel->name) }}
                        </span>
                        @if($shipment->isDelayed())
                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-bold bg-amber-100 text-amber-800 border border-amber-300">
                                {{ __('Schedule Delayed') }}
                            </span>
                        @endif
                    </div>

                    <p class="text-xs sm:text-sm text-slate-500">
                        <span class="font-bold text-slate-700">{{ $shipment->originLocation->name }}</span> ({{ $shipment->originLocation->country }})
                        <span class="text-brand-sky font-bold mx-1.5">&rarr;</span>
                        <span class="font-bold text-slate-700">{{ $shipment->destinationLocation->name }}</span> ({{ $shipment->destinationLocation->country }})
                        <span class="text-slate-400 ml-2">&bull; {{ __('Destination:') }} {{ $destTypeLabel }}</span>
                    </p>
                </div>

                <!-- Right Quick Links & Actions -->
                <div class="flex flex-wrap items-center gap-2.5">
                    <a href="{{ route('track.show', $shipment->tracking_number) }}" target="_blank"
                       class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-semibold bg-white border border-slate-300 text-slate-700 hover:bg-slate-50 transition-colors shadow-2xs">
                        <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                        {{ __('Public Tracking Page') }}
                    </a>
                    @if(auth()->user()->canManageShipments() && in_array($shipment->current_status, ['CREATED', 'BOOKED'], true))
                        <a href="{{ route('shipments.edit', $shipment->id) }}"
                           class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-semibold bg-slate-100 text-slate-700 hover:bg-slate-200 transition-colors">
                            <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                            {{ __('Edit Cargo') }}
                        </a>
                    @endif
                </div>
            </div>

            <!-- Key Metrics Grid + Compact Weather Sensor Capsule -->
            <div class="grid grid-cols-2 md:grid-cols-5 gap-4 pt-5">
                <div>
                    <span class="text-[10px] uppercase font-bold text-slate-400">{{ __('Target ETA') }}</span>
                    <div class="font-bold text-slate-900 text-sm mt-0.5">
                        {{ $shipment->eta ? $shipment->eta->format('M d, Y H:i') . ' UTC' : __('TBD') }}
                    </div>
                    @if($shipment->original_eta && $shipment->eta && $shipment->eta->gt($shipment->original_eta))
                        <span class="text-[11px] text-amber-600 font-medium">{{ __('Originally:') }} {{ $shipment->original_eta->format('M d, Y') }}</span>
                    @endif
                </div>

                <div>
                    <span class="text-[10px] uppercase font-bold text-slate-400">{{ __('Cargo Payload') }}</span>
                    <div class="font-bold text-slate-900 text-sm mt-0.5">
                        {{ number_format($shipment->cargo_weight_tonnes, 2) }} {{ __('tonnes') }}
                    </div>
                    <span class="text-[11px] text-slate-500">{{ $shipment->package_count }}x {{ $shipment->package_type }}</span>
                </div>

                <div>
                    <span class="text-[10px] uppercase font-bold text-slate-400">{{ __('Total Distance') }}</span>
                    <div class="font-bold text-slate-900 text-sm mt-0.5">
                        {{ number_format($shipment->total_distance_km) }} km
                    </div>
                    <span class="text-[11px] text-slate-500">{{ $shipment->transportLegs->count() }} {{ __('Multimodal Legs') }}</span>
                </div>

                <div>
                    <span class="text-[10px] uppercase font-bold text-emerald-700">{{ __('Estimated CO₂e') }}</span>
                    <div class="font-bold text-emerald-700 text-sm mt-0.5">
                        {{ number_format($shipment->total_estimated_co2e_kg, 1) }} kg CO₂e
                    </div>
                    <span class="text-[11px] text-slate-500">{{ __('GLEC Framework v3.0') }}</span>
                </div>

                @if($weatherData)
                    <div class="col-span-2 md:col-span-1 p-3 rounded-xl bg-gradient-to-br from-[#0284C7] via-[#0891B2] to-[#0D9488] text-white border border-white/20 shadow-sm">
                        <div class="flex items-center justify-between text-[10px] font-bold uppercase tracking-wider text-sky-100">
                            <span>{{ __('Atmospheric Sensor') }}</span>
                            <span class="px-1.5 py-0.5 rounded bg-white/15 {{ $weatherData['is_adverse'] ? 'text-amber-200' : 'text-emerald-200' }}">
                                {{ $weatherData['is_adverse'] ? __('Adverse') : __('Clear') }}
                            </span>
                        </div>
                        <div class="text-sm font-bold text-white mt-0.5">
                            {{ $weatherData['temperature_c'] }}&deg;C &bull; {{ __($weatherData['condition']) }}
                        </div>
                        <div class="text-[10px] text-sky-50/90 truncate">
                            {{ $weatherData['wind_speed_kmh'] }} km/h &bull; {{ $weatherData['city'] ?? $weatherData['location_name'] }}
                        </div>
                    </div>
                @endif
            </div>
        </div>

        <!-- Special Handling & Manifest Information -->
        @php
            $instructionsUpper = strtoupper($shipment->special_instructions ?? '');
            $hasAnyHandling = str_contains($instructionsUpper, 'FRAGILE') || str_contains($instructionsUpper, 'PECAH BELAH')
                || str_contains($instructionsUpper, 'KEEP_DRY') || str_contains($instructionsUpper, 'KEEP DRY') || str_contains($instructionsUpper, 'JANGAN BASAH')
                || str_contains($instructionsUpper, 'THIS_WAY_UP') || str_contains($instructionsUpper, 'THIS WAY UP') || str_contains($instructionsUpper, 'JANGAN DIBALIK')
                || str_contains($instructionsUpper, 'TEMPERATURE') || str_contains($instructionsUpper, 'SUHU')
                || str_contains($instructionsUpper, 'DO_NOT_STACK') || str_contains($instructionsUpper, 'JANGAN DITUMPUK')
                || trim((string) preg_replace('/\[HANDLING:.*?\]/', '', (string) $shipment->special_instructions)) !== '';
            $hasItems = $shipment->relationLoaded('items') && $shipment->items->isNotEmpty();
        @endphp

        @if($hasAnyHandling || $hasItems)
            <div class="grid grid-cols-1 md:grid-cols-12 gap-6">
                @if($hasAnyHandling)
                    <x-handling-precautions :instructions="$shipment->special_instructions" class="{{ $hasItems ? 'md:col-span-5' : 'md:col-span-12' }}" />
                @endif
                @if($hasItems)
                    <x-cargo-manifest :shipment="$shipment" class="{{ $hasAnyHandling ? 'md:col-span-7' : 'md:col-span-12' }}" />
                @endif
            </div>
        @endif

        <!-- Active Exceptions Alert Banner (No duplicate modal form here; resolves cleanly in panel below) -->
        @if($shipment->activeExceptions->count() > 0)
            <div class="space-y-3">
                @foreach($shipment->activeExceptions as $exception)
                    <div class="p-4 rounded-xl border {{ $exception->severity === 'critical' ? 'bg-red-50 border-red-300 text-red-900' : 'bg-amber-50 border-amber-300 text-amber-900' }} shadow-xs flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div class="flex items-start gap-3">
                            <svg class="w-5 h-5 shrink-0 mt-0.5 {{ $exception->severity === 'critical' ? 'text-red-600' : 'text-amber-600' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                            <div>
                                <div class="flex items-center gap-2">
                                    <span class="text-xs font-bold uppercase tracking-wider">
                                        {{ __($exception->humanCategoryLabel()) }} &bull; {{ __('Severity:') }} {{ __(strtoupper($exception->severity)) }}
                                    </span>
                                    <span class="text-xs opacity-75">({{ $exception->created_at->diffForHumans() }})</span>
                                </div>
                                <p class="text-sm font-medium mt-1">{{ $exception->description }}</p>
                                @if($exception->action_taken)
                                    <div class="mt-1.5 text-xs bg-white/70 p-2 rounded border border-black/10">
                                        <span class="font-bold">{{ __('Mitigation:') }}</span> {{ $exception->action_taken }}
                                    </div>
                                @endif
                            </div>
                        </div>

                        @if(auth()->user()->canManageShipments())
                            <a href="#resolvePanel-{{ $exception->id }}"
                               class="shrink-0 px-3 py-1.5 rounded-lg text-xs font-bold bg-white text-slate-800 hover:bg-slate-100 border border-slate-300 shadow-2xs">
                                &darr; {{ __('Resolve Exception') }}
                            </a>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif

        <!-- ========================================================================= -->
        <!-- 2. MIDDLE SECTION: Interactive Map (Left 7/12) + Telemetry Log (Right 5/12) -->
        <!-- ========================================================================= -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-stretch">

            <!-- Left Col: Interactive Multimodal Corridor Map -->
            <div id="corridorMapCard" class="lg:col-span-7 bg-white rounded-xl border border-slate-200 overflow-hidden shadow-sm flex flex-col">
                <div class="px-5 py-3 border-b border-slate-200 bg-slate-50/80 flex flex-wrap items-center justify-between gap-3">
                    <div class="flex items-center gap-2">
                        <svg class="w-4 h-4 text-brand-sky" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"/></svg>
                        <h2 class="text-xs font-bold text-slate-900 uppercase tracking-wider">
                            {!! __('Interactive Multimodal Corridor Map') !!}
                        </h2>
                    </div>

                    <div class="flex items-center gap-2">
                        <button type="button" onclick="window._cockpitMap?.fitWorld()" class="cursor-pointer px-2.5 py-1 rounded-lg text-[11px] font-semibold bg-white hover:bg-slate-100 text-slate-700 border border-slate-200 shadow-2xs transition-colors">
                            {{ __('Entire World') }}
                        </button>
                        <button type="button" onclick="window._cockpitMap?.fitAll()" class="cursor-pointer px-2.5 py-1 rounded-lg text-[11px] font-semibold bg-sky-50 hover:bg-sky-100 text-brand-sky border border-sky-200 shadow-2xs transition-colors">
                            {{ __('Focus Route') }}
                        </button>
                    </div>
                </div>

                <x-corridor-map mapId="shipmentCockpitMap" heightClass="h-[500px] min-h-[500px]" prefix="cockpitMap" />
            </div>

            <!-- Right Col: Telemetry & Checkpoint Log (Moved next to Map) -->
            <div class="lg:col-span-5 bg-white rounded-xl border border-slate-200 shadow-sm flex flex-col">
                <div class="px-5 py-3.5 border-b border-slate-200 flex items-center justify-between">
                    <h3 class="text-xs font-bold text-slate-900 uppercase tracking-wider flex items-center gap-2">
                        <svg class="w-4 h-4 text-brand-sky" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        {{ __('Telemetry & Checkpoint Log') }}
                    </h3>
                    <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-slate-100 text-slate-600 font-mono">
                        {{ $shipment->trackingEvents->count() }} {{ __('Events') }}
                    </span>
                </div>

                <div class="p-5 flex-1 max-h-[500px] overflow-y-auto">
                    @if($shipment->trackingEvents->isEmpty())
                        <div class="p-8 text-center text-xs text-slate-400">{{ __('No events logged yet.') }}</div>
                    @else
                        <div class="relative border-l-2 border-slate-200 ml-2.5 space-y-5">
                            @foreach($shipment->trackingEvents as $event)
                                @php
                                    $isCompletion = in_array($event->event_type, ['DELIVERED', 'DELIVERY_CONFIRMATION', 'HANDOVER']) || ($shipment->isDelivered() && $loop->last);
                                @endphp
                                <div class="relative pl-5">
                                    <div class="absolute -left-[9px] top-1 w-4 h-4 rounded-full border-2 border-white
                                        {{ $isCompletion ? 'bg-emerald-500 ring-4 ring-emerald-100' : ($loop->last ? 'bg-[#0284C7] ring-4 ring-sky-100' : 'bg-slate-400') }}"></div>

                                    <div class="flex flex-wrap items-center justify-between gap-1 mb-0.5">
                                        <span class="text-xs font-bold {{ $isCompletion ? 'text-emerald-700' : 'text-slate-900' }}">
                                            {{ __(str_replace('_', ' ', $event->event_type)) }}
                                        </span>
                                        <span class="text-[10px] font-mono text-slate-400">{{ $event->event_time->format('M d, Y H:i') }} UTC</span>
                                    </div>
                                    <div class="text-[11px] font-semibold text-slate-600">{{ $event->location_name }}</div>
                                    <p class="text-xs text-slate-600 leading-relaxed mt-0.5">{{ __($event->description) }}</p>
                                    @if($event->proof_notes)
                                        <div class="mt-1 text-[11px] font-mono text-slate-700 bg-slate-50 p-2 rounded border border-slate-200">
                                            {{ __('Evidence:') }} {{ $event->proof_notes }}
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>

        </div>

        <!-- ========================================================================= -->
        <!-- 3. BOTTOM SECTION: Segments & Receipt (Left 7) + Operations Actions (Right 5) -->
        <!-- ========================================================================= -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

            <!-- Left 7 Cols: Multimodal Segments (with Change Carrier) & Official Digital Waybill -->
            <div class="lg:col-span-7 space-y-6">

                <!-- Multimodal Segments Panel -->
                <div class="bg-white rounded-2xl border border-slate-200 shadow-2xs overflow-hidden">
                    <div class="p-4 border-b border-slate-200 flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <h3 class="text-xs font-bold text-slate-900 uppercase tracking-wider">
                                {{ __('Multimodal Segments & Assigned Carriers') }}
                            </h3>
                            <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-sky-50 text-brand-sky border border-sky-100">
                                {{ $shipment->transportLegs->count() }} {{ __('LEGS') }}
                            </span>
                        </div>
                        @if(auth()->user()->canManageShipments() && !$shipment->isDelivered())
                            <button type="button"
                                    onclick="document.getElementById('addLegFormDrawer').classList.toggle('hidden')"
                                    class="cursor-pointer text-xs font-bold text-brand-sky hover:underline flex items-center gap-1">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                                {{ __('Add Leg') }}
                            </button>
                        @endif
                    </div>

                    <!-- Collapsible Add Leg Form -->
                    <div id="addLegFormDrawer" class="hidden p-4 bg-slate-50 border-b border-slate-200 text-xs">
                        <h4 class="font-bold text-slate-800 uppercase tracking-wider mb-2.5">{{ __('Add Multimodal Leg') }}</h4>
                        <form action="{{ route('transport-legs.store', $shipment->id) }}" method="POST" class="space-y-2.5">
                            @csrf
                            <input type="hidden" name="sequence_number" value="{{ $shipment->transportLegs->count() + 1 }}">
                            <div class="grid grid-cols-2 gap-2">
                                <div>
                                    <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">{{ __('Mode') }} *</label>
                                    <select name="transport_mode" required class="w-full py-1.5 px-2 text-xs rounded-lg border border-slate-300 bg-white">
                                        <option value="sea">{{ __('Sea Freight') }}</option>
                                        <option value="land">{{ __('Land (Road Trucking)') }}</option>
                                        <option value="air">{{ __('Air Freight') }}</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">{{ __('Carrier') }} *</label>
                                    <input type="text" name="carrier_name" required placeholder="{{ __('Carrier name') }}" class="w-full py-1.5 px-2 text-xs rounded-lg border border-slate-300">
                                </div>
                            </div>
                            <div class="grid grid-cols-2 gap-2">
                                <div>
                                    <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">{{ __('Origin') }} *</label>
                                    <select name="origin_location_id" required class="w-full py-1.5 px-2 text-xs rounded-lg border border-slate-300 bg-white">
                                        @foreach($locations as $loc)
                                            <option value="{{ $loc->id }}" {{ $shipment->transportLegs->last()?->destination_location_id == $loc->id ? 'selected' : '' }}>
                                                {{ $loc->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">{{ __('Destination') }} *</label>
                                    <select name="destination_location_id" required class="w-full py-1.5 px-2 text-xs rounded-lg border border-slate-300 bg-white">
                                        @foreach($locations as $loc)
                                            <option value="{{ $loc->id }}" {{ $shipment->destination_location_id == $loc->id ? 'selected' : '' }}>
                                                {{ $loc->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="flex justify-end gap-2 pt-1">
                                <button type="button" onclick="document.getElementById('addLegFormDrawer').classList.add('hidden')" class="px-2.5 py-1 text-xs font-semibold bg-slate-200 rounded">{{ __('Cancel') }}</button>
                                <button type="submit" class="px-3 py-1 text-xs font-bold bg-brand-sky text-white rounded">{{ __('Save Leg') }}</button>
                            </div>
                        </form>
                    </div>

                    <div class="p-4 space-y-3">
                        @foreach($shipment->transportLegs as $leg)
                            <div class="p-3.5 rounded-xl border {{ $leg->status === 'IN_TRANSIT' ? 'border-sky-300 bg-sky-50/40' : ($leg->status === 'COMPLETED' ? 'border-emerald-200 bg-emerald-50/25' : 'border-slate-200 bg-white') }}" x-data="{ editingCarrier: false }">
                                <div class="flex items-center justify-between gap-2 mb-1.5">
                                    <div class="flex items-center gap-1.5">
                                        <span class="w-5 h-5 rounded-full bg-slate-900 text-white text-[10px] font-bold flex items-center justify-center font-mono">
                                            {{ $leg->sequence_number }}
                                        </span>
                                        <span class="inline-flex px-2 py-0.5 rounded text-[10px] font-extrabold uppercase tracking-wider
                                            {{ $leg->transport_mode === 'sea' ? 'bg-blue-100 text-blue-800' : ($leg->transport_mode === 'air' ? 'bg-indigo-100 text-indigo-800' : 'bg-emerald-100 text-emerald-800') }}">
                                            {{ __(strtoupper($leg->transport_mode)) }}
                                        </span>
                                        <span class="text-xs font-bold text-slate-800">{{ $leg->carrier_name }}</span>
                                    </div>
                                    <span class="text-[10px] font-bold px-2 py-0.5 rounded-full uppercase tracking-wider
                                        {{ $leg->status === 'COMPLETED' ? 'bg-emerald-100 text-emerald-800' : ($leg->status === 'IN_TRANSIT' ? 'bg-sky-100 text-sky-800 animate-pulse' : 'bg-slate-100 text-slate-600') }}">
                                        {{ __(str_replace('_', ' ', $leg->status)) }}
                                    </span>
                                </div>

                                <div class="text-xs font-medium text-slate-700">
                                    {{ $leg->originLocation->name }} <span class="text-slate-400 mx-1">&rarr;</span> {{ $leg->destinationLocation->name }}
                                </div>

                                <div class="mt-2 pt-2 border-t border-slate-100 flex flex-wrap items-center justify-between gap-2 text-[11px] text-slate-500">
                                    <span class="font-mono">{{ number_format($leg->distance_km) }} km @if($leg->transport_reference) &bull; {{ $leg->transport_reference }} @endif</span>
                                    @if(auth()->user()->canManageShipments() && $leg->status !== 'COMPLETED' && !$shipment->isDelivered())
                                        <div class="flex items-center gap-2">
                                            <button type="button" @click="editingCarrier = !editingCarrier" class="cursor-pointer text-[10px] font-bold text-brand-sky hover:underline">
                                                {{ __('Change Carrier') }}
                                            </button>
                                            <form action="{{ route('transport-legs.update', $leg->id) }}" method="POST">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="status" value="COMPLETED">
                                                <input type="hidden" name="actual_arrival" value="{{ now() }}">
                                                <button type="submit" class="cursor-pointer text-[10px] font-bold px-2 py-0.5 rounded bg-emerald-600 text-white hover:bg-emerald-700">
                                                    {{ __('Mark Completed') }}
                                                </button>
                                            </form>
                                        </div>
                                    @endif
                                </div>

                                @if(auth()->user()->canManageShipments() && $leg->status !== 'COMPLETED')
                                    <form x-cloak x-show="editingCarrier" action="{{ route('transport-legs.update', $leg->id) }}" method="POST" class="mt-3 pt-2.5 border-t border-slate-200 grid grid-cols-1 sm:grid-cols-3 gap-2">
                                        @csrf
                                        @method('PATCH')
                                        <select name="carrier_name" class="py-1.5 px-2 text-xs rounded-lg border border-slate-300 bg-white">
                                            @foreach($carriers as $c)
                                                <option value="{{ $c->name }}" {{ $leg->carrier_name === $c->name ? 'selected' : '' }}>{{ $c->name }} ({{ strtoupper($c->transport_mode) }})</option>
                                            @endforeach
                                        </select>
                                        <input type="text" name="transport_reference" value="{{ $leg->transport_reference }}" placeholder="{{ __('Vessel / Flight / Truck #') }}" class="py-1.5 px-2 text-xs rounded-lg border border-slate-300 bg-white">
                                        <button type="submit" class="cursor-pointer py-1.5 px-3 rounded-lg text-xs font-bold bg-slate-900 text-white hover:bg-slate-800">{{ __('Save Carrier') }}</button>
                                    </form>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>

                <!-- Digital Waybill / Receipt Card for Customer & Operator -->
                <x-digital-receipt-card :shipment="$shipment" />

            </div>

            <!-- Right 5 Cols: Simplified Quick Actions, Active Exception Resolve, Final Delivery & Advanced Forms -->
            <div class="lg:col-span-5 space-y-5">

                <!-- 1-Click Checkpoint & Customs Actions -->
                <x-transit-checkpoint-actions :shipment="$shipment" />

                <!-- Single Authoritative Resolve Exception Form (No duplicate modal!) -->
                @if(auth()->user()->canManageShipments() && $shipment->activeExceptions->count() > 0)
                    @foreach($shipment->activeExceptions as $activeExc)
                        <div id="resolvePanel-{{ $activeExc->id }}" class="bg-gradient-to-br from-emerald-50/90 via-teal-50/40 to-white p-5 rounded-2xl border-2 border-emerald-400 shadow-sm space-y-4">
                            <div class="flex items-center justify-between">
                                <h3 class="text-xs font-extrabold text-emerald-900 uppercase tracking-wider flex items-center gap-1.5">
                                    <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 animate-pulse"></span>
                                    {{ __('Resolve Operational Exception') }} #{{ $activeExc->id }}
                                </h3>
                                <span class="px-2 py-0.5 rounded text-[10px] font-extrabold uppercase {{ $activeExc->severity === 'critical' ? 'bg-red-100 text-red-700 border border-red-200' : 'bg-amber-100 text-amber-800 border border-amber-200' }}">
                                    {{ __(ucfirst($activeExc->severity)) }}
                                </span>
                            </div>

                            <div class="p-3 bg-white/80 rounded-xl border border-emerald-200/60 text-xs">
                                <div class="font-bold text-slate-800">{{ __($activeExc->humanCategoryLabel()) }}</div>
                                <p class="text-slate-600 mt-0.5 text-[11px] leading-relaxed">{{ $activeExc->description }}</p>
                            </div>

                            <form action="{{ route('exceptions.resolve', $activeExc->id) }}" method="POST" class="space-y-3">
                                @csrf
                                <div>
                                    <label class="block text-[10px] font-bold uppercase text-slate-700 mb-1">
                                        {{ __('Resolution Outcome & Notes') }} *
                                    </label>
                                    <textarea name="resolution_notes" required rows="2" class="w-full py-1.5 px-2.5 text-xs rounded-lg border border-emerald-300 bg-white focus:ring-2 focus:ring-emerald-500 focus:outline-none" placeholder="{{ __('e.g. Customs clearance completed or reroute confirmed...') }}"></textarea>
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

                                <button type="submit" class="w-full py-2.5 rounded-xl text-xs font-bold text-white bg-emerald-600 hover:bg-emerald-700 transition-all shadow-md flex items-center justify-center gap-1.5 cursor-pointer">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                    <span>{{ __('Confirm Resolution & Resume Operations') }}</span>
                                </button>
                            </form>
                        </div>
                    @endforeach
                @endif

                <!-- Final Delivery Confirmation -->
                @if(auth()->user()->canManageShipments() && !$shipment->isDelivered())
                    <div class="bg-emerald-50 border border-emerald-300 p-5 rounded-2xl shadow-xs space-y-3.5">
                        <div class="flex items-center gap-2 text-emerald-800 font-bold text-xs uppercase tracking-wider">
                            <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            {{ __('Confirm Final Delivery Fulfillment') }}
                        </div>
                        <form action="{{ route('delivery.confirm', $shipment->id) }}" method="POST" class="space-y-3">
                            @csrf
                            <div>
                                <label class="block text-[10px] font-bold uppercase text-emerald-900 mb-1">{{ __('Receiver / Authorized Officer Name') }} *</label>
                                <input type="text" name="receiver_name" required value="{{ $shipment->receiver_contact_name }}" class="w-full py-1.5 px-2.5 text-xs rounded-lg border border-emerald-300 bg-white">
                            </div>
                            <div>
                                <label class="block text-[10px] font-bold uppercase text-emerald-900 mb-1">{{ __('Receipt Evidence / Proof Notes') }} *</label>
                                <textarea name="proof_notes" required rows="2" class="w-full py-1.5 px-2.5 text-xs rounded-lg border border-emerald-300 bg-white" placeholder="{{ __('e.g. Stamped Goods Receipt Slip #GRN-99812.') }}"></textarea>
                            </div>
                            <button type="submit" class="cursor-pointer w-full py-2.5 rounded-xl text-xs font-bold text-white bg-emerald-600 hover:bg-emerald-700 transition-colors shadow-sm">
                                {{ __('Verify & Fulfill Final Delivery') }}
                            </button>
                        </form>
                    </div>
                @endif

                <!-- Advanced Manual Event & Exception Accordion (Collapsed by default to keep UI simple) -->
                @if(auth()->user()->canManageShipments() && !$shipment->isDelivered())
                    <div class="bg-white rounded-2xl border border-slate-200 shadow-2xs overflow-hidden" x-data="{ advOpen: false }">
                        <button type="button" @click="advOpen = !advOpen"
                                class="w-full px-5 py-3.5 bg-slate-50 hover:bg-slate-100 flex items-center justify-between text-xs font-bold text-slate-700 cursor-pointer">
                            <span>{{ __('Manual Milestone & Exception Controls') }}</span>
                            <svg class="w-4 h-4 text-slate-500 transition-transform" :class="advOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                        </button>

                        <div x-cloak x-show="advOpen" class="p-5 space-y-6 border-t border-slate-200">
                            <form action="{{ route('tracking-events.store', $shipment->id) }}" method="POST" class="space-y-3">
                                @csrf
                                <h4 class="text-xs font-bold text-slate-900 uppercase tracking-wider">{{ __('Record Tracking Event & Transition') }}</h4>
                                <select name="event_type" required class="w-full py-2 px-3 text-xs rounded-xl border border-slate-300 bg-white">
                                    <option value="PICKUP">PICKUP ({{ __('Cargo Collected at Origin') }})</option>
                                    <option value="DEPARTURE">DEPARTURE ({{ __('Vessel / Flight / Truck Departs') }})</option>
                                    <option value="WAYPOINT_CHECKPOINT">WAYPOINT_CHECKPOINT ({{ __('En Route Waypoint') }})</option>
                                    <option value="ARRIVED_HUB">ARRIVED_HUB ({{ __('Transit Port / Air Cargo Center') }})</option>
                                    <option value="CUSTOMS_INSPECTION">CUSTOMS_INSPECTION ({{ __('Inspection Underway') }})</option>
                                    <option value="CUSTOMS_CLEARED">CUSTOMS_CLEARED ({{ __('Import/Export Cleared') }})</option>
                                    <option value="ARRIVED_TERMINAL">ARRIVED_TERMINAL ({{ __('Destination Terminal Discharged') }})</option>
                                    <option value="AWAITING_PICKUP">AWAITING_PICKUP ({{ __('Ready for Consignee Collection') }})</option>
                                    <option value="OUT_FOR_DELIVERY">OUT_FOR_DELIVERY ({{ __('Out for Final Mile Delivery') }})</option>
                                    <option value="HANDOVER">HANDOVER ({{ __('Terminal / Warehouse Handover') }})</option>
                                </select>
                                <select name="new_status" required class="w-full py-2 px-3 text-xs rounded-xl border border-slate-300 bg-white">
                                    <option value="PICKED_UP">PICKED_UP ({{ __('Picked Up') }})</option>
                                    <option value="IN_TRANSIT">IN_TRANSIT ({{ __('In Transit') }})</option>
                                    <option value="ARRIVED_AT_TRANSIT_HUB">ARRIVED_AT_TRANSIT_HUB ({{ __('At Transit Hub') }})</option>
                                    <option value="ARRIVED_AT_DESTINATION_TERMINAL">ARRIVED_AT_DESTINATION_TERMINAL ({{ __('At Destination Terminal') }})</option>
                                    <option value="CUSTOMS_CLEARANCE">CUSTOMS_CLEARANCE ({{ __('Customs Clearance') }})</option>
                                    <option value="AWAITING_CUSTOMER_PICKUP">AWAITING_CUSTOMER_PICKUP ({{ __('Awaiting Pickup') }})</option>
                                    <option value="OUT_FOR_DELIVERY">OUT_FOR_DELIVERY ({{ __('Out for Delivery') }})</option>
                                </select>
                                <div class="grid grid-cols-2 gap-2">
                                    <input type="datetime-local" name="event_time" required value="{{ now()->format('Y-m-d\TH:i') }}" class="w-full py-1.5 px-2 text-xs rounded-lg border border-slate-300">
                                    <input type="text" name="location_name" required value="{{ $shipment->originLocation->name }}" class="w-full py-1.5 px-2 text-xs rounded-lg border border-slate-300">
                                </div>
                                <textarea name="description" required rows="2" class="w-full py-1.5 px-2 text-xs rounded-lg border border-slate-300" placeholder="{{ __('Event description...') }}"></textarea>
                                <button type="submit" class="cursor-pointer w-full py-2 rounded-xl text-xs font-bold text-white bg-brand-sky hover:bg-sky-700">{{ __('Log Tracking Milestone') }}</button>
                            </form>

                            <form action="{{ route('exceptions.store', $shipment->id) }}" method="POST" class="space-y-3 pt-4 border-t border-slate-200">
                                @csrf
                                <h4 class="text-xs font-bold text-amber-800 uppercase tracking-wider">{{ __('Report Schedule Delay / Exception') }}</h4>
                                <div class="grid grid-cols-2 gap-2">
                                    <select name="category" required class="w-full py-1.5 px-2 text-xs rounded-lg border border-slate-300 bg-white">
                                        <option value="WEATHER_DELAY">{{ __('Weather Delay') }}</option>
                                        <option value="PORT_CONGESTION">{{ __('Port Congestion') }}</option>
                                        <option value="CUSTOMS_HOLD">{{ __('Customs Hold') }}</option>
                                        <option value="DOCUMENTATION_ISSUE">{{ __('Documentation Issue') }}</option>
                                        <option value="DAMAGED">{{ __('Damaged Cargo') }}</option>
                                        <option value="OPERATIONAL_ISSUE">{{ __('Other Operational Issue') }}</option>
                                    </select>
                                    <select name="severity" required class="w-full py-1.5 px-2 text-xs rounded-lg border border-slate-300 bg-white">
                                        <option value="low">{{ __('Low') }}</option>
                                        <option value="medium" selected>{{ __('Medium') }}</option>
                                        <option value="high">{{ __('High') }}</option>
                                        <option value="critical">{{ __('Critical') }}</option>
                                    </select>
                                </div>
                                <input type="number" name="impact_on_eta_hours" value="24" min="0" class="w-full py-1.5 px-2 text-xs rounded-lg border border-slate-300" placeholder="{{ __('ETA impact (hours)') }}">
                                <textarea name="description" required rows="2" class="w-full py-1.5 px-2 text-xs rounded-lg border border-slate-300" placeholder="{{ __('Disruption description...') }}"></textarea>
                                <button type="submit" class="cursor-pointer w-full py-2 rounded-xl text-xs font-bold text-white bg-amber-600 hover:bg-amber-700">{{ __('Log Exception & Update Status') }}</button>
                            </form>
                        </div>
                    </div>
                @endif

            </div>
        </div>

    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            if (!window.EcoHorizonMap) return;
            window._cockpitMap = window.EcoHorizonMap.init({
                elementId: 'shipmentCockpitMap',
                mode: 'single',
                data: @json($mapRoute),
                mapConfig: @json($mapConfig),
                isShipmentDelayed: @json($shipment->isDelayed() || $shipment->hasCriticalException()),
                isShipmentDelivered: @json($shipment->isDelivered()),
                activeExceptions: @json($activeExceptions),
                tileButtons: {
                    esri_satellite: 'cockpitMap_btnEsri',
                    google_satellite: 'cockpitMap_btnGoogle',
                    vector: 'cockpitMap_btnVector',
                },
            });

            Object.entries({
                esri_satellite: 'cockpitMap_btnEsri',
                google_satellite: 'cockpitMap_btnGoogle',
                vector: 'cockpitMap_btnVector',
            }).forEach(([key, btnId]) => {
                document.getElementById(btnId)?.addEventListener('click', () => window._cockpitMap?.switchTile(key));
            });
        });
    </script>
</x-app-layout>
