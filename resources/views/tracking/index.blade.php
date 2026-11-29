<x-app-layout :title="__('Freight Tracking & Telemetry Console — EcoHorizon Global')">
    <x-slot:header>
        {{ __('Freight Tracking & Telemetry Console') }}
    </x-slot:header>

    <div class="space-y-6">

        <!-- Flash Session Alerts (Instant Feedback) -->
        @if(session('success'))
            <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-semibold flex items-center justify-between shadow-2xs">
                <div class="flex items-center gap-2">
                    <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                    <span>{{ session('success') }}</span>
                </div>
                <span class="text-[10px] uppercase font-bold text-emerald-700 bg-emerald-100/80 px-2 py-0.5 rounded">{{ __('Updated') }}</span>
            </div>
        @endif

        @if(session('error') || $errors->any())
            <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-semibold flex items-center justify-between shadow-2xs">
                <div class="flex items-center gap-2">
                    <svg class="w-4 h-4 text-rose-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                    <span>{{ session('error') ?? $errors->first() }}</span>
                </div>
                <span class="text-[10px] uppercase font-bold text-rose-700 bg-rose-100/80 px-2 py-0.5 rounded">{{ __('Attention') }}</span>
            </div>
        @endif

        @if($shipment)
            <!-- ===================================================================== -->
            <!-- CONSIGNMENT OVERVIEW, ACTION SHORTCUTS & SEARCH                      -->
            <!-- ===================================================================== -->
            <div class="bg-white p-6 rounded-2xl border border-slate-200/90 shadow-2xs space-y-6">
                <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 pb-6 border-b border-slate-100">
                    <div class="space-y-1.5">
                        <div class="flex flex-wrap items-center gap-2.5">
                            <h2 class="text-2xl sm:text-3xl font-extrabold text-slate-900 font-mono tracking-tight">
                                {{ $shipment->tracking_number }}
                            </h2>
                            <x-status-badge :status="$shipment->current_status" />
                            <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-bold bg-slate-100 text-slate-800 border border-slate-200">
                                {{ __($shipment->serviceLevel->name ?? 'Standard Freight') }}
                            </span>

                            @if($shipment->isDelayed())
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-bold bg-amber-50 text-amber-800 border border-amber-300">
                                    <svg class="w-3.5 h-3.5 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                    {{ __('Schedule Delayed') }}
                                </span>
                            @endif
                        </div>

                        @if($delayReason = $shipment->delayReasonSummary(auth()->user()->isCustomer()))
                            <div class="p-2.5 rounded-xl bg-amber-50 border border-amber-200 text-xs text-amber-900">
                                <span class="font-bold uppercase tracking-wider text-[10px] mr-1">{{ __('Delay Reason:') }}</span>
                                <span>{{ $delayReason }}</span>
                            </div>
                        @endif

                        <p class="text-xs sm:text-sm text-slate-600">
                            <span class="font-bold text-slate-800">{{ $shipment->originLocation->name ?? __('Origin Hub') }}</span>
                            <span class="text-slate-400">({{ $shipment->originLocation->country ?? '' }})</span>
                            <span class="text-brand-sky font-bold mx-1.5">&rarr;</span>
                            <span class="font-bold text-slate-800">{{ $shipment->destinationLocation->name ?? __('Destination Hub') }}</span>
                            <span class="text-slate-400">({{ $shipment->destinationLocation->country ?? '' }})</span>
                            @if(auth()->user()->isAdmin() || auth()->user()->isOperator())
                                <span class="text-slate-400 ml-2">&bull; {{ __('Client:') }} <strong class="text-slate-700">{{ $shipment->customer->name ?? __('Enterprise Shipper') }}</strong></span>
                            @endif
                        </p>
                    </div>

                    <!-- Action Shortcut Buttons & Instant Consignment Search -->
                    <div class="flex flex-wrap items-center gap-2.5">
                        <!-- Instant Search Box -->
                        <form action="{{ route('tracking.index') }}" method="GET" class="flex items-center gap-1.5">
                            <div class="relative w-48 sm:w-72">
                                <input type="text" name="tracking_number" 
                                       value="{{ request('tracking_number', $shipment->tracking_number ?? '') }}"
                                       placeholder="{{ __('Tracking #, item, or HS code...') }}"
                                       class="w-full pl-8 pr-2.5 py-1.5 text-xs font-mono rounded-xl border border-slate-200 bg-slate-50/70 focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-sky text-slate-800 transition-all uppercase placeholder:normal-case">
                                <svg class="w-3.5 h-3.5 text-slate-400 absolute left-2.5 top-2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                            </div>
                            <button type="submit" 
                                     class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl text-xs font-bold bg-brand-sky hover:bg-sky-500 text-white shadow-2xs transition-all shrink-0">
                                <span>{{ __('Locate') }}</span>
                            </button>
                        </form>

                        <div class="h-6 w-px bg-slate-200 mx-0.5 hidden sm:block"></div>

                        @if(auth()->user()->canManageShipments() && $shipment->activeExceptions->count() > 0)
                            <a href="#trackingResolvePanel"
                               class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-bold bg-amber-500 hover:bg-amber-600 text-white transition-all shadow-md cursor-pointer">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                                <span>&darr; {{ __('Mitigate Exception') }}</span>
                            </a>
                        @endif

                        <a href="{{ route('shipments.show', $shipment->id) }}" 
                           class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-bold bg-brand-sky hover:bg-sky-700 text-white transition-colors shadow-2xs">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                            <span>{{ __('Inspect Cargo Record') }}</span>
                        </a>

                        <a href="{{ route('track.show', $shipment->tracking_number) }}" target="_blank"
                           class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-semibold bg-white border border-slate-300 text-slate-700 hover:bg-slate-50 transition-colors shadow-2xs"
                           title="{{ __('Open public tracking link in new tab') }}">
                            <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                            <span>{{ __('Public View') }}</span>
                        </a>

                        <button type="button" onclick="window.print()"
                                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-semibold bg-white border border-slate-300 text-slate-700 hover:bg-slate-50 transition-colors shadow-2xs">
                            <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                            <span>{{ __('Print Waybill') }}</span>
                        </button>
                    </div>
                </div>

                <!-- Operational Metrics Strip -->
                <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3">
                    <div class="p-3 bg-slate-50/70 rounded-xl border border-slate-100">
                        <span class="text-[10px] uppercase font-bold text-slate-400 tracking-wider">{{ __('Estimated Delivery') }}</span>
                        <div class="font-bold text-slate-900 text-sm mt-0.5">
                            {{ $shipment->eta ? $shipment->eta->format('M d, Y H:i') . ' UTC' : __('Pending Scheduling') }}
                        </div>
                        @if($shipment->original_eta && $shipment->eta && $shipment->eta->gt($shipment->original_eta))
                            <span class="text-[10px] text-amber-600 font-medium">{{ __('Was:') }} {{ $shipment->original_eta->format('M d, Y') }}</span>
                        @else
                            <span class="text-[10px] text-slate-400 font-mono">{{ __('On-Time Target') }}</span>
                        @endif
                    </div>

                    <div class="p-3 bg-slate-50/70 rounded-xl border border-slate-100">
                        <span class="text-[10px] uppercase font-bold text-slate-400 tracking-wider">{{ __('Consignment Mass') }}</span>
                        <div class="font-bold text-slate-900 text-sm mt-0.5">
                            {{ $shipment->formattedWeightSummary() }}
                        </div>
                        <span class="text-[10px] text-slate-500">
                            {{ $shipment->package_count }}x {{ $shipment->package_type }}
                            @if($shipment->cargo_volume_cbm !== null)
                                &bull; {{ number_format((float) $shipment->cargo_volume_cbm, 2) }} m³ (CBM)
                            @endif
                        </span>
                    </div>

                    <div class="p-3 bg-slate-50/70 rounded-xl border border-slate-100">
                        <span class="text-[10px] uppercase font-bold text-slate-400 tracking-wider">{{ __('Transit Distance') }}</span>
                        <div class="font-bold text-slate-900 text-sm mt-0.5">
                            {{ number_format($shipment->total_distance_km) }} km
                        </div>
                        <span class="text-[10px] text-slate-500">{{ $shipment->transportLegs->count() }} {{ __('Multimodal Legs') }}</span>
                    </div>

                    <div class="p-3 bg-slate-50/70 rounded-xl border border-slate-100">
                        <span class="text-[10px] uppercase font-bold text-teal-700 tracking-wider">{{ __('Carbon Footprint') }}</span>
                        <div class="font-bold text-teal-700 text-sm mt-0.5">
                            {{ number_format($shipment->total_estimated_co2e_kg, 1) }} kg CO₂e
                        </div>
                        <span class="text-[10px] text-slate-500 font-mono">{{ __('GLEC v3.0 Certified') }}</span>
                    </div>

                    <!-- Terminal Atmospheric Sensor Card (Moved beside Carbon Footprint capsule; duplicate beside map removed) -->
                    <div class="p-3 bg-gradient-to-br from-[#0284C7] via-[#0891B2] to-[#0D9488] text-white rounded-xl border border-white/20 shadow-sm col-span-2 sm:col-span-1">
                        <div class="flex items-center justify-between">
                            <span class="text-[10px] uppercase font-bold text-sky-100 tracking-wider">{{ __('Terminal Atmospheric Sensor') }}</span>
                            <span class="px-1.5 py-0.2 rounded text-[9px] font-bold font-mono {{ ($weatherData['is_adverse'] ?? false) ? 'bg-amber-400/25 text-amber-100' : 'bg-white/20 text-emerald-100' }}">
                                {{ ($weatherData['is_adverse'] ?? false) ? __('Adverse Risk') : __('Operational') }}
                            </span>
                        </div>
                        <div class="font-extrabold text-white text-sm mt-0.5 truncate">
                            {{ isset($weatherData['temperature_c']) ? round($weatherData['temperature_c'], 1) . '°C' : '23.5°C' }} &bull; {{ __($weatherData['condition'] ?? 'Clear') }}
                        </div>
                        <div class="text-[10px] text-sky-50/90 font-mono flex items-center justify-between mt-0.5">
                            <span class="truncate max-w-[100px]">{{ $weatherData['city'] ?? $shipment->destinationLocation->city ?? __('Dest Hub') }}</span>
                            <span>{{ isset($weatherData['wind_speed_kmh']) ? round($weatherData['wind_speed_kmh'], 0) : '14' }} km/h</span>
                        </div>
                    </div>
                </div>

                <!-- Compact 5-Stage Journey Milestones (Created -> Booked -> Picked Up -> In Transit -> Delivered) -->
                @php
                    $stVal = (string) $shipment->current_status;
                    $stIdx = match(true) {
                        in_array($stVal, ['DELIVERED', 'ARRIVED_AT_DESTINATION', 'DELIVERED_TO_WAREHOUSE', 'COMPLETED'], true) => 4,
                        in_array($stVal, ['IN_TRANSIT', 'ARRIVED_AT_TRANSIT_HUB', 'ARRIVED_AT_DESTINATION_TERMINAL', 'CUSTOMS_CLEARANCE', 'AWAITING_CUSTOMER_PICKUP', 'OUT_FOR_DELIVERY', 'DELAYED', 'DELIVERY_EXCEPTION', 'CRITICAL_EXCEPTION'], true) => 3,
                        $stVal === 'PICKED_UP' => 2,
                        $stVal === 'BOOKED' => 1,
                        default => 0,
                    };
                    $stages = [
                        ['label' => __('Created')],
                        ['label' => __('Booked')],
                        ['label' => __('Picked Up')],
                        ['label' => __('In Transit')],
                        ['label' => __('Delivered')],
                    ];
                @endphp
                <div class="pt-1">
                    <div class="flex items-center justify-between gap-1">
                        @foreach($stages as $idx => $stg)
                            @php
                                $isDone = $idx < $stIdx || ($idx === 4 && $stIdx === 4);
                                $isCurrent = $idx === $stIdx && !($idx === 4 && $isDone);
                                $isLast = $idx === count($stages) - 1;
                            @endphp
                            <div class="flex flex-col items-center {{ $isLast ? '' : 'flex-1' }} min-w-0">
                                <div class="flex items-center w-full {{ $isLast ? 'justify-center' : '' }}">
                                    <div class="w-6 h-6 rounded-full flex items-center justify-center font-bold text-[10px] shrink-0
                                        {{ $isDone ? 'bg-emerald-600 text-white' : ($isCurrent ? 'bg-brand-sky text-white ring-4 ring-sky-100' : 'bg-white border border-slate-300 text-slate-400') }}">
                                        {{ $isDone ? '✓' : ($idx + 1) }}
                                    </div>
                                    @if(!$isLast)
                                        <div class="flex-1 h-0.5 mx-1.5 {{ $idx < $stIdx ? 'bg-emerald-400' : 'bg-slate-200' }}"></div>
                                    @endif
                                </div>
                                <span class="text-[10px] font-semibold mt-1 text-center truncate max-w-full {{ $isDone ? 'text-emerald-700' : ($isCurrent ? 'text-brand-sky font-bold' : 'text-slate-400') }}">
                                    {{ $stg['label'] }}
                                </span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            <!-- ===================================================================== -->
            <!-- 2.5 QUICK TRACKING RADAR & LIVE CAROUSEL STRIP (HOT, ACTIVE, RECENT)   -->
            <!-- ===================================================================== -->
            <div x-data="{
                    activeFilter: 'all',
                    historyShipments: [],
                    currentTrackingNumber: '{{ $shipment->tracking_number ?? '' }}',
                    initRadar() {
                        try {
                            let history = JSON.parse(localStorage.getItem('ehg_tracking_history_{{ auth()->id() }}') || '[]');
                            @if($shipment)
                                const curItem = {
                                    tracking_number: '{{ $shipment->tracking_number }}',
                                    origin_city: '{{ addslashes($shipment->originLocation->city ?? $shipment->originLocation->name ?? "Origin") }}',
                                    dest_city: '{{ addslashes($shipment->destinationLocation->city ?? $shipment->destinationLocation->name ?? "Destination") }}',
                                    status: '{{ $shipment->current_status }}',
                                    is_delayed: {{ $shipment->isDelayed() ? 'true' : 'false' }},
                                    has_exception: {{ $shipment->hasCriticalException() ? 'true' : 'false' }},
                                    service_code: '{{ $shipment->serviceLevel->code ?? "STD" }}'
                                };
                                history = history.filter(h => h.tracking_number !== curItem.tracking_number);
                                history.unshift(curItem);
                                if (history.length > 10) history = history.slice(0, 10);
                                localStorage.setItem('ehg_tracking_history_{{ auth()->id() }}', JSON.stringify(history));
                            @endif
                            this.historyShipments = history;
                        } catch (e) {
                            console.error('Radar history error:', e);
                        }
                    },
                    clearRadarHistory() {
                        localStorage.removeItem('ehg_tracking_history_{{ auth()->id() }}');
                        this.historyShipments = [];
                    }
                 }"
                 x-init="initRadar()"
                 class="bg-white rounded-2xl border border-slate-200/90 shadow-2xs p-4 space-y-3">
                
                <!-- Radar Header: Title, Category Badges & Carousel Controls -->
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-slate-100 pb-3">
                    <div class="flex items-center gap-2.5">
                        <span class="relative flex h-2.5 w-2.5">
                            <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                            <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-emerald-500"></span>
                        </span>
                        <div class="flex items-center gap-2">
                            <h3 class="text-xs font-bold text-slate-900 uppercase tracking-wider">{{ __('Quick Tracking Radar') }}</h3>
                            <span class="px-1.5 py-0.5 rounded text-[10px] font-extrabold bg-slate-100 text-slate-600 border border-slate-200">
                                {{ $hotShipments->count() + $recentActiveShipments->count() }} {{ __('Live') }}
                            </span>
                        </div>
                    </div>

                    <!-- Category Filter Tabs & Navigation Controls -->
                    <div class="flex items-center justify-between sm:justify-end gap-2 flex-wrap">
                        <div class="inline-flex p-1 bg-slate-100/80 rounded-xl gap-1 text-[11px] font-bold">
                            <button type="button" @click="activeFilter = 'all'"
                                    :class="activeFilter === 'all' ? 'bg-white text-slate-900 shadow-2xs font-extrabold ring-1 ring-slate-200' : 'text-slate-500 hover:text-slate-800'"
                                    class="cursor-pointer px-2.5 py-1 rounded-lg transition-all flex items-center gap-1.5">
                                <span>{{ __('All Shipments') }}</span>
                            </button>
                            <button type="button" @click="activeFilter = 'hot'"
                                    :class="activeFilter === 'hot' ? 'bg-amber-500 text-white shadow-2xs font-extrabold ring-1 ring-amber-400' : 'text-slate-500 hover:text-amber-600'"
                                    class="cursor-pointer px-2.5 py-1 rounded-lg transition-all flex items-center gap-1.5">
                                <span>🔥 {{ __('Hot & Disruption') }}</span>
                                @if($hotShipments->count() > 0)
                                    <span class="px-1.5 py-0.2 rounded-full text-[9px] font-extrabold bg-white/30 text-current">{{ $hotShipments->count() }}</span>
                                @endif
                            </button>
                            <button type="button" @click="activeFilter = 'active'"
                                    :class="activeFilter === 'active' ? 'bg-brand-sky text-white shadow-2xs font-extrabold ring-1 ring-sky-400' : 'text-slate-500 hover:text-sky-600'"
                                    class="cursor-pointer px-2.5 py-1 rounded-lg transition-all flex items-center gap-1.5">
                                <span>⚡ {{ __('Recent Active') }}</span>
                                @if($recentActiveShipments->count() > 0)
                                    <span class="px-1.5 py-0.2 rounded-full text-[9px] font-extrabold bg-white/30 text-current">{{ $recentActiveShipments->count() }}</span>
                                @endif
                            </button>
                            <button type="button" @click="activeFilter = 'history'"
                                    :class="activeFilter === 'history' ? 'bg-slate-800 text-white shadow-2xs font-extrabold ring-1 ring-slate-700' : 'text-slate-500 hover:text-slate-800'"
                                    class="cursor-pointer px-2.5 py-1 rounded-lg transition-all flex items-center gap-1.5">
                                <span>🕒 {{ __('My History') }}</span>
                                <span class="px-1.5 py-0.2 rounded-full text-[9px] font-extrabold bg-white/30 text-current" x-text="historyShipments.length">0</span>
                            </button>
                        </div>

                        <!-- Action Controls: Clear History & Scroll Arrows -->
                        <div class="flex items-center gap-1">
                            <button type="button" x-cloak x-show="activeFilter === 'history' && historyShipments.length > 0" 
                                    @click="clearRadarHistory()"
                                    class="cursor-pointer text-[10px] font-bold text-red-600 hover:text-red-700 px-2 py-1 bg-red-50 hover:bg-red-100 rounded-lg transition-all mr-1">
                                {{ __('Clear History') }}
                            </button>

                            <button type="button" @click="$refs.radarStrip ? $refs.radarStrip.scrollBy({ left: -280, behavior: 'smooth' }) : document.getElementById('trackingRadarStrip')?.scrollBy({ left: -280, behavior: 'smooth' })"
                                    class="cursor-pointer w-7 h-7 flex items-center justify-center rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-600 transition-colors"
                                    title="{{ __('Scroll Left') }}">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                            </button>
                            <button type="button" @click="$refs.radarStrip ? $refs.radarStrip.scrollBy({ left: 280, behavior: 'smooth' }) : document.getElementById('trackingRadarStrip')?.scrollBy({ left: 280, behavior: 'smooth' })"
                                    class="cursor-pointer w-7 h-7 flex items-center justify-center rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-600 transition-colors"
                                    title="{{ __('Scroll Right') }}">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Carousel Strip Container (Horizontal scroll) -->
                <div x-ref="radarStrip" id="trackingRadarStrip" class="flex items-center gap-3 overflow-x-auto pb-1.5 pt-0.5 scroll-smooth scrollbar-none">
                    
                    <!-- 1. HOT SHIPMENTS -->
                    @foreach($hotShipments as $hs)
                        @php
                            $isActiveView = ($shipment && $shipment->id === $hs->id);
                        @endphp
                        <a href="{{ route('tracking.index', ['tracking_number' => $hs->tracking_number]) }}"
                           x-show="activeFilter === 'all' || activeFilter === 'hot'"
                           title="{{ __('Switch to this consignment') }}"
                           class="group shrink-0 w-64 p-3 rounded-xl border transition-all text-left flex flex-col justify-between relative
                                  {{ $isActiveView ? 'bg-amber-50/70 border-amber-400 ring-2 ring-amber-400/30' : 'bg-slate-50/60 hover:bg-amber-50/40 border-slate-200/90 hover:border-amber-300' }}">
                            <div class="flex items-center justify-between gap-1.5 mb-1.5">
                                <span class="text-[11px] font-extrabold font-mono text-slate-900 group-hover:text-amber-700 transition-colors truncate">
                                    {{ $hs->tracking_number }}
                                </span>
                                <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[9px] font-extrabold uppercase tracking-wider bg-amber-500 text-white shrink-0">
                                    <span class="animate-pulse">🔥</span> {{ __('Hot & Disruption') }}
                                </span>
                            </div>

                            <div class="text-[11px] text-slate-600 font-medium flex items-center gap-1 truncate mb-2">
                                <span class="truncate font-semibold text-slate-800">{{ $hs->originLocation->city ?? $hs->originLocation->name }}</span>
                                <span class="text-amber-500 font-bold">&rarr;</span>
                                <span class="truncate font-semibold text-slate-800">{{ $hs->destinationLocation->city ?? $hs->destinationLocation->name }}</span>
                            </div>

                            <div class="flex items-center justify-between pt-1.5 border-t border-slate-200/60 text-[10px]">
                                <span class="font-bold text-amber-700">
                                    {{ $hs->isDelayed() ? __('Delayed') : ($hs->current_status === 'CRITICAL_EXCEPTION' ? __('Critical Exception') : __('Disruption Attention')) }}
                                </span>
                                @if($isActiveView)
                                    <span class="px-1.5 py-0.2 rounded font-extrabold text-[9px] bg-amber-200 text-amber-900 uppercase tracking-wider">
                                        {{ __('Active View') }}
                                    </span>
                                @else
                                    <span class="text-slate-400 group-hover:text-slate-600 font-semibold">{{ __('Switch') }} &rarr;</span>
                                @endif
                            </div>
                        </a>
                    @endforeach

                    <!-- 2. RECENT ACTIVE SHIPMENTS -->
                    @foreach($recentActiveShipments as $as)
                        @php
                            $isActiveView = ($shipment && $shipment->id === $as->id);
                        @endphp
                        <a href="{{ route('tracking.index', ['tracking_number' => $as->tracking_number]) }}"
                           x-show="activeFilter === 'all' || activeFilter === 'active'"
                           title="{{ __('Switch to this consignment') }}"
                           class="group shrink-0 w-64 p-3 rounded-xl border transition-all text-left flex flex-col justify-between relative
                                  {{ $isActiveView ? 'bg-sky-50/70 border-brand-sky ring-2 ring-brand-sky/20' : 'bg-slate-50/60 hover:bg-sky-50/30 border-slate-200/90 hover:border-sky-300' }}">
                            <div class="flex items-center justify-between gap-1.5 mb-1.5">
                                <span class="text-[11px] font-extrabold font-mono text-slate-900 group-hover:text-brand-sky transition-colors truncate">
                                    {{ $as->tracking_number }}
                                </span>
                                <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[9px] font-extrabold uppercase tracking-wider bg-brand-sky text-white shrink-0">
                                    <span>⚡</span> {{ $as->serviceLevel->code ?? 'ACT' }}
                                </span>
                            </div>

                            <div class="text-[11px] text-slate-600 font-medium flex items-center gap-1 truncate mb-2">
                                <span class="truncate font-semibold text-slate-800">{{ $as->originLocation->city ?? $as->originLocation->name }}</span>
                                <span class="text-brand-sky font-bold">&rarr;</span>
                                <span class="truncate font-semibold text-slate-800">{{ $as->destinationLocation->city ?? $as->destinationLocation->name }}</span>
                            </div>

                            <div class="flex items-center justify-between pt-1.5 border-t border-slate-200/60 text-[10px]">
                                <x-status-badge :status="$as->current_status" />
                                @if($isActiveView)
                                    <span class="px-1.5 py-0.2 rounded font-extrabold text-[9px] bg-sky-100 text-sky-800 uppercase tracking-wider">
                                        {{ __('Active View') }}
                                    </span>
                                @else
                                    <span class="text-slate-400 group-hover:text-slate-600 font-semibold">{{ __('Switch') }} &rarr;</span>
                                @endif
                            </div>
                        </a>
                    @endforeach

                    <!-- 3. LOCAL STORAGE HISTORY CARDS (ALPINE X-FOR) -->
                    <template x-for="item in historyShipments" :key="item.tracking_number">
                        <a :href="'{{ route('tracking.index') }}?tracking_number=' + item.tracking_number"
                           x-show="activeFilter === 'all' || activeFilter === 'history'"
                           class="group shrink-0 w-64 p-3 rounded-xl border transition-all text-left flex flex-col justify-between relative bg-slate-50/60 hover:bg-slate-100/70 border-slate-200/90 hover:border-slate-300"
                           :class="item.tracking_number === currentTrackingNumber ? 'ring-2 ring-slate-400/40 border-slate-400 bg-slate-100/80' : ''">
                            <div class="flex items-center justify-between gap-1.5 mb-1.5">
                                <span class="text-[11px] font-extrabold font-mono text-slate-900 group-hover:text-brand-sky transition-colors truncate" x-text="item.tracking_number"></span>
                                <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[9px] font-extrabold uppercase tracking-wider bg-slate-700 text-white shrink-0">
                                    <span>🕒</span> {{ __('History') }}
                                </span>
                            </div>

                            <div class="text-[11px] text-slate-600 font-medium flex items-center gap-1 truncate mb-2">
                                <span class="truncate font-semibold text-slate-800" x-text="item.origin_city"></span>
                                <span class="text-slate-400 font-bold">&rarr;</span>
                                <span class="truncate font-semibold text-slate-800" x-text="item.dest_city"></span>
                            </div>

                            <div class="flex items-center justify-between pt-1.5 border-t border-slate-200/60 text-[10px]">
                                <span class="font-bold text-slate-600" x-text="item.status"></span>
                                <span class="text-slate-400 group-hover:text-slate-600 font-semibold">{{ __('Switch') }} &rarr;</span>
                            </div>
                        </a>
                    </template>

                    <!-- EMPTY FALLBACK IF NO ITEMS -->
                    @if($hotShipments->isEmpty() && $recentActiveShipments->isEmpty())
                        <div x-show="historyShipments.length === 0" class="text-xs text-slate-400 py-4 px-6 italic">
                            {{ __('No active or priority consignments in radar at this time.') }}
                        </div>
                    @endif
                </div>
            </div>

            <!-- ===================================================================== -->
            <!-- 3. MAIN CONSOLE GRID (Map Left 7/12 + Telemetry Log Right 5/12)       -->
            <!-- ===================================================================== -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

                <!-- Left Column (lg:col-span-7): Leaflet Route Map & Simplified Actions -->
                <div class="lg:col-span-7 space-y-6">

                    <!-- Interactive Leaflet Corridor Map Card -->
                    <div class="bg-white rounded-2xl border border-slate-200/90 shadow-2xs overflow-hidden flex flex-col">
                        <div class="p-4 border-b border-slate-100 flex flex-wrap items-center justify-between gap-2">
                            <div class="flex items-center gap-2">
                                <span class="w-2.5 h-2.5 rounded-full bg-brand-sky animate-ping"></span>
                                <h3 class="text-sm font-bold text-slate-900">{!! __('Geospatial Corridors & Waypoints') !!}</h3>
                            </div>
                            <div class="flex items-center gap-2">
                                <button type="button" onclick="window._intTrackingMap?.fitWorld()"
                                        class="px-2.5 py-1 rounded-lg text-[11px] font-semibold bg-white hover:bg-slate-100 text-slate-700 border border-slate-200 cursor-pointer">
                                    {{ __('Entire World') }}
                                </button>
                                <button type="button" onclick="resetInternalTrackingMap()"
                                        class="text-xs font-semibold text-brand-sky hover:text-sky-700 flex items-center gap-1 cursor-pointer">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 8V4m0 0h4M4 4l5 5m11-1V4m0 0h-4m4 0l-5 5M4 16v4m0 0h4m-4 0l5-5m11 5l-5-5m5 5v-4m0 4h-4"/></svg>
                                    <span>{{ __('Reset Map Bounds') }}</span>
                                </button>
                            </div>
                        </div>

                        <x-corridor-map mapId="internalTrackingMap" heightClass="h-[460px]" prefix="intMap" />

                        <div class="p-3 bg-slate-50/80 border-t border-slate-100 flex items-center justify-between text-xs text-slate-500">
                            <span>{{ __('Origin:') }} <strong class="text-slate-700">{{ $shipment->originLocation->name ?? '-' }}</strong></span>
                            <span>{{ __('Destination:') }} <strong class="text-slate-700">{{ $shipment->destinationLocation->name ?? '-' }}</strong></span>
                        </div>
                    </div>

                    <!-- ================================================================= -->
                    <!-- 1. SIMPLIFIED CHECKPOINT & EXCEPTION ACTIONS (OPERATOR)           -->
                    <!-- ================================================================= -->
                    @if(auth()->user()->canManageShipments())
                        <x-transit-checkpoint-actions :shipment="$shipment" />

                        @if($shipment->activeExceptions->count() > 0)
                            <div id="trackingResolvePanel" class="space-y-4">
                                @foreach($shipment->activeExceptions as $activeExc)
                                    <x-exception-resolution-card :exception="$activeExc" />
                                @endforeach
                            </div>
                        @endif

                        <!-- ================================================================= -->
                        <!-- 2. PERMANENT FRAME: FINAL DELIVERY FULFILLMENT & PROOF OF DELIVERY -->
                        <!-- ================================================================= -->
                        <div class="bg-white p-5 rounded-2xl border border-slate-200/90 shadow-2xs space-y-4">
                            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                                <div class="flex items-center gap-2">
                                    <span class="w-2.5 h-2.5 rounded-full {{ $shipment->isDelivered() ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>
                                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-900">
                                        📦 {{ __('Final Delivery Fulfillment & Handover (Proof of Delivery)') }}
                                    </h3>
                                </div>
                                @if($shipment->isDelivered())
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase bg-emerald-100 text-emerald-800 border border-emerald-200">
                                        ✓ {{ __('Delivered & Fulfilled') }}
                                    </span>
                                @else
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase bg-slate-100 text-slate-600 font-mono">
                                        {{ __('Action Ready') }}
                                    </span>
                                @endif
                            </div>

                            @if($shipment->isDelivered())
                                <div class="p-4 rounded-xl bg-emerald-50/70 border border-emerald-200 text-xs text-emerald-950 space-y-2">
                                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                        <div>
                                            <span class="text-[10px] uppercase font-bold text-emerald-700 tracking-wider">{{ __('Sign-off Receiver') }}</span>
                                            <div class="font-extrabold text-sm text-emerald-950">{{ $shipment->proof_of_delivery_receiver_name ?? '-' }}</div>
                                        </div>
                                        <div>
                                            <span class="text-[10px] uppercase font-bold text-emerald-700 tracking-wider">{{ __('Delivery Timestamp') }}</span>
                                            <div class="font-bold text-emerald-950 font-mono">{{ $shipment->actual_delivery_date ? $shipment->actual_delivery_date->format('Y-m-d H:i') : ($shipment->proof_of_delivery_at ? $shipment->proof_of_delivery_at->format('Y-m-d H:i') : 'Verified') }}</div>
                                        </div>
                                        <div>
                                            <span class="text-[10px] uppercase font-bold text-emerald-700 tracking-wider">{{ __('Verification Protocol') }}</span>
                                            <div class="font-bold text-emerald-950 font-mono">{{ __('Digital Chain-of-Custody') }}</div>
                                        </div>
                                    </div>
                                    @if($shipment->proof_of_delivery_notes)
                                        <div class="pt-2 border-t border-emerald-200/80 text-[11px]">
                                            <span class="font-bold text-emerald-800">{{ __('Proof Notes / Cargo Condition:') }}</span>
                                            <span class="text-emerald-900">{{ $shipment->proof_of_delivery_notes }}</span>
                                        </div>
                                    @endif
                                </div>
                            @else
                                <form action="{{ route('delivery.confirm', $shipment->id) }}" method="POST" class="space-y-3">
                                    @csrf
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                        <div>
                                            <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">{{ __('Receiving Officer / Consignee Sign-off Name *') }}</label>
                                            <input type="text" name="receiver_name" required value="{{ $shipment->receiver_contact_name ?? '' }}" placeholder="{{ __('e.g. Klaus Schneider (Dock Manager)') }}" class="w-full py-2 px-3 text-xs rounded-xl border border-slate-300 bg-white text-slate-800 focus:ring-2 focus:ring-emerald-500">
                                        </div>
                                        <div>
                                            <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">{{ __('Handover Facility / Location') }}</label>
                                            <input type="text" name="location_name" value="{{ $shipment->destinationLocation->name ?? 'Consignee Warehouse' }}" class="w-full py-2 px-3 text-xs rounded-xl border border-slate-300 bg-white text-slate-800">
                                        </div>
                                    </div>
                                    <div>
                                        <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">{{ __('Proof of Delivery & Cargo Condition Notes *') }}</label>
                                        <textarea name="proof_notes" required rows="2" class="w-full py-2 px-3 text-xs rounded-xl border border-slate-300 bg-white text-slate-800 focus:ring-2 focus:ring-emerald-500" placeholder="{{ __('e.g. Consignment inspected with clean bill of lading. Seals verified intact.') }}"></textarea>
                                    </div>
                                    <div class="flex justify-end pt-1">
                                        <button type="submit" class="py-2.5 px-5 rounded-xl text-xs font-bold bg-emerald-600 hover:bg-emerald-700 text-white transition-all shadow-md flex items-center gap-2 cursor-pointer">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                            <span>{{ __('Seal & Confirm Final Delivery (POD)') }}</span>
                                        </button>
                                    </div>
                                </form>
                            @endif
                        </div>
                    @endif
                </div>

                <!-- Right Column (lg:col-span-5): Telemetry Log (Moved beside Map!), Legs, Commercial Parties -->
                <div class="lg:col-span-5 space-y-6">

                    <!-- Telemetry & Checkpoint Log (Moved right next to Map; duplicate weather card removed) -->
                    <div class="bg-white p-5 rounded-2xl border border-slate-200/90 shadow-2xs">
                        <div class="flex items-center justify-between mb-4 pb-3 border-b border-slate-100">
                            <div>
                                <h3 class="text-sm font-bold text-slate-900">{!! __('Telemetry & Checkpoint Log') !!}</h3>
                                <p class="text-[11px] text-slate-500">{{ __('Verified sensor checkpoints and custody handover events') }}</p>
                            </div>
                            <span class="text-xs font-mono font-bold text-slate-500 bg-slate-100 px-2 py-0.5 rounded-md">
                                {{ $shipment->trackingEvents->count() }} {{ __('Events') }}
                            </span>
                        </div>

                        <div class="max-h-[440px] overflow-y-auto pr-1">
                            <x-tracking-timeline
                                :events="$shipment->trackingEvents"
                                :shipment="$shipment"
                                :emptyText="__('No telemetry checkpoint events recorded for this consignment yet.')"
                            />
                        </div>
                    </div>

                    <!-- Multimodal Transport Leg Manifest -->
                    <div class="bg-white p-5 rounded-2xl border border-slate-200/90 shadow-2xs">
                        <div class="flex items-center justify-between mb-3 pb-2 border-b border-slate-100">
                            <div>
                                <h3 class="text-sm font-bold text-slate-900">{{ __('Multimodal Transit Segments') }}</h3>
                                <p class="text-[11px] text-slate-500">{{ __('Transshipment legs and assigned commercial carriers') }}</p>
                            </div>
                            <span class="text-[10px] font-bold text-slate-700 bg-slate-100 px-2 py-0.5 rounded-md">
                                {{ $shipment->transportLegs->count() }} {{ __('Legs') }}
                            </span>
                        </div>

                        <div class="space-y-2.5">
                            @forelse($shipment->transportLegs as $leg)
                                @php
                                    $modeIcon = match($leg->transport_mode) {
                                        'air' => '✈️',
                                        'land' => '🚛',
                                        default => '🚢'
                                    };
                                    $legStatusClass = match($leg->status) {
                                        'COMPLETED' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                        'IN_TRANSIT' => 'bg-sky-50 text-sky-700 border-sky-200',
                                        default => 'bg-slate-50 text-slate-600 border-slate-200'
                                    };
                                @endphp
                                <div class="p-3 rounded-xl border border-slate-100 hover:border-slate-200 bg-slate-50/50 transition-colors">
                                    <div class="flex items-center justify-between mb-1">
                                        <div class="flex items-center gap-1.5">
                                            <span class="text-sm">{{ $modeIcon }}</span>
                                            <span class="text-xs font-bold text-slate-900">{{ __('Leg') }} {{ $leg->sequence_number }}: {{ __(ucfirst($leg->transport_mode)) }}</span>
                                        </div>
                                        <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold border {{ $legStatusClass }}">
                                            {{ __(str_replace('_', ' ', $leg->status)) }}
                                        </span>
                                    </div>
                                    <div class="text-[11px] text-slate-600 font-medium truncate">
                                        {{ $leg->originLocation->city ?? $leg->originLocation->name ?? '-' }} &rarr; {{ $leg->destinationLocation->city ?? $leg->destinationLocation->name ?? '-' }}
                                    </div>
                                    <div class="mt-1 flex items-center justify-between text-[10px] text-slate-500 font-mono">
                                        <span>{{ __('Carrier:') }} <strong class="text-slate-700">{{ $leg->carrier_name ?? __('Designated Fleet') }}</strong></span>
                                        <span>{{ number_format($leg->distance_km ?? 0) }} km</span>
                                    </div>
                                    @if($leg->planned_departure || $leg->estimated_arrival)
                                        <div class="mt-1 flex flex-wrap items-center justify-between gap-1 text-[10px] text-slate-500 font-mono border-t border-slate-100 pt-1">
                                            @if($leg->planned_departure)
                                                <span>{{ __('Dep:') }} {{ $leg->planned_departure->copy()->setTimezone('UTC')->format('M d, H:i') }} UTC</span>
                                            @endif
                                            @if($leg->estimated_arrival)
                                                <span>{{ __('ETA:') }} {{ $leg->estimated_arrival->copy()->setTimezone('UTC')->format('M d, H:i') }} UTC</span>
                                            @endif
                                        </div>
                                    @endif
                                </div>
                            @empty
                                <div class="py-4 text-center text-slate-400 text-xs">
                                    {{ __('No transit legs defined for this shipment.') }}
                                </div>
                            @endforelse
                        </div>
                    </div>

                    <!-- Shipper & Consignee Summary -->
                    <div class="bg-white p-5 rounded-2xl border border-slate-200/90 shadow-2xs text-xs space-y-3.5">
                        <div class="pb-2 border-b border-slate-100">
                            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400">{{ __('Commercial Parties') }}</h3>
                        </div>
                        <div>
                            <span class="text-[10px] font-bold uppercase text-slate-400">{{ __('Shipper / Originator') }}</span>
                            <div class="font-bold text-slate-900 mt-0.5">{{ $shipment->sender_business_name ?? __('Consignor Entity') }}</div>
                            <div class="text-slate-500 text-[11px]">{{ $shipment->originLocation->name ?? '-' }} ({{ $shipment->originLocation->country ?? '' }})</div>
                        </div>
                        <div class="pt-2 border-t border-slate-100">
                            <span class="text-[10px] font-bold uppercase text-slate-400">{{ __('Consignee / Receiver') }}</span>
                            <div class="font-bold text-slate-900 mt-0.5">{{ $shipment->receiver_business_name ?? __('Consignee Entity') }}</div>
                            <div class="text-slate-500 text-[11px]">{{ $shipment->destinationLocation->name ?? '-' }} ({{ $shipment->destinationLocation->country ?? '' }})</div>
                        </div>
                    </div>

                    <!-- Cargo Manifest Breakdown (Sub-Items) -->
                    <x-cargo-manifest :shipment="$shipment" />

                </div>

            </div>
        @else
            <!-- ================================================================= -->
            <!-- CLEAN SLATE / IDLE STATE (PROMINENT HERO SEARCH & RADAR CAPSULES)  -->
            <!-- ================================================================= -->
            <div class="space-y-8 max-w-5xl mx-auto py-6">
                <!-- Hero Search Banner -->
                <div class="bg-gradient-to-br from-[#0284C7] via-[#0891B2] to-[#0D9488] rounded-3xl p-8 sm:p-12 text-white border border-white/20 shadow-xl text-center space-y-6 relative overflow-hidden">
                    <div class="absolute inset-0 opacity-15 bg-[radial-gradient(#ffffff_1px,transparent_1px)] [background-size:24px_24px] pointer-events-none"></div>

                    <div class="relative z-10 max-w-2xl mx-auto space-y-3">
                        <div class="inline-flex items-center gap-2 px-3.5 py-1 rounded-full bg-white/15 backdrop-blur-md border border-white/25 text-xs font-semibold uppercase tracking-wider text-white">
                            <span class="w-2 h-2 rounded-full bg-emerald-300 animate-pulse"></span>
                            {{ __('Autonomous Freight Telemetry Console') }}
                        </div>
                        <h2 class="text-3xl sm:text-4xl font-extrabold tracking-tight text-white leading-tight">
                            {{ __('Locate Any Multimodal Consignment') }}
                        </h2>
                        <p class="text-xs sm:text-sm text-sky-50/95 leading-relaxed">
                            {{ __('Enter a tracking reference number or select an active journey from the radar below to initialize live satellite corridors, environmental sensors, and GLEC carbon telemetry.') }}
                        </p>
                    </div>

                    <!-- Prominent Search Bar -->
                    <div class="relative z-10 max-w-xl mx-auto">
                        <form action="{{ route('tracking.index') }}" method="GET" class="flex items-center">
                            <div class="relative w-full shadow-2xl rounded-2xl">
                                <input type="text" name="tracking_number" required autofocus
                                       value="{{ $searchQuery ?? '' }}"
                                       placeholder="{{ __('Tracking #, item name, or HS code (e.g. EHG-..., 8504.40)...') }}"
                                       class="w-full pl-5 pr-36 py-4 rounded-2xl bg-white text-slate-900 placeholder-slate-400 text-sm sm:text-base font-mono font-semibold focus:outline-none focus:ring-4 focus:ring-brand-sky/50 shadow-inner uppercase placeholder:normal-case">
                                <button type="submit"
                                        class="absolute right-2 top-2 bottom-2 px-6 rounded-xl font-bold text-sm bg-gradient-to-r from-brand-sky to-brand-teal text-white hover:opacity-95 shadow-md transition-all flex items-center gap-2 cursor-pointer">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                                    <span>{{ __('Locate') }}</span>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                @if(isset($matchingShipments) && $matchingShipments->isNotEmpty())
                    <!-- Multiple Matching Consignments Selection -->
                    <div class="bg-white p-6 rounded-2xl border border-sky-200 shadow-2xs space-y-4">
                        <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-slate-100">
                            <div>
                                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-900">
                                    {{ __('Matching Consignments Found') }} ({{ $matchingShipments->count() }})
                                </h3>
                                <p class="text-[11px] text-slate-500 mt-0.5">
                                    {{ __('Multiple shipments match ":query". Select one consignment to inspect telemetry.', ['query' => $searchQuery]) }}
                                </p>
                            </div>
                            <a href="{{ route('tracking.index') }}" class="text-xs font-semibold text-slate-500 hover:text-slate-700">
                                {{ __('Clear Search') }}
                            </a>
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                            @foreach($matchingShipments as $ms)
                                @php
                                    $lowerQuery = mb_strtolower((string) $searchQuery);
                                    $normHsQuery = \App\Services\ShipmentService::normalizeHsCodeForSearch((string) $searchQuery);
                                    $matchedSubItems = $ms->items->filter(function ($item) use ($lowerQuery, $normHsQuery) {
                                        return str_contains(mb_strtolower((string) $item->item_description), $lowerQuery)
                                            || ($normHsQuery !== '' && \App\Services\ShipmentService::normalizeHsCodeForSearch((string) ($item->hs_code ?? '')) === $normHsQuery);
                                    });
                                @endphp
                                <a href="{{ route('tracking.index', ['tracking_number' => $ms->tracking_number]) }}"
                                   class="p-4 rounded-xl border border-slate-200 hover:border-brand-sky bg-slate-50/70 hover:bg-sky-50/60 transition-all space-y-2 group">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="font-mono font-bold text-xs text-slate-900 group-hover:text-brand-sky">{{ $ms->tracking_number }}</span>
                                        <x-status-badge :status="$ms->current_status" />
                                    </div>
                                    <div class="text-xs font-medium text-slate-700 truncate">{{ $ms->cargo_description }}</div>
                                    <div class="text-[11px] text-slate-500 truncate">
                                        {{ $ms->originLocation->city ?? $ms->originLocation->name }} &rarr; {{ $ms->destinationLocation->city ?? $ms->destinationLocation->name }}
                                        &bull; {{ $ms->formattedWeightSummary() }}
                                    </div>
                                    @if($matchedSubItems->isNotEmpty())
                                        <div class="flex flex-wrap gap-1.5 pt-1 border-t border-slate-200/70">
                                            @foreach($matchedSubItems->take(3) as $mi)
                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded bg-white border border-sky-200 text-[10px] font-medium text-sky-900">
                                                    {{ $mi->item_description }}
                                                    @if($mi->hs_code)
                                                        <span class="font-mono text-slate-500">({{ $mi->hs_code }})</span>
                                                    @endif
                                                </span>
                                            @endforeach
                                        </div>
                                    @endif
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif

                <!-- Quick Radar Capsules -->
                <div class="bg-white p-6 rounded-2xl border border-slate-200/90 shadow-2xs space-y-6">
                    <div>
                        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                            <div class="flex items-center gap-2">
                                <span class="w-2.5 h-2.5 rounded-full bg-amber-500 animate-ping"></span>
                                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-900">{{ __('High Priority & Disruption Radar') }}</h3>
                            </div>
                            <span class="text-xs font-bold text-amber-600 bg-amber-50 px-2.5 py-0.5 rounded-full border border-amber-200 font-mono">
                                {{ $hotShipments->count() }} {{ __('Hot Shipments') }}
                            </span>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 pt-3">
                            @forelse($hotShipments as $hs)
                                <a href="{{ route('tracking.index', ['tracking_number' => $hs->tracking_number]) }}"
                                   class="p-3.5 rounded-xl border border-amber-200 bg-amber-50/50 hover:bg-amber-100/60 hover:border-amber-300 transition-all flex flex-col justify-between gap-2 shadow-2xs group">
                                    <div class="flex items-center justify-between">
                                        <span class="font-mono font-bold text-xs text-slate-900 group-hover:text-brand-sky">{{ $hs->tracking_number }}</span>
                                        <x-status-badge :status="$hs->current_status" />
                                    </div>
                                    <div class="text-[11px] text-slate-600 truncate font-medium">
                                        {{ $hs->originLocation->city ?? $hs->originLocation->name }} &rarr; {{ $hs->destinationLocation->city ?? $hs->destinationLocation->name }}
                                    </div>
                                    <div class="flex items-center justify-between text-[10px] text-slate-400 font-mono pt-1 border-t border-amber-100">
                                        <span>{{ $hs->serviceLevel->code ?? 'STD' }}</span>
                                        <span class="font-semibold text-brand-sky flex items-center gap-0.5 group-hover:translate-x-0.5 transition-transform">
                                            {{ __('Inspect') }} &rarr;
                                        </span>
                                    </div>
                                </a>
                            @empty
                                <div class="col-span-full py-4 text-center text-xs text-slate-400">
                                    {{ __('No active disruption exceptions recorded.') }}
                                </div>
                            @endforelse
                        </div>
                    </div>

                    <!-- Active Dispatches Radar -->
                    <div>
                        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                            <div class="flex items-center gap-2">
                                <span class="w-2.5 h-2.5 rounded-full bg-brand-sky"></span>
                                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-900">{{ __('Live Active Dispatches') }}</h3>
                            </div>
                            <span class="text-xs font-bold text-sky-600 bg-sky-50 px-2.5 py-0.5 rounded-full border border-sky-200 font-mono">
                                {{ $recentActiveShipments->count() }} {{ __('Active') }}
                            </span>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 pt-3">
                            @forelse($recentActiveShipments as $as)
                                <a href="{{ route('tracking.index', ['tracking_number' => $as->tracking_number]) }}"
                                   class="p-3.5 rounded-xl border border-slate-200 bg-slate-50/70 hover:bg-white hover:border-sky-300 transition-all flex flex-col justify-between gap-2 shadow-2xs group">
                                    <div class="flex items-center justify-between">
                                        <span class="font-mono font-bold text-xs text-slate-900 group-hover:text-brand-sky">{{ $as->tracking_number }}</span>
                                        <x-status-badge :status="$as->current_status" />
                                    </div>
                                    <div class="text-[11px] text-slate-600 truncate font-medium">
                                        {{ $as->originLocation->city ?? $as->originLocation->name }} &rarr; {{ $as->destinationLocation->city ?? $as->destinationLocation->name }}
                                    </div>
                                    <div class="flex items-center justify-between text-[10px] text-slate-400 font-mono pt-1 border-t border-slate-100">
                                        <span>{{ $as->serviceLevel->code ?? 'STD' }}</span>
                                        <span class="font-semibold text-brand-sky flex items-center gap-0.5 group-hover:translate-x-0.5 transition-transform">
                                            {{ __('Inspect') }} &rarr;
                                        </span>
                                    </div>
                                </a>
                            @empty
                                <div class="col-span-full py-4 text-center text-xs text-slate-400">
                                    {{ __('No active consignments currently in transit.') }}
                                </div>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>
        @endif

    </div>

    @if($shipment && !empty($mapRoute))
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                if (!window.EcoHorizonMap) return;
                window._intTrackingMap = window.EcoHorizonMap.init({
                    elementId: 'internalTrackingMap',
                    mode: 'single',
                    data: @json($mapRoute),
                    trackingPoints: @json($trackingPoints ?? []),
                    mapConfig: @json($mapConfig),
                    isShipmentDelayed: @json($shipment->isDelayed() || $shipment->hasCriticalException()),
                    isShipmentDelivered: @json($shipment->isDelivered()),
                    activeExceptions: @json($activeExceptions),
                    tileButtons: {
                        esri_satellite: 'intMap_btnEsri',
                        google_satellite: 'intMap_btnGoogle',
                        vector: 'intMap_btnVector',
                    },
                });

                Object.entries({
                    esri_satellite: 'intMap_btnEsri',
                    google_satellite: 'intMap_btnGoogle',
                    vector: 'intMap_btnVector',
                }).forEach(([key, btnId]) => {
                    document.getElementById(btnId)?.addEventListener('click', () => window._intTrackingMap?.switchTile(key));
                });

                window.resetInternalTrackingMap = function () {
                    window._intTrackingMap?.fitAll();
                };
            });
        </script>
    @endif
</x-app-layout>
