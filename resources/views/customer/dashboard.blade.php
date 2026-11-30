<x-app-layout :title="__('My Freight Radar — EcoHorizon Global')">
    <x-slot:header>
        {{ __('My Freight Radar') }}
    </x-slot:header>

    <div class="space-y-6">

        <!-- 1. Customer Header -->
        <div class="bg-gradient-to-br from-[#0284C7] via-[#0891B2] to-[#0D9488] text-white p-6 rounded-2xl border border-white/15 shadow-lg flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div>
                <div class="inline-flex items-center gap-2 px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-white/15 text-white border border-white/30 font-mono mb-2">
                    {{ __('CLIENT RADAR') }} • {{ __('Client Visibility Portal') }}
                </div>
                <h2 class="text-2xl font-extrabold tracking-tight text-white">{{ __('My Freight Radar') }}</h2>
                <p class="text-xs sm:text-sm text-sky-50/90 mt-1">
                    {{ __('Live telemetry, real corridor routes, milestone notifications, and verified carbon accounting for your cargo.') }}
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2.5">
                <a href="{{ route('tracking.index') }}" class="px-4 py-2.5 rounded-xl text-xs font-bold bg-white/15 hover:bg-white/25 text-white border border-white/25 transition-all">
                    {{ __('Track My Cargo') }}
                </a>
                <a href="{{ route('customer.reports.index') }}" class="px-4 py-2.5 rounded-xl text-xs font-bold bg-white hover:bg-teal-50 text-[#0D9488] shadow-sm transition-all">
                    {{ __('My ESG Statement') }}
                </a>
            </div>
        </div>

        <!-- 2. Customer Personal KPI Strip -->
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
            <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-2xs">
                <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">{{ __('Shipments Tracked') }}</div>
                <div class="text-2xl font-black text-slate-900 font-mono mt-1">{{ $stats['total'] }}</div>
                <div class="text-[11px] text-slate-500 mt-0.5">{{ $stats['in_transit'] }} {{ __('Total Active') }}</div>
            </div>
            <div class="bg-white p-5 rounded-2xl border border-emerald-200 bg-emerald-50/20 shadow-2xs">
                <div class="text-[10px] font-bold uppercase tracking-wider text-emerald-800">{{ __('Delivered') }}</div>
                <div class="text-2xl font-black text-emerald-600 font-mono mt-1">{{ $stats['delivered'] }}</div>
                <div class="text-[11px] text-emerald-700 mt-0.5">{{ __('Verified Carrier Handover') }}</div>
            </div>
            <div class="bg-white p-5 rounded-2xl border border-amber-200 bg-amber-50/20 shadow-2xs">
                <div class="text-[10px] font-bold uppercase tracking-wider text-amber-800">{{ __('Alerts & Delays') }}</div>
                <div class="text-2xl font-black text-amber-600 font-mono mt-1">{{ $stats['delayed_or_exception'] }}</div>
                <div class="text-[11px] text-amber-700 mt-0.5">{{ __('Live Telemetry') }}</div>
            </div>
            <div class="bg-white p-5 rounded-2xl border border-teal-200 bg-teal-50/20 shadow-2xs">
                <div class="text-[10px] font-bold uppercase tracking-wider text-teal-800">{{ __('My Net CO₂e') }}</div>
                <div class="text-2xl font-black text-teal-700 font-mono mt-1">{{ number_format($stats['total_co2e_kg'], 1) }} <span class="text-xs font-normal">kg</span></div>
                <div class="text-[11px] text-teal-700 mt-0.5">{{ number_format($stats['total_distance_km']) }} km</div>
            </div>
        </div>

        <!-- 3. 2-Column Layout: My Freight Map (8/12) + My Active Dispatches & Notifications (4/12) -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-stretch">

            <div class="lg:col-span-8 bg-white rounded-2xl border border-slate-200 shadow-2xs overflow-hidden flex flex-col">
                <div class="p-4 border-b border-slate-100 space-y-2.5">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h3 class="text-sm font-bold text-slate-900">{{ __('My Cargo Corridors & Live Waypoints') }}</h3>
                        <button type="button" onclick="window._custMap?.fitAll()" class="cursor-pointer px-2.5 py-1 rounded-lg text-xs font-semibold bg-brand-sky text-white hover:bg-sky-700">{{ __('Fit My Routes') }}</button>
                    </div>
                    <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                        <span class="text-slate-500">{{ __('Routes assigned exclusively to your enterprise account') }}</span>
                        <div class="inline-flex items-center gap-1 p-1 bg-slate-100 rounded-xl">
                            @foreach([
                                'all' => ['label' => __('All'), 'count' => $mapFilterCounts['all']],
                                'in_transit' => ['label' => __('In Transit'), 'count' => $mapFilterCounts['in_transit']],
                                'delivered' => ['label' => __('Delivered'), 'count' => $mapFilterCounts['delivered']],
                                'delayed' => ['label' => __('Delayed'), 'count' => $mapFilterCounts['delayed']],
                            ] as $fKey => $fMeta)
                                <button type="button"
                                        id="custFilterBtn_{{ $fKey }}"
                                        onclick="setCustomerMapFilter('{{ $fKey }}')"
                                        class="cust-filter-pill cursor-pointer px-2.5 py-1 rounded-lg text-[11px] font-bold transition-all {{ $fKey === 'all' ? 'bg-brand-sky text-white shadow-2xs' : 'text-slate-600 hover:text-slate-900' }}">
                                    {{ $fMeta['label'] }} ({{ $fMeta['count'] }})
                                </button>
                            @endforeach
                        </div>
                    </div>
                </div>

                <x-corridor-map mapId="customerDashboardMap" heightClass="h-[580px]" prefix="custMap" />
            </div>

            <div class="lg:col-span-4 bg-white rounded-2xl border border-slate-200 shadow-2xs flex flex-col h-[690px]">
                <div class="p-4 border-b border-slate-100">
                    <h3 class="text-sm font-bold text-slate-900">{{ __('My Active Cargo & Notifications') }}</h3>
                    <p class="text-[11px] text-slate-500">{{ __('Handling requirements, active delays, and updates') }}</p>
                </div>

                <div class="flex-1 overflow-y-auto p-4 space-y-4">
                    <div class="space-y-2.5">
                        @forelse($activeCustomerShipments as $acs)
                            <div class="p-3 rounded-xl border border-slate-200 bg-slate-50/70 space-y-2">
                                <div class="flex items-center justify-between gap-2">
                                    <a href="{{ route('shipments.show', $acs->id) }}" class="font-mono text-xs font-extrabold text-brand-sky hover:underline">{{ $acs->tracking_number }}</a>
                                    <x-status-badge :status="$acs->current_status" />
                                </div>
                                <div class="text-[11px] text-slate-700 font-medium">
                                    {{ $acs->originLocation?->city }} &rarr; {{ $acs->destinationLocation?->city }}
                                </div>
                                @if($acs->activeExceptions->isNotEmpty())
                                    <div class="p-2 rounded-lg bg-red-50 border border-red-200 text-[11px] text-red-800">
                                        <strong>⚠️ {{ __($acs->activeExceptions->first()->humanCategoryLabel()) }}:</strong>
                                        {{ $acs->activeExceptions->first()->description }}
                                    </div>
                                @endif
                                @if($acs->special_instructions)
                                    <x-handling-precautions :instructions="$acs->special_instructions" :compact="true" />
                                @endif
                            </div>
                        @empty
                            <div class="text-xs text-slate-400 text-center py-4">{{ __('No active shipments in transit.') }}</div>
                        @endforelse
                    </div>

                    <div class="pt-3 border-t border-slate-100 space-y-2">
                        <div class="flex items-center justify-between">
                            <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">{{ __('Recent Notifications') }}</div>
                            @if(($headerUnreadCount ?? 0) > 0)
                                <form action="{{ route('notifications.read-all') }}" method="POST">
                                    @csrf
                                    <button type="submit" class="text-[10px] font-semibold text-brand-sky hover:underline cursor-pointer">
                                        {{ __('Mark all as read') }}
                                    </button>
                                </form>
                            @endif
                        </div>
                        @forelse($customerNotifications as $cn)
                            @if($cn instanceof \App\Models\Notification)
                                <form action="{{ route('notifications.read', $cn->id) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="w-full text-left p-2.5 rounded-xl border {{ $cn->is_read ? 'border-slate-100 bg-slate-50/60 opacity-80' : 'border-sky-200 bg-sky-50/50' }} hover:border-brand-sky/60 transition-colors text-xs cursor-pointer">
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="font-bold text-slate-800">{{ $cn->title }}</span>
                                            @if(!$cn->is_read)
                                                <span class="w-2 h-2 rounded-full bg-brand-sky shrink-0"></span>
                                            @endif
                                        </div>
                                        <div class="text-[11px] text-slate-600 mt-0.5">{{ $cn->message }}</div>
                                        @if($cn->created_at)
                                            <div class="text-[10px] font-mono text-slate-400 mt-1">{{ $cn->created_at->copy()->setTimezone('UTC')->format('Y-m-d H:i') }} UTC</div>
                                        @endif
                                    </button>
                                </form>
                            @else
                                <a href="{{ !empty($cn->shipment?->id) ? route('shipments.show', $cn->shipment->id) : route('tracking.index') }}"
                                   class="block p-2.5 rounded-xl border border-slate-100 bg-slate-50/60 hover:border-brand-sky/60 transition-colors text-xs">
                                    <div class="font-bold text-slate-800">{{ $cn->title }}</div>
                                    <div class="text-[11px] text-slate-600 mt-0.5">{{ $cn->message }}</div>
                                    @if($cn->created_at)
                                        <div class="text-[10px] font-mono text-slate-400 mt-1">{{ $cn->created_at->copy()->setTimezone('UTC')->format('Y-m-d H:i') }} UTC</div>
                                    @endif
                                </a>
                            @endif
                        @empty
                            <div class="text-xs text-slate-400">{{ __('No notifications recorded.') }}</div>
                        @endforelse
                    </div>
                </div>
            </div>

        </div>

        <!-- 4. My Shipments List -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-2xs overflow-hidden">
            <div class="p-4 border-b border-slate-100 space-y-3">
                <div class="flex items-center justify-between gap-3">
                    <h3 class="text-sm font-bold text-slate-900">{{ __('My Shipments') }}</h3>
                    <a href="{{ route('shipments.index') }}" class="text-xs font-bold text-brand-sky hover:underline">
                        {{ __('Open Full Registry') }} &rarr;
                    </a>
                </div>
                <x-shipment-filter-bar
                    :action="route('customer.dashboard')"
                    :serviceLevels="$serviceLevels"
                    :carriers="$carriers"
                    :locations="$locations"
                    :showServiceLevel="true"
                />
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-slate-50 text-[10px] font-bold uppercase tracking-wider text-slate-500 border-b border-slate-200">
                            <th class="py-3 px-4">{{ __('Tracking Number') }}</th>
                            <th class="py-3 px-4">{{ __('Cargo Description') }}</th>
                            <th class="py-3 px-4">{{ __('Route') }}</th>
                            <th class="py-3 px-4">{{ __('Status') }}</th>
                            <th class="py-3 px-4">{{ __('Target ETA (UTC)') }}</th>
                            <th class="py-3 px-4 text-right">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($shipments as $s)
                            <tr class="hover:bg-slate-50">
                                <td class="py-3 px-4 font-mono font-bold text-brand-sky">{{ $s->tracking_number }}</td>
                                <td class="py-3 px-4 text-slate-800">
                                    {{ $s->cargo_description }}
                                    @if($s->special_instructions)
                                        <x-handling-precautions :instructions="$s->special_instructions" :compact="true" class="mt-1" />
                                    @endif
                                </td>
                                <td class="py-3 px-4 text-slate-600">{{ $s->originLocation?->city }} &rarr; {{ $s->destinationLocation?->city }}</td>
                                <td class="py-3 px-4"><x-status-badge :status="$s->current_status" /></td>
                                <td class="py-3 px-4 font-mono text-[11px] text-slate-500">{{ $s->eta ? $s->eta->copy()->setTimezone('UTC')->format('Y-m-d H:i') . ' UTC' : __('TBD') }}</td>
                                <td class="py-3 px-4 text-right">
                                    <a href="{{ route('shipments.show', $s->id) }}" class="px-2.5 py-1 rounded bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-[11px]">{{ __('Details') }}</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="py-8 text-center text-slate-400">{{ __('No shipments found.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($shipments->hasPages())
                <div class="px-6 py-3 border-t border-slate-200">{{ $shipments->links() }}</div>
            @endif
        </div>

    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            if (window.EcoHorizonMap) {
                window._custMap = window.EcoHorizonMap.init({
                    elementId: 'customerDashboardMap',
                    mode: 'fleet',
                    data: @json($mapShipments),
                    mapConfig: @json($mapConfig),
                    detailUrlTemplate: "{{ url('/tracking') }}/__NUMBER__",
                    tileButtons: {
                        esri_satellite: 'custMap_btnEsri',
                        google_satellite: 'custMap_btnGoogle',
                        vector: 'custMap_btnVector',
                    },
                });

                Object.entries({
                    esri_satellite: 'custMap_btnEsri',
                    google_satellite: 'custMap_btnGoogle',
                    vector: 'custMap_btnVector',
                }).forEach(([key, btnId]) => {
                    document.getElementById(btnId)?.addEventListener('click', () => window._custMap?.switchTile(key));
                });
            }
        });

        window.setCustomerMapFilter = function (filterKey) {
            window._custMap?.setFilter(filterKey);
            document.querySelectorAll('.cust-filter-pill').forEach((btn) => {
                const active = btn.id === 'custFilterBtn_' + filterKey;
                btn.className = active
                    ? 'cust-filter-pill cursor-pointer px-2.5 py-1 rounded-lg text-[11px] font-bold transition-all bg-brand-sky text-white shadow-2xs'
                    : 'cust-filter-pill cursor-pointer px-2.5 py-1 rounded-lg text-[11px] font-bold transition-all text-slate-600 hover:text-slate-900';
            });
        };
    </script>
</x-app-layout>
