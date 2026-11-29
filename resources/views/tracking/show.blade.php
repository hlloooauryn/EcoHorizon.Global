<x-guest-layout :title="__('Tracking :number — EcoHorizon Global', ['number' => $shipment->tracking_number])">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-12">

        <!-- Top Header & Breadcrumbs -->
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 pb-6 border-b border-slate-200">
            <div>
                <div class="flex items-center gap-2 text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">
                    <a href="{{ route('home') }}" class="hover:text-brand-sky">{{ __('Home') }}</a>
                    <span>/</span>
                    <span>{{ __('Tracking Registry') }}</span>
                    <span>/</span>
                    <span class="text-brand-sky font-mono font-bold">{{ $shipment->tracking_number }}</span>
                </div>
                <div class="flex flex-wrap items-center gap-3">
                    <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 font-mono tracking-tight">
                        {{ $shipment->tracking_number }}
                    </h1>
                    <x-status-badge :status="$shipment->current_status" />
                    
                    @if($shipment->isDelayed())
                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-bold bg-amber-100 text-amber-800 border border-amber-300">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            {{ __('Schedule Delayed') }}
                        </span>
                    @endif

                    @if($shipment->hasCriticalException())
                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-bold bg-red-100 text-red-800 border border-red-300 animate-pulse">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                            {{ __('Critical Exception') }}
                        </span>
                    @endif
                </div>
                <p class="text-sm text-slate-500 mt-1">
                    {{ $shipment->originLocation->name }} ({{ $shipment->originLocation->country }}) 
                    <span class="text-brand-sky font-bold mx-1">&rarr;</span> 
                    {{ $shipment->destinationLocation->name }} ({{ $shipment->destinationLocation->country }})
                </p>
            </div>

            <!-- Fast Action / Refresh -->
            <div class="flex items-center gap-3">
                <button onclick="window.print()" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-semibold bg-white border border-slate-300 text-slate-700 hover:bg-slate-50 transition-colors shadow-2xs">
                    <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                    {{ __('Print Consignment') }}
                </button>
                <a href="{{ route('track.show', $shipment->tracking_number) }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-semibold bg-brand-sky text-white hover:bg-sky-700 transition-colors shadow-2xs">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                    {{ __('Refresh Milestones') }}
                </a>
            </div>
        </div>

        <!-- Exception Alert Banner (If Any Active Exceptions) -->
        @if($shipment->activeExceptions->count() > 0)
            <div class="mt-6 space-y-3">
                @foreach($shipment->activeExceptions as $exception)
                    <div class="p-4 rounded-xl border {{ $exception->severity === 'critical' ? 'bg-red-50 border-red-300 text-red-900' : 'bg-amber-50 border-amber-300 text-amber-900' }} flex items-start gap-3 shadow-xs">
                        <svg class="w-5 h-5 shrink-0 mt-0.5 {{ $exception->severity === 'critical' ? 'text-red-600' : 'text-amber-600' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                        <div class="flex-1">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-bold uppercase tracking-wider">
                                    {{ __($exception->humanCategoryLabel()) }} &bull; {{ __('Severity:') }} {{ __(strtoupper($exception->severity)) }}
                                </span>
                                <span class="text-xs opacity-75">{{ $exception->created_at->diffForHumans() }}</span>
                            </div>
                            <p class="text-sm font-medium mt-1">{{ $exception->description }}</p>
                            @if($exception->action_taken)
                                <div class="mt-2 text-xs bg-white/60 p-2.5 rounded-lg border border-black/10">
                                    <span class="font-bold">{{ __('Mitigation Action:') }}</span> {{ $exception->action_taken }}
                                </div>
                            @endif
                            @if($exception->impact_on_eta_hours > 0)
                                <div class="mt-1.5 text-xs font-semibold text-amber-800">
                                    {{ __('Estimated Schedule Impact: +:hours hours', ['hours' => $exception->impact_on_eta_hours]) }}
                                </div>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @endif

        <!-- Key Metrics Cards Grid -->
        <div class="mt-6 grid grid-cols-2 md:grid-cols-4 gap-4">
            <!-- Card 1: Estimated Delivery -->
            <div class="bg-white p-4 sm:p-5 rounded-2xl border border-slate-200/90 shadow-2xs">
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1">{{ __('Estimated Arrival (ETA)') }}</div>
                <div class="text-base sm:text-lg font-bold text-slate-900">
                    {{ $shipment->eta ? $shipment->eta->format('M d, Y H:i') . ' UTC' : __('Pending Schedule') }}
                </div>
                @if($shipment->original_eta && $shipment->eta && $shipment->eta->gt($shipment->original_eta))
                    <div class="text-xs text-amber-600 font-medium mt-0.5">
                        {{ __('Originally:') }} {{ $shipment->original_eta->format('M d, Y') }}
                    </div>
                @else
                    <div class="text-xs text-emerald-600 font-medium mt-0.5">{{ __('On Scheduled Timeline') }}</div>
                @endif
            </div>

            <!-- Card 2: Service Level & Destination -->
            <div class="bg-white p-4 sm:p-5 rounded-2xl border border-slate-200/90 shadow-2xs">
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1">{{ __('Service Level Agreement') }}</div>
                <div class="text-base sm:text-lg font-bold text-brand-sky">
                    {{ __($shipment->serviceLevel->name) }}
                </div>
                <div class="text-xs text-slate-500 mt-0.5">
                    {{ __('Destination:') }} {{ __([
                        'business_warehouse' => 'Business Warehouse (B2B)',
                        'fulfillment_center' => 'Fulfillment Center',
                        'seaport_terminal' => 'Seaport Container Terminal',
                        'airport_terminal' => 'Airport Cargo Terminal',
                    ][$shipment->destination_type] ?? ucwords(str_replace('_', ' ', (string) $shipment->destination_type))) }}
                </div>
            </div>

            <!-- Card 3: Cargo Payload -->
            <div class="bg-white p-4 sm:p-5 rounded-2xl border border-slate-200/90 shadow-2xs">
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1">{{ __('Cargo Specifications') }}</div>
                <div class="text-base sm:text-lg font-bold text-slate-900">
                    {{ number_format($shipment->cargo_weight_tonnes, 2) }} <span class="text-xs font-normal text-slate-500">{{ __('Tonnes') }}</span>
                </div>
                <div class="text-xs text-slate-500 mt-0.5 truncate" title="{{ $shipment->cargo_description }}">
                    {{ $shipment->package_count }}x {{ $shipment->package_type }}
                </div>
            </div>

            <!-- Card 4: Estimated Carbon Footprint -->
            <div class="bg-white p-4 sm:p-5 rounded-2xl border border-emerald-200/90 bg-gradient-to-br from-white to-emerald-50/40 shadow-2xs">
                <div class="text-[11px] font-bold uppercase tracking-wider text-emerald-800 mb-1 flex items-center gap-1">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                    {{ __('Estimated Carbon (CO₂e)') }}
                </div>
                <div class="text-base sm:text-lg font-bold text-emerald-700">
                    {{ number_format($shipment->total_estimated_co2e_kg, 1) }} <span class="text-xs font-normal text-slate-600">kg CO₂e</span>
                </div>
                <div class="text-xs text-slate-500 mt-0.5">
                    {{ __('Total:') }} {{ number_format($shipment->total_distance_km) }} km ({{ __('GLEC Framework') }})
                </div>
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
            <div class="mt-6 grid grid-cols-1 md:grid-cols-12 gap-4">
                @if($hasAnyHandling)
                    <x-handling-precautions :instructions="$shipment->special_instructions" class="{{ $hasItems ? 'md:col-span-5' : 'md:col-span-12' }}" />
                @endif
                @if($hasItems)
                    <x-cargo-manifest :shipment="$shipment" class="{{ $hasAnyHandling ? 'md:col-span-7' : 'md:col-span-12' }}" />
                @endif
            </div>
        @endif

        <!-- Interactive Map Section -->
        <div class="mt-8 bg-white rounded-2xl border border-slate-200/90 overflow-hidden shadow-2xs">
            <div class="px-6 py-4 border-b border-slate-200 bg-slate-50/70 flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-2">
                    <svg class="w-5 h-5 text-brand-sky" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"/></svg>
                    <h2 class="text-sm font-bold text-slate-900 uppercase tracking-wider">{{ __('Multimodal Journey Route Map') }}</h2>
                </div>
                <div class="flex items-center gap-2">
                    <button type="button" onclick="window._pubTrackingMap?.fitWorld()" class="cursor-pointer px-2.5 py-1 rounded-lg text-[11px] font-semibold bg-white hover:bg-slate-100 text-slate-700 border border-slate-200 shadow-2xs transition-colors">
                        {{ __('Entire World') }}
                    </button>
                    <button type="button" onclick="window._pubTrackingMap?.fitAll()" class="cursor-pointer px-2.5 py-1 rounded-lg text-[11px] font-semibold bg-sky-50 hover:bg-sky-100 text-brand-sky border border-sky-200 shadow-2xs transition-colors">
                        {{ __('Focus Route') }}
                    </button>
                </div>
            </div>

            <x-corridor-map mapId="shipmentMap" heightClass="h-96 sm:h-[480px]" prefix="pubMap" />
        </div>

        <!-- 2-Columns Grid: Journey Milestones & Live Weather / Proof -->
        <div class="mt-8 grid grid-cols-1 lg:grid-cols-3 gap-8">
            
            <!-- Column 1 & 2: Multimodal Legs & Event Timeline -->
            <div class="lg:col-span-2 space-y-8">
                
                <!-- Section A: Transport Legs Journey -->
                <div class="bg-white p-6 rounded-2xl border border-slate-200/90 shadow-2xs">
                    <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider mb-4 flex items-center gap-2">
                        <svg class="w-4 h-4 text-brand-sky" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                        {{ __('Transport Legs Sequence (:count Segments)', ['count' => $shipment->transportLegs->count()]) }}
                    </h3>

                    <div class="space-y-4">
                        @foreach($shipment->transportLegs as $leg)
                            <div class="p-4 rounded-xl border {{ $leg->status === 'IN_TRANSIT' ? 'border-sky-300 bg-sky-50/40' : ($leg->status === 'COMPLETED' ? 'border-emerald-200 bg-emerald-50/20' : 'border-slate-200 bg-white') }}">
                                <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                                    <div class="flex items-center gap-2">
                                        <span class="w-6 h-6 rounded-full bg-slate-900 text-white text-xs font-bold flex items-center justify-center">
                                            {{ $leg->sequence_number }}
                                        </span>
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-xs font-bold uppercase tracking-wider
                                            {{ $leg->transport_mode === 'sea' ? 'bg-blue-100 text-blue-800' : ($leg->transport_mode === 'air' ? 'bg-indigo-100 text-indigo-800' : 'bg-emerald-100 text-emerald-800') }}">
                                            {{ __(strtoupper($leg->transport_mode)) }} {{ __('FREIGHT') }}
                                        </span>
                                        <span class="text-xs font-semibold text-slate-800">{{ $leg->carrier_name }}</span>
                                    </div>
                                    <span class="text-xs font-semibold px-2 py-0.5 rounded-full 
                                        {{ $leg->status === 'COMPLETED' ? 'bg-emerald-100 text-emerald-800' : ($leg->status === 'IN_TRANSIT' ? 'bg-sky-100 text-sky-800 animate-pulse' : 'bg-slate-100 text-slate-600') }}">
                                        {{ __(str_replace('_', ' ', $leg->status)) }}
                                    </span>
                                </div>

                                <div class="text-sm font-medium text-slate-900 flex items-center gap-2">
                                    <span>{{ $leg->originLocation->name }}</span>
                                    <span class="text-slate-400">&rarr;</span>
                                    <span>{{ $leg->destinationLocation->name }}</span>
                                </div>

                                <div class="mt-2 grid grid-cols-2 sm:grid-cols-4 gap-2 text-xs text-slate-500 pt-2 border-t border-slate-100">
                                    <div>
                                        <span class="block text-[10px] text-slate-400 uppercase">{{ __('Reference') }}</span>
                                        <span class="font-medium text-slate-700">{{ $leg->transport_reference ?? __('Scheduled') }}</span>
                                    </div>
                                    <div>
                                        <span class="block text-[10px] text-slate-400 uppercase">{{ __('Distance') }}</span>
                                        <span class="font-medium text-slate-700">{{ number_format($leg->distance_km) }} km</span>
                                    </div>
                                    <div>
                                        <span class="block text-[10px] text-slate-400 uppercase">{{ __('Leg Emission') }}</span>
                                        <span class="font-medium text-emerald-700">{{ number_format($leg->leg_estimated_co2e_kg, 1) }} kg CO₂e</span>
                                    </div>
                                    <div>
                                        <span class="block text-[10px] text-slate-400 uppercase">{{ __('Schedule') }}</span>
                                        <span class="font-medium text-slate-700">{{ $leg->estimated_arrival ? $leg->estimated_arrival->format('M d, H:i') . ' UTC' : __('TBD') }}</span>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                <!-- Section B: Tracking Events Timeline -->
                <div class="bg-white p-6 rounded-2xl border border-slate-200/90 shadow-2xs">
                    <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider mb-6 flex items-center gap-2">
                        <svg class="w-4 h-4 text-brand-sky" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        {{ __('Milestone Chronology & Tracking History') }}
                    </h3>

                    @if($shipment->trackingEvents->isEmpty())
                        <div class="p-8 text-center text-sm text-slate-400">
                            {{ __('No tracking events recorded yet for this journey.') }}
                        </div>
                    @else
                        <div class="relative border-l-2 border-slate-200 ml-3 sm:ml-4 space-y-6">
                            @foreach($shipment->trackingEvents as $event)
                                @php
                                    $isDeliveryCompletion = in_array($event->event_type, ['DELIVERED', 'HANDOVER']) || ($shipment->isDelivered() && $loop->first);
                                @endphp
                                <div class="relative pl-6 sm:pl-8">
                                    <!-- Event Node Marker -->
                                    <div class="absolute -left-[9px] top-1 w-4 h-4 rounded-full border-2 border-white 
                                        {{ $isDeliveryCompletion ? 'bg-emerald-500 ring-4 ring-emerald-100' : ($loop->first ? 'bg-[#2563EB] ring-4 ring-blue-100' : 'bg-slate-400') }}"></div>

                                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-1 mb-1">
                                        <div class="text-sm font-bold {{ $isDeliveryCompletion ? 'text-emerald-700' : 'text-slate-900' }} flex items-center gap-2">
                                            <span class="{{ $isDeliveryCompletion ? 'px-2.5 py-0.5 rounded-full bg-emerald-50 border border-emerald-200' : '' }}">
                                                {{ __(str_replace('_', ' ', $event->event_type)) }}
                                            </span>
                                            <span class="text-xs font-normal text-slate-500">{{ __('at') }} {{ $event->location_name }}</span>
                                        </div>
                                        <div class="text-xs font-mono text-slate-400">
                                            {{ $event->event_time->format('M d, Y &bull; H:i') }} UTC
                                        </div>
                                    </div>

                                    <p class="text-xs text-slate-600 leading-relaxed">{{ __($event->description) }}</p>

                                    @if($event->proof_notes)
                                        <div class="mt-1.5 text-[11px] font-mono text-slate-700 bg-slate-50 p-2 rounded border border-slate-200">
                                            {{ __('Proof / Notes:') }} {{ $event->proof_notes }}
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>

            <!-- Column 3: Weather, Handover/Delivery Confirmation & Footprint Info -->
            <div class="space-y-6">

                <!-- Live Weather Card (Open-Meteo Integration) -->
                @if($weatherData)
                    <div class="bg-gradient-to-br from-[#0284C7] via-[#0891B2] to-[#0D9488] text-white p-6 rounded-2xl shadow-md border border-white/20">
                        <div class="flex items-center justify-between mb-4">
                            <span class="text-xs font-semibold text-sky-100 uppercase tracking-wider flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-emerald-300 animate-pulse"></span>
                                {{ __('Live Weather Radar') }}
                            </span>
                            <span class="text-[10px] text-sky-100/85 font-mono">{{ $weatherData['source'] }}</span>
                        </div>

                        <div class="flex items-center justify-between">
                            <div>
                                <div class="text-2xl font-bold text-white">{{ $weatherData['temperature_c'] }}&deg;C</div>
                                <div class="text-xs text-sky-50 font-medium">{{ __($weatherData['condition']) }}</div>
                            </div>
                            <div class="text-right text-xs text-sky-50">
                                <div>{{ __('Wind:') }} {{ $weatherData['wind_speed_kmh'] }} km/h</div>
                                <div class="mt-0.5 text-[11px] text-sky-100/85">{{ $weatherData['location_name'] }}</div>
                            </div>
                        </div>

                        <div class="mt-4 pt-3 border-t border-white/20 text-xs {{ $weatherData['is_adverse'] ? 'text-amber-200 font-semibold' : 'text-emerald-100' }}">
                            {{ __($weatherData['disruption_risk']) }}
                        </div>
                    </div>
                @endif

                <!-- Delivery Proof & Handover Verification Card (If Delivered) -->
                @if($shipment->isDelivered())
                    <div class="bg-emerald-50 border border-emerald-300 p-6 rounded-2xl shadow-xs">
                        <div class="flex items-center gap-2 text-emerald-800 font-bold text-sm uppercase tracking-wider mb-3">
                            <svg class="w-5 h-5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            {{ __('Official Delivery Fulfilled') }}
                        </div>
                        <div class="space-y-2 text-xs text-emerald-900">
                            <div>
                                <span class="text-slate-500 block">{{ __('Received / Signed By:') }}</span>
                                <span class="font-bold text-slate-900">{{ $shipment->proof_of_delivery_receiver_name ?? __('Authorized Consignee') }}</span>
                            </div>
                            <div>
                                <span class="text-slate-500 block">{{ __('Fulfilled Timestamp:') }}</span>
                                <span class="font-mono text-slate-800">{{ $shipment->actual_delivery_date?->format('M d, Y H:i') ?? __('Completed') }}</span>
                            </div>
                            @if($shipment->proof_of_delivery_notes)
                                <div>
                                    <span class="text-slate-500 block">{{ __('Handover / Receiving Note:') }}</span>
                                    <p class="font-sans italic bg-white/70 p-2.5 rounded-lg border border-emerald-200 mt-1">
                                        "{{ $shipment->proof_of_delivery_notes }}"
                                    </p>
                                </div>
                            @endif
                        </div>
                    </div>
                @endif

                <!-- Carbon Accounting Methodology Card -->
                <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-2xs">
                    <h4 class="text-xs font-bold text-slate-900 uppercase tracking-wider mb-2 flex items-center gap-1.5">
                        <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        {{ __('Carbon Accounting Methodology') }}
                    </h4>
                    <p class="text-xs text-slate-500 leading-relaxed mb-3">
                        {!! __('Estimated greenhouse gas emissions are calculated in accordance with the <strong>Global Logistics Emissions Council (GLEC) Framework v3.0</strong> and IMO MEPC.308 guidelines.') !!}
                    </p>
                    <div class="p-3 bg-slate-50 rounded-xl border border-slate-200 text-xs font-mono text-slate-700 leading-normal">
                        CO₂e (kg) = Weight (t) &times; Distance (km) &times; Factor (g CO₂e/t-km) &divide; 1,000
                    </div>
                    <div class="mt-3 text-[11px] text-slate-400">
                        {{ __('*Estimates provide baseline operational comparability across modal choices and do not substitute certified third-party lifecycle audits.') }}
                    </div>
                </div>

                <!-- Shipper & Consignee Summary -->
                <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-2xs text-xs space-y-4">
                    <div>
                        <div class="text-[10px] uppercase font-bold text-slate-400 tracking-wider">{{ __('Shipper / Originator') }}</div>
                        <div class="font-bold text-slate-900 text-sm mt-0.5">{{ $shipment->sender_business_name }}</div>
                        <div class="text-slate-500 mt-0.5">{{ $shipment->originLocation->city }}, {{ $shipment->originLocation->country }}</div>
                    </div>
                    <div class="pt-3 border-t border-slate-100">
                        <div class="text-[10px] uppercase font-bold text-slate-400 tracking-wider">{{ __('Consignee / Receiver') }}</div>
                        <div class="font-bold text-slate-900 text-sm mt-0.5">{{ $shipment->receiver_business_name }}</div>
                        <div class="text-slate-500 mt-0.5">{{ $shipment->destinationLocation->city }}, {{ $shipment->destinationLocation->country }}</div>
                    </div>
                </div>

            </div>
        </div>
    </div>

    <!-- Unified EcoHorizon Map Script -->
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            if (!window.EcoHorizonMap) return;
            window._pubTrackingMap = window.EcoHorizonMap.init({
                elementId: 'shipmentMap',
                mode: 'single',
                data: @json($mapRoute),
                mapConfig: @json($mapConfig),
                isShipmentDelayed: @json($shipment->isDelayed() || $shipment->hasCriticalException()),
                isShipmentDelivered: @json($shipment->isDelivered()),
                activeExceptions: @json($activeExceptions),
                tileButtons: {
                    esri_satellite: 'pubMap_btnEsri',
                    google_satellite: 'pubMap_btnGoogle',
                    vector: 'pubMap_btnVector',
                },
            });

            Object.entries({
                esri_satellite: 'pubMap_btnEsri',
                google_satellite: 'pubMap_btnGoogle',
                vector: 'pubMap_btnVector',
            }).forEach(([key, btnId]) => {
                document.getElementById(btnId)?.addEventListener('click', () => window._pubTrackingMap?.switchTile(key));
            });
        });
    </script>
</x-guest-layout>
