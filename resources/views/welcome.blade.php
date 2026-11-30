<x-guest-layout :title="__('EcoHorizon Global — Global Multimodal Freight Visibility Platform')">

    <style>
        @keyframes floatSlow {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-6px); }
        }
        @keyframes floatDelayed {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(6px); }
        }
        .animate-float-slow { animation: floatSlow 5s ease-in-out infinite; }
        .animate-float-delayed { animation: floatDelayed 6s ease-in-out infinite; }
    </style>

    <!-- 1. MODERN SPLIT-HERO SECTION -->
    <section class="relative overflow-hidden bg-gradient-to-br from-[#0284C7] via-[#0891B2] to-[#0D9488] text-white pt-12 pb-16 sm:pt-16 sm:pb-20 lg:pt-20 lg:pb-24">
        <div class="absolute inset-0 bg-cover bg-center opacity-35 pointer-events-none"
             style="background-image: url('{{ asset('images/landing-multimodal-bg.jpg') }}');"></div>
        <div class="absolute inset-0 bg-[#0284C7]/55 mix-blend-multiply pointer-events-none"></div>
        <div class="absolute inset-0 opacity-15 bg-[radial-gradient(#ffffff_1px,transparent_1px)] [background-size:24px_24px] pointer-events-none"></div>

        <div class="max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-10 relative z-10">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12 items-center">

                <div class="lg:col-span-7 space-y-5 text-left">
                    <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-white/15 backdrop-blur-md border border-white/25 text-xs font-semibold uppercase tracking-wider text-white">
                        <span class="w-2 h-2 rounded-full bg-emerald-300 animate-pulse"></span>
                        {{ __('GLEC Framework v3.0 & ISO 14083 Verified Platform') }}
                    </div>

                    <h1 class="text-3xl sm:text-4xl lg:text-5xl font-black tracking-tight leading-[1.12] text-white">
                        {{ __('Autonomous Multimodal Visibility.') }}<br>
                        <span class="bg-gradient-to-r from-white via-sky-100 to-emerald-200 bg-clip-text text-transparent">
                            {{ __('Verified Carbon Intelligence.') }}
                        </span>
                    </h1>

                    <p class="text-sm sm:text-base text-sky-50/95 leading-relaxed max-w-xl">
                        {{ __('Unify maritime container vessels, intercontinental air freighters, and overland trucking into one auditable cockpit. Proactively resolve corridor disruptions while accounting for precise Well-to-Wheel (WTW) logistics emissions.') }}
                    </p>

                    <div class="flex flex-wrap items-center gap-3 pt-2">
                        <a href="#track-bar"
                           class="inline-flex items-center gap-2 px-5 py-3 rounded-xl font-bold text-xs sm:text-sm bg-white text-[#0284C7] hover:bg-sky-50 shadow-lg transition-all cursor-pointer">
                            <span>{{ __('Track Consignment Now') }}</span>
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 14l-7 7m0 0l-7-7m7 7V3"/></svg>
                        </a>
                        <a href="{{ route('login') }}"
                           class="inline-flex items-center gap-2 px-5 py-3 rounded-xl font-bold text-xs sm:text-sm bg-white/15 hover:bg-white/25 text-white border border-white/30 backdrop-blur-md transition-all">
                            <span>{{ __('Open Customer Portal') }}</span>
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                        </a>
                    </div>
                </div>

                <!-- Right Column: Visual Frame + Genuine DB-Backed Telemetry Callouts -->
                <div class="lg:col-span-5 relative mt-6 lg:mt-0 flex justify-center">
                    <div class="relative w-full max-w-md aspect-[4/3] rounded-[48px_120px_54px_96px] overflow-hidden border-2 border-white/40 shadow-2xl group bg-[#0891B2] transition-all duration-500">
                        <img src="{{ asset('images/landing-multimodal-bg.jpg') }}"
                             alt="{{ __('Multimodal Freight Operations') }}"
                             class="w-full h-full object-cover opacity-90 group-hover:scale-105 transition-transform duration-700">
                        <div class="absolute inset-0 bg-[#0284C7]/35 mix-blend-multiply pointer-events-none"></div>
                        <div class="absolute inset-0 bg-gradient-to-t from-[#0D9488]/75 via-transparent to-transparent pointer-events-none"></div>
                        <div class="absolute inset-0 flex items-center justify-center pointer-events-none">
                            <span class="w-14 h-14 rounded-full bg-white/25 animate-ping"></span>
                        </div>
                    </div>

                    @php
                        $featured = $liveShipments->first();
                    @endphp
                    <div class="absolute -bottom-4 -left-3 sm:-left-6 z-20 bg-[#0284C7]/95 backdrop-blur-md p-3.5 rounded-2xl border border-white/30 shadow-xl max-w-[235px] text-xs space-y-1 animate-float-slow">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[10px] font-bold uppercase text-sky-100 font-mono tracking-wider">{{ __('Network Registry') }}</span>
                            <span class="px-1.5 py-0.5 rounded-full text-[9px] font-bold bg-white/20 text-white border border-white/30">
                                {{ number_format($stats['active_legs']) }} {{ __('Active Legs') }}
                            </span>
                        </div>
                        <div class="font-extrabold text-white text-xs truncate font-mono">
                            {{ $featured ? $featured->tracking_number : __('GLEC Telemetry Online') }}
                        </div>
                        <div class="text-[10px] text-sky-50 flex items-center justify-between gap-2 font-mono">
                            <span class="truncate">
                                {{ ($featured && $featured->originLocation && $featured->destinationLocation)
                                    ? ($featured->originLocation->city . ' → ' . $featured->destinationLocation->city)
                                    : ($stats['global_hubs'] . ' ' . __('Global Hubs')) }}
                            </span>
                        </div>
                    </div>

                    <div class="absolute -top-4 -right-3 sm:-right-4 z-20 bg-[#0D9488]/95 backdrop-blur-md p-3 rounded-2xl border border-white/30 shadow-xl text-xs space-y-0.5 animate-float-delayed">
                        <div class="flex items-center gap-1.5 text-white font-bold text-[11px]">
                            <span class="w-2 h-2 rounded-full bg-emerald-300"></span>
                            <span>{{ number_format($stats['total_shipments']) }} {{ __('Monitored Shipments') }}</span>
                        </div>
                        <div class="text-[10px] text-teal-50 font-mono">{{ __('GLEC ISO 14083 Verified') }}</div>
                    </div>
                </div>

            </div>
        </div>
    </section>

    <!-- 2. STREAMLINED FLOATING TRACKING BAR -->
    <div id="track-bar" class="-mt-7 sm:-mt-8 relative z-30 max-w-4xl mx-auto px-4 sm:px-6 lg:px-10">
        <div class="bg-white p-3 sm:p-4 rounded-3xl border border-slate-200/90 shadow-xl shadow-slate-200/50">
            <form action="{{ route('track.search') }}" method="GET" class="relative flex items-center">
                <div class="relative w-full shadow-inner rounded-2xl">
                    <input id="tracking-search-input" type="text" name="tracking_number" required
                           value="{{ old('tracking_number', session('track_query', '')) }}"
                           placeholder="{{ __('Tracking #, item name, or HS code (e.g. :sample)...', ['sample' => $sampleTrackingNumber]) }}"
                           class="w-full pl-5 pr-36 py-3.5 rounded-2xl bg-slate-50 text-slate-900 placeholder-slate-400 text-xs sm:text-sm font-mono font-semibold focus:outline-none focus:ring-4 focus:ring-brand-sky/40 focus:bg-white uppercase placeholder:normal-case transition-all border border-slate-200">
                    <button type="submit"
                            class="absolute right-1.5 top-1.5 bottom-1.5 px-6 rounded-xl font-bold text-xs bg-gradient-to-r from-brand-sky to-brand-teal text-white hover:opacity-95 shadow-md transition-all flex items-center gap-2 cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                        <span>{{ __('Track') }}</span>
                    </button>
                </div>
            </form>

            @if(session('track_matches') && is_array(session('track_matches')))
                <div class="mt-3 pt-3 border-t border-slate-100 space-y-2">
                    <div class="flex items-center justify-between text-xs">
                        <span class="font-bold text-slate-800">
                            {{ __('Matching Consignments Found') }} ({{ count(session('track_matches')) }})
                        </span>
                        <span class="text-[11px] text-slate-500">
                            {{ __('Select a shipment to view tracking details') }}
                        </span>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                        @foreach(session('track_matches') as $match)
                            <a href="{{ route('track.show', $match['tracking_number']) }}"
                               class="p-3 rounded-2xl border border-slate-200 hover:border-brand-sky bg-slate-50/70 hover:bg-sky-50/60 transition-all space-y-1.5 group">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-mono font-bold text-xs text-slate-900 group-hover:text-brand-sky">{{ $match['tracking_number'] }}</span>
                                    <x-status-badge :status="$match['current_status']" />
                                </div>
                                <div class="text-[11px] text-slate-600 truncate">
                                    {{ $match['origin'] }} &rarr; {{ $match['destination'] }} &bull; {{ $match['cargo_description'] }}
                                </div>
                                @if(!empty($match['matched_items']))
                                    <div class="flex flex-wrap gap-1">
                                        @foreach(array_slice($match['matched_items'], 0, 2) as $mi)
                                            <span class="px-2 py-0.5 rounded bg-white border border-sky-200 text-[10px] font-medium text-sky-900">
                                                {{ $mi['description'] }}@if(!empty($mi['hs_code'])) <span class="font-mono text-slate-500">({{ $mi['hs_code'] }})</span>@endif
                                            </span>
                                        @endforeach
                                    </div>
                                @endif
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </div>

    <!-- 3. BENTO MAIN SECTION: DB-DRIVEN CARBON CALCULATOR + MODES / SLA CAROUSEL -->
    <section id="multimodal" class="py-12 sm:py-16 max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-10"
             x-data="{
                currentSlide: 0,
                mode: 'maritime',
                weightKg: 15000,
                distance: 2800,
                factors: {
                    maritime: {{ $modeStats['sea']['default_factor'] ?: 15.2 }},
                    road: {{ $modeStats['land']['default_factor'] ?: 62.4 }},
                    air: {{ $modeStats['air']['default_factor'] ?: 512.0 }}
                },
                get currentFactor() {
                    return this.factors[this.mode] || this.factors.maritime;
                },
                get weightTonnes() {
                    return this.weightKg / 1000;
                },
                get co2eKg() {
                    return Math.round((this.weightTonnes * this.distance * this.currentFactor) / 1000);
                },
                get airBenchmarkKg() {
                    return Math.round((this.weightTonnes * this.distance * this.factors.air) / 1000);
                },
                get savingsPercent() {
                    if (this.mode === 'air' || this.airBenchmarkKg <= 0) return 0;
                    return Math.round(((this.airBenchmarkKg - this.co2eKg) / this.airBenchmarkKg) * 100);
                },
                get treesSaved() {
                    if (this.mode === 'air' || this.airBenchmarkKg <= 0) return 0;
                    return Math.round((this.airBenchmarkKg - this.co2eKg) / 21.77);
                }
             }"
             x-on:switch-to-modes.window="currentSlide = 0"
             x-on:switch-to-sla.window="currentSlide = 1">

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">

            <!-- LEFT COLUMN: Interactive DB-Backed Carbon Calculator -->
            <div id="sustainability" class="lg:col-span-5 space-y-5">
                <div class="bg-gradient-to-br from-[#0284C7] via-[#0891B2] to-[#0D9488] text-white rounded-3xl p-6 border border-white/20 shadow-xl relative overflow-hidden space-y-4">
                    <div class="flex items-center justify-between pb-3 border-b border-white/20">
                        <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider bg-white/15 text-white border border-white/30 font-mono">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-300 animate-ping"></span>
                            {{ __('Sustainability Accounting Core') }}
                        </div>
                        <span class="text-[10px] font-mono font-bold text-white bg-white/15 px-2 py-0.5 rounded border border-white/25">
                            ISO 14083
                        </span>
                    </div>

                    <div>
                        <h2 class="text-xl sm:text-2xl font-black tracking-tight text-white">
                            {{ __('Instant Multimodal Carbon Calculator') }}
                        </h2>
                        <p class="text-xs text-sky-50/90 mt-1 leading-relaxed">
                            {{ __('Interactive GLEC Framework v3.0 & ISO 14083 Emissions Engine') }}
                        </p>
                    </div>

                    <div class="space-y-1">
                        <label class="text-[10px] font-bold uppercase tracking-wider text-sky-100 font-mono">{{ __('Select Transport Mode') }}</label>
                        <div class="grid grid-cols-3 gap-1.5 p-1 bg-white/15 rounded-2xl border border-white/25">
                            <button type="button" @click="mode = 'maritime'"
                                    :class="mode === 'maritime' ? 'bg-white text-[#0284C7] shadow-md' : 'text-white/85 hover:text-white hover:bg-white/10'"
                                    class="py-1.5 px-2 rounded-xl text-xs font-bold transition-all flex items-center justify-center gap-1 cursor-pointer">
                                <span>{{ __('Sea') }}</span>
                            </button>
                            <button type="button" @click="mode = 'road'"
                                    :class="mode === 'road' ? 'bg-white text-[#0D9488] shadow-md' : 'text-white/85 hover:text-white hover:bg-white/10'"
                                    class="py-1.5 px-2 rounded-xl text-xs font-bold transition-all flex items-center justify-center gap-1 cursor-pointer">
                                <span>{{ __('Overland Truck') }}</span>
                            </button>
                            <button type="button" @click="mode = 'air'"
                                    :class="mode === 'air' ? 'bg-white text-[#0891B2] shadow-md' : 'text-white/85 hover:text-white hover:bg-white/10'"
                                    class="py-1.5 px-2 rounded-xl text-xs font-bold transition-all flex items-center justify-center gap-1 cursor-pointer">
                                <span>{{ __('Air') }}</span>
                            </button>
                        </div>
                    </div>

                    <div class="space-y-1">
                        <div class="flex justify-between items-center text-xs font-mono">
                            <span class="text-sky-50 font-semibold">{{ __('Cargo Weight (kg)') }}</span>
                            <span class="text-white font-bold" x-text='weightKg.toLocaleString() + " kg (" + (weightKg / 1000).toFixed(1) + " t)"'>15,000 kg (15.0 t)</span>
                        </div>
                        <input type="range" min="500" max="50000" step="500" x-model.number="weightKg"
                               class="w-full h-1.5 bg-white/25 rounded-lg appearance-none cursor-pointer accent-white">
                    </div>

                    <div class="space-y-1">
                        <div class="flex justify-between items-center text-xs font-mono">
                            <span class="text-sky-50 font-semibold">{{ __('Transit Distance (km)') }}</span>
                            <span class="text-white font-bold" x-text="distance.toLocaleString() + ' km'">2,800 km</span>
                        </div>
                        <input type="range" min="100" max="15000" step="100" x-model.number="distance"
                               class="w-full h-1.5 bg-white/25 rounded-lg appearance-none cursor-pointer accent-white">
                    </div>

                    <div class="bg-white/15 backdrop-blur-xs p-4 rounded-2xl border border-white/25 space-y-3">
                        <div class="flex items-center justify-between">
                            <div>
                                <span class="text-[10px] uppercase font-bold text-sky-100 font-mono">{{ __('Live Estimated Footprint') }}</span>
                                <div class="text-2xl font-black font-mono text-white tracking-tight"
                                     x-text="co2eKg.toLocaleString() + ' kg CO₂e'">
                                </div>
                            </div>
                            <div class="text-right">
                                <span class="text-[10px] uppercase font-bold text-sky-100 font-mono">{{ __('Savings vs Air Freight') }}</span>
                                <div class="text-lg font-black font-mono text-emerald-200"
                                     x-text='mode === "air" ? @json(__("0% Benchmark")) : "-" + savingsPercent + "% CO₂e"'>
                                </div>
                            </div>
                        </div>

                        <div class="pt-2 border-t border-white/20 flex items-center justify-between text-[11px] font-mono text-sky-50">
                            <span>{{ __('Active Factor') }}: <strong class="text-white" x-text="currentFactor + ' g/t-km'"></strong></span>
                            <span class="text-emerald-200 font-bold" x-text='mode === "air" ? "0" : "~" + treesSaved.toLocaleString() + " " + @json(__("Trees / Year"))'></span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- RIGHT COLUMN: Carousel Modes (DB Factors) vs Service Levels -->
            <div class="lg:col-span-7 space-y-6">
                <div class="flex items-center justify-between bg-white p-4 rounded-3xl border border-slate-200 shadow-2xs">
                    <div>
                        <div class="text-[10px] font-bold uppercase tracking-wider text-teal-600 font-mono">
                            <span x-text='currentSlide === 0 ? @json(__("Active Corridors")) : @json(__("Contractual Handover"))'>{{ __('Active Corridors') }}</span>
                        </div>
                        <h3 class="text-base sm:text-lg font-black text-slate-900"
                            x-text='currentSlide === 0 ? @json(__("Multimodal Transport Infrastructure")) : @json(__("Delivery Service Levels & Handover Rules"))'>
                            {{ __('Multimodal Transport Infrastructure') }}
                        </h3>
                    </div>

                    <div class="flex items-center gap-2">
                        <div class="flex items-center gap-1.5 mr-2">
                            <button type="button" @click="currentSlide = 0"
                                    :class="currentSlide === 0 ? 'w-5 bg-teal-600' : 'w-2 bg-slate-200'"
                                    class="h-2 rounded-full transition-all cursor-pointer" aria-label="{{ __('Transport Modes') }}"></button>
                            <button type="button" @click="currentSlide = 1"
                                    :class="currentSlide === 1 ? 'w-5 bg-teal-600' : 'w-2 bg-slate-200'"
                                    class="h-2 rounded-full transition-all cursor-pointer" aria-label="{{ __('Service Levels') }}"></button>
                        </div>

                        <button type="button" @click="currentSlide = currentSlide === 0 ? 1 : 0"
                                class="p-2 rounded-xl border border-slate-200 bg-slate-50 hover:bg-white hover:border-teal-300 text-slate-700 transition-all cursor-pointer"
                                aria-label="{{ __('Previous Mode') }}">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                        </button>
                        <button type="button" @click="currentSlide = currentSlide === 0 ? 1 : 0"
                                class="p-2 rounded-xl border border-slate-200 bg-slate-50 hover:bg-white hover:border-teal-300 text-slate-700 transition-all cursor-pointer"
                                aria-label="{{ __('Next Mode') }}">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                        </button>
                    </div>
                </div>

                <!-- SLIDE 0: 3 Dynamic Transport Mode Cards Powered by DB Stats -->
                <div x-show="currentSlide === 0" x-transition class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    @php
                        $modeCards = [
                            [
                                'key' => 'sea',
                                'badge' => __('Deep-Sea Container Shipping'),
                                'title' => __('Maritime Sea Freight'),
                                'desc' => __('Ultra Large Container Vessels (ULCV) and regional feeder lines. Lowest carbon footprint per tonne-kilometer with port berthing tracking.'),
                                'border' => 'border-sky-500/30 hover:border-sky-400 shadow-sky-950/20',
                                'pillBg' => 'bg-sky-500/20 text-sky-300 border-sky-500/40',
                                'dot' => 'bg-sky-400',
                                'hoverTitle' => 'group-hover:text-sky-300',
                                'accentText' => 'text-sky-400',
                            ],
                            [
                                'key' => 'land',
                                'badge' => __('First & Final Mile Logistics'),
                                'title' => __('Overland Road Freight'),
                                'desc' => __('First-mile pickup and final-mile warehouse delivery. Heavy Euro-6 articulated trucks and feeder fleets connecting industrial manufacturing clusters.'),
                                'border' => 'border-emerald-500/30 hover:border-emerald-400 shadow-emerald-950/20',
                                'pillBg' => 'bg-emerald-500/20 text-emerald-300 border-emerald-500/40',
                                'dot' => 'bg-emerald-400',
                                'hoverTitle' => 'group-hover:text-emerald-300',
                                'accentText' => 'text-emerald-400',
                            ],
                            [
                                'key' => 'air',
                                'badge' => __('Express High-Value Transit'),
                                'title' => __('Intercontinental Air Cargo'),
                                'desc' => __('Dedicated wide-body freighters and belly cargo for urgent electronics and medical devices. High velocity paired with rigorous carbon accounting.'),
                                'border' => 'border-indigo-500/30 hover:border-indigo-400 shadow-indigo-950/20',
                                'pillBg' => 'bg-indigo-500/20 text-indigo-300 border-indigo-500/40',
                                'dot' => 'bg-indigo-400',
                                'hoverTitle' => 'group-hover:text-indigo-300',
                                'accentText' => 'text-indigo-400',
                            ],
                        ];
                    @endphp

                    @foreach($modeCards as $mc)
                        @php $ms = $modeStats[$mc['key']] ?? ['min_factor' => 0, 'max_factor' => 0, 'leg_count' => 0, 'source_reference' => 'GLEC Framework v3.0']; @endphp
                        <div class="bg-gradient-to-br from-[#0284C7] via-[#0891B2] to-[#0D9488] rounded-3xl p-5 border border-white/25 shadow-xl text-white flex flex-col justify-between group hover:scale-[1.02] transition-all duration-300">
                            <div class="space-y-3">
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[9px] font-bold uppercase tracking-wider border border-white/30 bg-white/15 text-white font-mono">
                                    <span class="w-1.5 h-1.5 rounded-full bg-white"></span>
                                    {{ $mc['badge'] }}
                                </span>
                                <h4 class="text-base font-extrabold text-white transition-colors">{{ $mc['title'] }}</h4>
                                <p class="text-xs text-sky-50/90 leading-relaxed line-clamp-3">{{ $mc['desc'] }}</p>
                                <div class="text-[10px] text-white/95 font-mono bg-white/15 p-2 rounded-xl border border-white/20 truncate">
                                    {{ number_format($ms['leg_count']) }} {{ __('Registered Legs') }}
                                </div>
                            </div>
                            <div class="mt-4 pt-3 border-t border-white/20 flex items-center justify-between text-[11px] font-mono">
                                <span class="text-sky-100">{{ __('GLEC Intensity:') }}</span>
                                <span class="font-extrabold text-white">{{ $ms['min_factor'] }} - {{ $ms['max_factor'] }} g/t-km</span>
                            </div>
                        </div>
                    @endforeach
                </div>

                <!-- SLIDE 1: 3 Delivery Service Levels Cards -->
                <div x-show="currentSlide === 1" x-transition class="grid grid-cols-1 sm:grid-cols-3 gap-4" style="display: none;">
                    @foreach($serviceLevels as $sl)
                        @php
                            $scopeText = match($sl->code) {
                                'DOOR_TO_PORT' => __('Origin Pickup → Destination Terminal Handover'),
                                'PORT_TO_PORT' => __('Origin Port Intake → Destination Terminal Release'),
                                'B2B' => __('Origin Pickup → Consignee Warehouse Dock Verification'),
                                default => __('Terminal to Terminal Transit')
                            };
                            $shortDesc = match($sl->code) {
                                'DOOR_TO_PORT' => __('Collection from shipper facility and carriage to destination seaport, airport, or customs terminal.'),
                                'PORT_TO_PORT' => __('Direct terminal-to-terminal transport between origin and destination discharge facilities.'),
                                'B2B' => __('Commercial cargo delivered directly to enterprise distribution centers with receiving dock receipt verification.'),
                                default => __($sl->description)
                            };
                        @endphp
                        <div class="bg-white p-5 rounded-3xl border border-teal-500/20 hover:border-teal-400/50 shadow-2xs hover:shadow-lg transition-all duration-300 flex flex-col justify-between group">
                            <div class="space-y-3">
                                <div class="flex items-center justify-between">
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider bg-teal-50 text-teal-800 border border-teal-200 font-mono">
                                        <span class="w-1.5 h-1.5 rounded-full bg-teal-500"></span>
                                        {{ $sl->code }}
                                    </span>
                                    <span class="text-[10px] font-semibold text-slate-400 font-mono bg-slate-100 px-2 py-0.5 rounded-full">
                                        {{ $sl->requires_recipient_delivery ? __('Mandatory POD') : __('Terminal Release') }}
                                    </span>
                                </div>
                                <h4 class="text-base font-bold text-slate-900 group-hover:text-teal-700 transition-colors">{{ __($sl->name) }}</h4>
                                <p class="text-xs text-slate-600 leading-relaxed line-clamp-3">{{ $shortDesc }}</p>
                            </div>
                            <div class="mt-4 pt-3 border-t border-slate-100">
                                <div class="flex items-center gap-1.5 text-[10px] font-medium text-teal-800 bg-teal-50/70 p-2 rounded-xl border border-teal-100">
                                    <svg class="w-3.5 h-3.5 text-teal-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"/></svg>
                                    <span class="truncate">{{ $scopeText }}</span>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                <!-- EcoHorizon Platform Identity Card -->
                <div class="bg-white p-5 sm:p-6 rounded-3xl border border-slate-200/90 shadow-2xs space-y-3.5">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-2.5">
                            <x-logo class="h-7 w-auto" />
                        </div>
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider bg-teal-50 text-teal-800 border border-teal-200 font-mono">
                            <span class="w-1.5 h-1.5 rounded-full bg-teal-500"></span>
                            {{ __('Enterprise Multimodal Cockpit') }}
                        </span>
                    </div>

                    <p class="text-xs text-slate-600 leading-relaxed">
                        {{ __('Global Multimodal Cargo Visibility Platform designed to track maritime, overland, and air freight across international corridors. Unifying real-time transport leg status, delivery service levels, exception handling, and auditable carbon accounting.') }}
                    </p>

                    <div class="pt-2 border-t border-slate-100 flex flex-wrap items-center justify-between gap-2 text-[11px] font-semibold text-teal-800 bg-teal-50/70 p-3 rounded-2xl border border-teal-100/80">
                        <span>{{ __('Slogan: Track Every Consignment. Step Into a Sustainable Future.') }}</span>
                        <span class="font-mono text-slate-600">{{ number_format($stats['total_distance_km']) }} km &bull; {{ number_format($stats['total_co2e_kg'] / 1000, 1) }} t CO₂e</span>
                    </div>
                </div>

            </div>
        </div>
    </section>

</x-guest-layout>
