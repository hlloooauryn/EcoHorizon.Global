<x-app-layout :title="__('Admin Control Tower — EcoHorizon Global')">
    <x-slot:header>
        {{ __('Control Tower') }}
    </x-slot:header>

    <div class="space-y-6">

        <!-- 1. Administrator Control Tower Header & Governance Links -->
        <div class="bg-gradient-to-br from-[#0284C7] via-[#0891B2] to-[#0D9488] text-white p-6 rounded-2xl border border-white/15 shadow-lg">
            <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                <div>
                    <div class="inline-flex items-center gap-2 px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-white/15 text-white border border-white/30 font-mono mb-2">
                        {{ __('ADMIN CONTROL TOWER') }}
                    </div>
                    <h2 class="text-2xl font-extrabold tracking-tight text-white">{{ __('System Executive Overview') }}</h2>
                    <p class="text-xs sm:text-sm text-sky-50/90 mt-1">
                        {{ __('Global network visibility, master data governance, carrier SLA monitoring, and verified GLEC carbon accounting.') }}
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('admin.users.index') }}" class="px-3 py-2 rounded-xl text-xs font-bold bg-white/15 hover:bg-white/25 text-white border border-white/25 transition-all">
                        {{ __('Users') }} ({{ number_format($stats['total_users']) }})
                    </a>
                    <a href="{{ route('admin.carriers.index') }}" class="px-3 py-2 rounded-xl text-xs font-bold bg-white/15 hover:bg-white/25 text-white border border-white/25 transition-all">
                        {{ __('Carriers') }} ({{ number_format($stats['total_carriers']) }})
                    </a>
                    <a href="{{ route('admin.locations.index') }}" class="px-3 py-2 rounded-xl text-xs font-bold bg-white/15 hover:bg-white/25 text-white border border-white/25 transition-all">
                        {{ __('Locations') }} ({{ number_format($stats['total_locations']) }})
                    </a>
                    <a href="{{ route('admin.delay-thresholds.edit') }}" class="px-3 py-2 rounded-xl text-xs font-bold bg-white/15 hover:bg-white/25 text-white border border-white/25 transition-all">
                        {{ __('Delay Thresholds') }}
                    </a>
                    <a href="{{ route('admin.audit-logs.index') }}" class="px-3 py-2 rounded-xl text-xs font-bold bg-white hover:bg-sky-50 text-[#0284C7] shadow-sm transition-all">
                        {{ __('Audit Trail Logs') }}
                    </a>
                </div>
            </div>
        </div>

        <!-- 2. Executive KPI Row -->
        <div class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-6 gap-4">
            <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-2xs">
                <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">{{ __('Total Shipments') }}</div>
                <div class="text-2xl font-black text-slate-900 font-mono mt-1">{{ number_format($stats['total_shipments']) }}</div>
                <div class="text-[11px] text-slate-500 mt-0.5">{{ $stats['delivered'] }} {{ __('Delivered') }}</div>
            </div>
            <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-2xs">
                <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">{{ __('In Transit') }}</div>
                <div class="text-2xl font-black text-brand-sky font-mono mt-1">{{ number_format($stats['in_transit']) }}</div>
                <div class="text-[11px] text-slate-500 mt-0.5">{{ __('Active legs moving') }}</div>
            </div>
            <div class="bg-white p-4 rounded-2xl border border-amber-200 bg-amber-50/20 shadow-2xs">
                <div class="text-[10px] font-bold uppercase tracking-wider text-amber-700">{{ __('Delayed') }}</div>
                <div class="text-2xl font-black text-amber-600 font-mono mt-1">{{ number_format($stats['delayed']) }}</div>
                <div class="text-[11px] text-amber-700 mt-0.5">{{ __('Schedule deviations') }}</div>
            </div>
            <div class="bg-white p-4 rounded-2xl border border-red-200 bg-red-50/20 shadow-2xs">
                <div class="text-[10px] font-bold uppercase tracking-wider text-red-700">{{ __('Open Exceptions') }}</div>
                <div class="text-2xl font-black text-red-600 font-mono mt-1">{{ number_format($stats['open_exceptions']) }}</div>
                <div class="text-[11px] text-red-700 mt-0.5">{{ __('Unresolved incidents') }}</div>
            </div>
            <div class="bg-white p-4 rounded-2xl border border-emerald-200 bg-emerald-50/20 shadow-2xs">
                <div class="text-[10px] font-bold uppercase tracking-wider text-emerald-800">{{ __('On-Time Adherence') }}</div>
                <div class="text-2xl font-black text-emerald-600 font-mono mt-1">{{ $stats['on_time_rate'] }}%</div>
                <div class="text-[11px] text-emerald-700 mt-0.5">{{ __('SLA Compliance Rate') }}</div>
            </div>
            <div class="bg-white p-4 rounded-2xl border border-teal-200 bg-teal-50/20 shadow-2xs">
                <div class="text-[10px] font-bold uppercase tracking-wider text-teal-800">{{ __('Total CO₂e Emissions') }}</div>
                <div class="text-2xl font-black text-teal-700 font-mono mt-1">{{ number_format($stats['total_co2e_tonnes'], 1) }} <span class="text-xs font-normal">t</span></div>
                <div class="text-[11px] text-teal-700 mt-0.5">{{ number_format($stats['total_distance_km']) }} km</div>
            </div>
        </div>

        <!-- 3. Primary Radar Map & Modal Distribution Chart -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-stretch">

            <!-- Left (8/12): Interactive Global Corridor & Shipment Radar -->
            <div class="lg:col-span-8 bg-white rounded-2xl border border-slate-200 shadow-2xs overflow-hidden flex flex-col">
                <div class="p-4 border-b border-slate-100 space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <span class="w-2.5 h-2.5 rounded-full bg-brand-sky animate-ping"></span>
                            <h3 class="text-sm font-bold text-slate-900">{{ __('Interactive Global Corridor & Shipment Radar') }}</h3>
                        </div>
                        <div class="flex items-center gap-2">
                            <button type="button" onclick="window._adminMap?.fitWorld()"
                                    class="cursor-pointer px-2.5 py-1 rounded-lg text-xs font-semibold bg-slate-100 hover:bg-slate-200 text-slate-700 transition-colors">
                                {{ __('World View') }}
                            </button>
                            <button type="button" onclick="window._adminMap?.fitAll()"
                                    class="cursor-pointer px-2.5 py-1 rounded-lg text-xs font-semibold bg-brand-sky text-white hover:bg-sky-700 transition-colors">
                                {{ __('Fit Network') }}
                            </button>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                        <span class="text-slate-500">{{ __('Click any route or alert marker to inspect corridor exceptions and transit details.') }}</span>
                        <div class="inline-flex flex-wrap items-center gap-1 p-1 bg-slate-100 rounded-xl" id="adminMapFilterGroup">
                            @foreach([
                                'all' => ['label' => __('All Active'), 'count' => $mapFilterCounts['all']],
                                'in_transit' => ['label' => __('In Transit'), 'count' => $mapFilterCounts['in_transit']],
                                'delivered' => ['label' => __('Delivered'), 'count' => $mapFilterCounts['delivered']],
                                'delayed' => ['label' => __('Exceptions / Delayed'), 'count' => $mapFilterCounts['delayed']],
                                'history' => ['label' => __('Archive (>7d)'), 'count' => $mapFilterCounts['history']],
                            ] as $fKey => $fMeta)
                                <button type="button"
                                        id="adminFilterBtn_{{ $fKey }}"
                                        onclick="setAdminMapFilter('{{ $fKey }}')"
                                        class="admin-filter-pill cursor-pointer px-2.5 py-1 rounded-lg text-[11px] font-bold transition-all {{ $fKey === 'all' ? 'bg-brand-sky text-white shadow-2xs' : 'text-slate-600 hover:text-slate-900' }}">
                                    {{ $fMeta['label'] }} ({{ $fMeta['count'] }})
                                </button>
                            @endforeach
                        </div>
                    </div>
                </div>

                <x-corridor-map mapId="dashboardMap" heightClass="h-[520px]" prefix="adminMap" />
            </div>

            <!-- Right (4/12): Modal Distribution & Freight Lanes -->
            <div class="lg:col-span-4 bg-white rounded-2xl border border-slate-200 shadow-2xs p-5 flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                        <div>
                            <h3 class="text-sm font-bold text-slate-900">{{ __('Modal Distribution & Freight Lanes') }}</h3>
                            <p class="text-[11px] text-slate-500">{{ __('Fleet Status & Modal Share') }}</p>
                        </div>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold font-mono bg-slate-100 text-slate-700">
                            {{ $totalModalLegs }} {{ __('Legs') }}
                        </span>
                    </div>

                    <div class="h-52 my-4 flex items-center justify-center relative">
                        <canvas id="modalShareDonutChart"></canvas>
                    </div>
                </div>

                <div class="space-y-2.5">
                    @foreach($modalDistribution as $mKey => $mData)
                        <div class="p-3 rounded-xl border border-slate-200/80 bg-slate-50/70 flex items-center justify-between text-xs">
                            <div class="flex items-center gap-2.5">
                                <span class="w-3 h-3 rounded-full" style="background: {{ $mData['color'] }}"></span>
                                <div>
                                    <div class="font-bold text-slate-800">{{ __($mData['label']) }}</div>
                                    <div class="text-[11px] text-slate-500">{{ number_format($mData['distance_km']) }} km</div>
                                </div>
                            </div>
                            <div class="text-right font-mono">
                                <div class="font-extrabold text-slate-900">{{ $mData['percentage'] }}%</div>
                                <div class="text-[10px] text-slate-500">{{ $mData['count'] }} {{ __('Legs') }}</div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

        </div>

        <!-- 4. Carrier SLA & Dynamic Trade Corridors (100% Real DB Aggregations) -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <!-- Carrier SLA Reliability -->
            <div class="bg-white rounded-2xl border border-slate-200 shadow-2xs p-6">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100 mb-4">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900">{{ __('Carrier SLA & Reliability') }}</h3>
                        <p class="text-[11px] text-slate-500">{{ __('Calculated dynamically from active transport leg schedules') }}</p>
                    </div>
                    <span class="text-xs font-mono font-bold text-slate-500">{{ $carrierStats->count() }} {{ __('Global Partners') }}</span>
                </div>

                <div class="space-y-3">
                    @forelse($carrierStats as $c)
                        <div class="space-y-1">
                            <div class="flex items-center justify-between text-xs">
                                <div class="font-bold text-slate-800 truncate">{{ $c['name'] }}</div>
                                <div class="font-mono font-bold {{ $c['sla'] >= 90 ? 'text-emerald-600' : 'text-amber-600' }}">
                                    {{ $c['sla'] }}% ({{ $c['count'] }} {{ __('Legs') }})
                                </div>
                            </div>
                            <div class="w-full h-2 bg-slate-100 rounded-full overflow-hidden">
                                <div class="h-full rounded-full transition-all" style="width: {{ $c['sla'] }}%; background: {{ $c['color'] }}"></div>
                            </div>
                        </div>
                    @empty
                        <div class="py-6 text-center text-xs text-slate-400">{{ __('No carrier legs recorded yet.') }}</div>
                    @endforelse
                </div>
            </div>

            <!-- Top Global Corridors -->
            <div class="bg-white rounded-2xl border border-slate-200 shadow-2xs p-6">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100 mb-4">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900">{{ __('Active Trade Corridors') }}</h3>
                        <p class="text-[11px] text-slate-500">{{ __('Aggregated from verified consignments and exception telemetry') }}</p>
                    </div>
                    <span class="text-xs font-mono font-bold text-slate-500">{{ $corridors->count() }} {{ __('Lanes') }}</span>
                </div>

                <div class="space-y-2.5">
                    @forelse($corridors as $cor)
                        <div class="p-3 rounded-xl border border-slate-200/80 bg-slate-50/70 flex items-center justify-between gap-3 text-xs">
                            <div class="min-w-0">
                                <div class="font-bold text-slate-900 truncate">{{ $cor['name'] }}</div>
                                <div class="text-[11px] text-slate-500 truncate">{{ $cor['origin'] }} &rarr; {{ $cor['destination'] }}</div>
                            </div>
                            <div class="text-right shrink-0">
                                <span class="inline-flex px-2 py-0.5 rounded-full text-[10px] font-bold uppercase
                                    {{ $cor['status_color'] === 'red' ? 'bg-red-100 text-red-700' : ($cor['status_color'] === 'amber' ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-700') }}">
                                    {{ __($cor['status']) }}
                                </span>
                                <div class="text-[11px] font-mono text-slate-600 mt-1">
                                    {{ $cor['active_shipments'] }} {{ __('Shipments') }} &bull; {{ $cor['on_time_pct'] }}%
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="py-6 text-center text-xs text-slate-400">{{ __('No active corridors recorded.') }}</div>
                    @endforelse
                </div>
            </div>
        </div>

        <!-- 5. Recent Shipments Activity -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-2xs overflow-hidden">
            <div class="p-5 border-b border-slate-100 flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h3 class="text-sm font-bold text-slate-900">{{ __('Recent Shipments Activity') }}</h3>
                    <p class="text-[11px] text-slate-500">{{ __('Click any consignment to focus its corridor directly on the global radar') }}</p>
                </div>
                <a href="{{ route('shipments.index') }}" class="text-xs font-bold text-brand-sky hover:underline">
                    {{ __('View Complete Shipment Registry') }} &rarr;
                </a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-slate-50 text-[10px] font-bold uppercase tracking-wider text-slate-500 border-b border-slate-200">
                            <th class="py-3 px-4">{{ __('Tracking Number') }}</th>
                            <th class="py-3 px-4">{{ __('Route Corridor') }}</th>
                            <th class="py-3 px-4">{{ __('Cargo Description') }}</th>
                            <th class="py-3 px-4">{{ __('Status') }}</th>
                            <th class="py-3 px-4">{{ __('Target ETA (UTC)') }}</th>
                            <th class="py-3 px-4 text-right">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($recentShipments as $rs)
                            <tr class="hover:bg-slate-50 transition-colors cursor-pointer" onclick="focusShipmentOnDashboardMap('{{ $rs->tracking_number }}')">
                                <td class="py-3 px-4 font-mono font-bold text-brand-sky">{{ $rs->tracking_number }}</td>
                                <td class="py-3 px-4 text-slate-700">{{ $rs->originLocation?->city }} &rarr; {{ $rs->destinationLocation?->city }}</td>
                                <td class="py-3 px-4 text-slate-600 truncate max-w-[200px]">
                                    {{ $rs->cargo_description }}
                                    @if($rs->activeExceptions->isNotEmpty())
                                        <span class="block text-[10px] text-red-600 font-semibold truncate">
                                            ⚠️ {{ __($rs->activeExceptions->first()->humanCategoryLabel()) }}: {{ $rs->activeExceptions->first()->description }}
                                        </span>
                                    @endif
                                </td>
                                <td class="py-3 px-4"><x-status-badge :status="$rs->current_status" /></td>
                                <td class="py-3 px-4 font-mono text-[11px] text-slate-500">
                                    {{ $rs->eta ? $rs->eta->copy()->setTimezone('UTC')->format('Y-m-d H:i') . ' UTC' : __('TBD') }}
                                </td>
                                <td class="py-3 px-4 text-right" onclick="event.stopPropagation()">
                                    <a href="{{ route('shipments.show', $rs->id) }}" class="px-2.5 py-1 rounded bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-[11px]">
                                        {{ __('Inspect') }}
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="py-8 text-center text-slate-400">{{ __('No shipments registered in system yet.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            if (window.EcoHorizonMap) {
                window._adminMap = window.EcoHorizonMap.init({
                    elementId: 'dashboardMap',
                    mode: 'fleet',
                    data: @json($mapShipments),
                    mapConfig: @json($mapConfig),
                    detailUrlTemplate: "{{ route('shipments.show', '__NUMBER__') }}".replace('__NUMBER__', '') ? "{{ url('/tracking') }}/__NUMBER__" : null,
                    tileButtons: {
                        esri_satellite: 'adminMap_btnEsri',
                        google_satellite: 'adminMap_btnGoogle',
                        vector: 'adminMap_btnVector',
                    },
                });

                Object.entries({
                    esri_satellite: 'adminMap_btnEsri',
                    google_satellite: 'adminMap_btnGoogle',
                    vector: 'adminMap_btnVector',
                }).forEach(([key, btnId]) => {
                    document.getElementById(btnId)?.addEventListener('click', () => window._adminMap?.switchTile(key));
                });
            }

            if (typeof Chart !== 'undefined') {
                const donutEl = document.getElementById('modalShareDonutChart');
                if (donutEl) {
                    new Chart(donutEl, {
                        type: 'doughnut',
                        data: {
                            labels: [@json(__('Sea Freight')), @json(__('Air Cargo')), @json(__('Land Transport'))],
                            datasets: [{
                                data: [{{ $stats['sea_legs'] }}, {{ $stats['air_legs'] }}, {{ $stats['land_legs'] }}],
                                backgroundColor: ['#0284C7', '#6366F1', '#10B981'],
                                borderWidth: 2,
                                borderColor: '#FFFFFF'
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            cutout: '66%',
                            plugins: { legend: { display: false } }
                        }
                    });
                }
            }
        });

        window.focusShipmentOnDashboardMap = function (trackingNumber) {
            window._adminMap?.focusShipment(trackingNumber);
        };

        window.setAdminMapFilter = function (filterKey) {
            window._adminMap?.setFilter(filterKey);
            document.querySelectorAll('.admin-filter-pill').forEach((btn) => {
                const active = btn.id === 'adminFilterBtn_' + filterKey;
                btn.className = active
                    ? 'admin-filter-pill cursor-pointer px-2.5 py-1 rounded-lg text-[11px] font-bold transition-all bg-brand-sky text-white shadow-2xs'
                    : 'admin-filter-pill cursor-pointer px-2.5 py-1 rounded-lg text-[11px] font-bold transition-all text-slate-600 hover:text-slate-900';
            });
        };
    </script>
</x-app-layout>
