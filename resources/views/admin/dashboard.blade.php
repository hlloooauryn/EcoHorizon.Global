<x-app-layout :title="__('Admin Control Tower — EcoHorizon Global')">
    <x-slot:header>
        {{ __('Control Tower') }}
    </x-slot:header>

    <div class="space-y-4">

        <!-- 1. Administrator Control Tower Header & Governance Links -->
        <div class="bg-white p-4 sm:p-5 rounded-2xl border border-slate-200/90 shadow-sm">
            <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
                <div>
                    <div class="inline-flex items-center gap-2 px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-sky-50 text-brand-sky border border-sky-200 font-mono mb-1.5">
                        {{ __('ADMIN CONTROL TOWER') }}
                    </div>
                    <h2 class="text-xl sm:text-2xl font-extrabold tracking-tight text-slate-900">{{ __('System Executive Overview') }}</h2>
                    <p class="text-xs text-slate-600 mt-0.5">
                        {{ __('Global network visibility, master data governance, carrier SLA monitoring, and verified GLEC carbon accounting.') }}
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('admin.users.index') }}" class="px-3 py-1.5 rounded-xl text-xs font-bold bg-slate-50 hover:bg-slate-100 text-slate-700 border border-slate-200 transition-all">
                        {{ __('Users') }} ({{ number_format($stats['total_users']) }})
                    </a>
                    <a href="{{ route('admin.carriers.index') }}" class="px-3 py-1.5 rounded-xl text-xs font-bold bg-slate-50 hover:bg-slate-100 text-slate-700 border border-slate-200 transition-all">
                        {{ __('Carriers') }} ({{ number_format($stats['total_carriers']) }})
                    </a>
                    <a href="{{ route('admin.locations.index') }}" class="px-3 py-1.5 rounded-xl text-xs font-bold bg-slate-50 hover:bg-slate-100 text-slate-700 border border-slate-200 transition-all">
                        {{ __('Locations') }} ({{ number_format($stats['total_locations']) }})
                    </a>
                    <a href="{{ route('admin.delay-thresholds.edit') }}" class="px-3 py-1.5 rounded-xl text-xs font-bold bg-slate-50 hover:bg-slate-100 text-slate-700 border border-slate-200 transition-all">
                        {{ __('Delay Thresholds') }}
                    </a>
                    <a href="{{ route('admin.audit-logs.index') }}" class="px-3 py-1.5 rounded-xl text-xs font-bold bg-brand-sky hover:bg-sky-700 text-white shadow-sm transition-all">
                        {{ __('Audit Trail Logs') }}
                    </a>
                </div>
            </div>
        </div>

        <!-- 2. Executive KPI Row -->
        <div class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-6 gap-3">
            <div class="bg-white p-3.5 rounded-2xl border border-slate-200/90 shadow-sm">
                <div class="text-[10px] font-bold uppercase tracking-wider text-slate-500">{{ __('Total Shipments') }}</div>
                <div class="text-xl sm:text-2xl font-black text-slate-900 font-mono mt-1">{{ number_format($stats['total_shipments']) }}</div>
                <div class="text-[11px] text-slate-500 mt-0.5">{{ $stats['delivered'] }} {{ __('Delivered') }}</div>
            </div>
            <div class="bg-white p-3.5 rounded-2xl border border-slate-200/90 shadow-sm">
                <div class="text-[10px] font-bold uppercase tracking-wider text-slate-500">{{ __('In Transit') }}</div>
                <div class="text-xl sm:text-2xl font-black text-brand-sky font-mono mt-1">{{ number_format($stats['in_transit']) }}</div>
                <div class="text-[11px] text-slate-500 mt-0.5">{{ __('Active legs moving') }}</div>
            </div>
            <div class="bg-white p-3.5 rounded-2xl border border-amber-200/90 shadow-sm">
                <div class="text-[10px] font-bold uppercase tracking-wider text-amber-700">{{ __('Delayed') }}</div>
                <div class="text-xl sm:text-2xl font-black text-amber-600 font-mono mt-1">{{ number_format($stats['delayed']) }}</div>
                <div class="text-[11px] text-amber-700/90 mt-0.5">{{ __('Schedule deviations') }}</div>
            </div>
            <div class="bg-white p-3.5 rounded-2xl border border-red-200/90 shadow-sm">
                <div class="text-[10px] font-bold uppercase tracking-wider text-red-700">{{ __('Open Exceptions') }}</div>
                <div class="text-xl sm:text-2xl font-black text-red-600 font-mono mt-1">{{ number_format($stats['open_exceptions']) }}</div>
                <div class="text-[11px] text-red-700/90 mt-0.5">{{ __('Unresolved incidents') }}</div>
            </div>
            <div class="bg-white p-3.5 rounded-2xl border border-emerald-200/90 shadow-sm">
                <div class="text-[10px] font-bold uppercase tracking-wider text-emerald-700">{{ __('On-Time Adherence') }}</div>
                <div class="text-xl sm:text-2xl font-black text-emerald-600 font-mono mt-1">{{ $stats['on_time_rate'] }}%</div>
                <div class="text-[11px] text-emerald-700/90 mt-0.5">{{ __('SLA Compliance Rate') }}</div>
            </div>
            <div class="bg-white p-3.5 rounded-2xl border border-teal-200/90 shadow-sm">
                <div class="text-[10px] font-bold uppercase tracking-wider text-teal-700">{{ __('Total CO₂e Emissions') }}</div>
                <div class="text-xl sm:text-2xl font-black text-teal-700 font-mono mt-1">{{ number_format($stats['total_co2e_tonnes'], 1) }} <span class="text-xs font-normal">t</span></div>
                <div class="text-[11px] text-teal-700/90 mt-0.5">{{ number_format($stats['total_distance_km']) }} km</div>
            </div>
        </div>

        <!-- 3. Integrated Analytics Row (3 Columns: Bar Chart + Doughnut Chart + Carrier SLA) -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 items-stretch">

            <!-- Left Column: Bar Chart (Shipment Status Distribution) -->
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4 flex flex-col justify-between">
                <div class="flex items-center justify-between pb-2.5 border-b border-slate-100">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900">{{ __('Shipment Status Distribution') }}</h3>
                        <p class="text-[11px] text-slate-500">{{ __('Booked, In Transit, Delayed, Exception & Delivered') }}</p>
                    </div>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold font-mono bg-sky-50 text-brand-sky border border-sky-200">
                        {{ $stats['total_shipments'] }} {{ __('Total') }}
                    </span>
                </div>

                <div class="h-52 my-3 relative">
                    <canvas id="globalStatusBarChart"></canvas>
                </div>

                <div class="grid grid-cols-5 gap-1.5 pt-2 border-t border-slate-100 text-center text-[10px]">
                    <div class="p-1.5 rounded-lg bg-slate-50 border border-slate-200/70">
                        <div class="font-bold text-slate-500 truncate">{{ __('Booked') }}</div>
                        <div class="font-mono font-black text-slate-700 text-xs mt-0.5">{{ $statusCounts['booked'] }}</div>
                    </div>
                    <div class="p-1.5 rounded-lg bg-sky-50/70 border border-sky-200/70">
                        <div class="font-bold text-brand-sky truncate">{{ __('Transit') }}</div>
                        <div class="font-mono font-black text-brand-sky text-xs mt-0.5">{{ $statusCounts['in_transit'] }}</div>
                    </div>
                    <div class="p-1.5 rounded-lg bg-amber-50/70 border border-amber-200/70">
                        <div class="font-bold text-amber-700 truncate">{{ __('Delayed') }}</div>
                        <div class="font-mono font-black text-amber-600 text-xs mt-0.5">{{ $statusCounts['delayed'] }}</div>
                    </div>
                    <div class="p-1.5 rounded-lg bg-red-50/70 border border-red-200/70">
                        <div class="font-bold text-red-700 truncate">{{ __('Exception') }}</div>
                        <div class="font-mono font-black text-red-600 text-xs mt-0.5">{{ $statusCounts['open_exceptions'] }}</div>
                    </div>
                    <div class="p-1.5 rounded-lg bg-emerald-50/70 border border-emerald-200/70">
                        <div class="font-bold text-emerald-700 truncate">{{ __('Delivered') }}</div>
                        <div class="font-mono font-black text-emerald-600 text-xs mt-0.5">{{ $statusCounts['delivered'] }}</div>
                    </div>
                </div>
            </div>

            <!-- Middle Column: Doughnut Chart (Modal Distribution & Freight Lanes) -->
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4 flex flex-col justify-between">
                <div class="flex items-center justify-between pb-2.5 border-b border-slate-100">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900">{{ __('Modal Distribution & Freight Lanes') }}</h3>
                        <p class="text-[11px] text-slate-500">{{ __('Fleet Status & Modal Share') }}</p>
                    </div>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold font-mono bg-slate-100 text-slate-700">
                        {{ $totalModalLegs }} {{ __('Legs') }}
                    </span>
                </div>

                <div class="h-44 my-3 flex items-center justify-center relative">
                    <canvas id="modalShareDonutChart"></canvas>
                </div>

                <div class="space-y-1.5">
                    @foreach($modalDistribution as $mKey => $mData)
                        <div class="px-2.5 py-1.5 rounded-xl border border-slate-200/80 bg-slate-50/70 flex items-center justify-between text-xs">
                            <div class="flex items-center gap-2">
                                <span class="w-2.5 h-2.5 rounded-full shrink-0" style="background: {{ $mData['color'] }}"></span>
                                <span class="font-bold text-slate-800">{{ __($mData['label']) }}</span>
                                <span class="text-[10px] text-slate-500 hidden sm:inline">({{ number_format($mData['distance_km']) }} km)</span>
                            </div>
                            <div class="font-mono text-right">
                                <span class="font-extrabold text-slate-900">{{ $mData['percentage'] }}%</span>
                                <span class="text-[10px] text-slate-500 ml-1">{{ $mData['count'] }} {{ __('Legs') }}</span>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- Right Column: Carrier SLA & Reliability -->
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4 flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between pb-2.5 border-b border-slate-100 mb-3">
                        <div>
                            <h3 class="text-sm font-bold text-slate-900">{{ __('Carrier SLA & Reliability') }}</h3>
                            <p class="text-[11px] text-slate-500">{{ __('Calculated from active transport leg schedules') }}</p>
                        </div>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold font-mono bg-slate-100 text-slate-700 shrink-0">
                            {{ $carrierStats->count() }} {{ __('Partners') }}
                        </span>
                    </div>

                    <div class="space-y-2.5">
                        @forelse($carrierStats as $c)
                            <div class="space-y-1">
                                <div class="flex items-center justify-between text-xs gap-2">
                                    <div class="font-bold text-slate-800 truncate">{{ $c['name'] }}</div>
                                    <div class="font-mono font-bold shrink-0 text-[11px] {{ $c['sla'] >= 90 ? 'text-emerald-600' : 'text-amber-600' }}">
                                        {{ $c['sla'] }}% ({{ $c['count'] }} {{ __('Legs') }})
                                    </div>
                                </div>
                                <div class="w-full h-1.5 bg-slate-100 rounded-full overflow-hidden">
                                    <div class="h-full rounded-full transition-all" style="width: {{ $c['sla'] }}%; background: {{ $c['color'] }}"></div>
                                </div>
                            </div>
                        @empty
                            <div class="py-8 text-center text-xs text-slate-400">{{ __('No carrier legs recorded yet.') }}</div>
                        @endforelse
                    </div>
                </div>

                <div class="pt-2 mt-3 border-t border-slate-100 flex items-center justify-between text-[11px] text-slate-500">
                    <span>{{ __('SLA Target Threshold') }}</span>
                    <span class="font-mono font-bold text-emerald-600">&ge; 90% {{ __('On-Time') }}</span>
                </div>
            </div>

        </div>

        <!-- 4. Compact Radar Map (8/12) + Active Trade Corridors (4/12) -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-stretch">

            <!-- Left (8/12): Compact Interactive Global Corridor & Shipment Radar -->
            <div class="lg:col-span-8 bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden flex flex-col">
                <div class="p-3.5 border-b border-slate-100 space-y-2.5">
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
                                        class="admin-filter-pill cursor-pointer px-2.5 py-1 rounded-lg text-[11px] font-bold transition-all {{ $fKey === 'all' ? 'bg-brand-sky text-white shadow-sm' : 'text-slate-600 hover:text-slate-900' }}">
                                    {{ $fMeta['label'] }} ({{ $fMeta['count'] }})
                                </button>
                            @endforeach
                        </div>
                    </div>
                </div>

                <x-corridor-map mapId="dashboardMap" heightClass="h-[380px]" prefix="adminMap" />
            </div>

            <!-- Right (4/12): Active Trade Corridors -->
            <div class="lg:col-span-4 bg-white rounded-2xl border border-slate-200 shadow-sm p-4 flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between pb-3 border-b border-slate-100 mb-3">
                        <div>
                            <h3 class="text-sm font-bold text-slate-900">{{ __('Active Trade Corridors') }}</h3>
                            <p class="text-[11px] text-slate-500">{{ __('Aggregated from verified consignments') }}</p>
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
                            <div class="py-8 text-center text-xs text-slate-400">{{ __('No active corridors recorded.') }}</div>
                        @endforelse
                    </div>
                </div>
            </div>

        </div>

        <!-- 5. Recent Shipments Activity -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="p-4 sm:p-5 border-b border-slate-100 flex flex-wrap items-center justify-between gap-2">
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
                    detailUrlTemplate: "{{ url('/tracking') }}/__NUMBER__",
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
                // 1. Bar Chart: Shipment Status Distribution
                const statusBarEl = document.getElementById('globalStatusBarChart');
                if (statusBarEl) {
                    new Chart(statusBarEl, {
                        type: 'bar',
                        data: {
                            labels: [
                                @json(__('Booked')),
                                @json(__('In Transit')),
                                @json(__('Delayed')),
                                @json(__('Exception')),
                                @json(__('Delivered')),
                            ],
                            datasets: [{
                                label: @json(__('Shipments')),
                                data: [
                                    {{ $statusCounts['booked'] }},
                                    {{ $statusCounts['in_transit'] }},
                                    {{ $statusCounts['delayed'] }},
                                    {{ $statusCounts['open_exceptions'] }},
                                    {{ $statusCounts['delivered'] }},
                                ],
                                backgroundColor: ['#64748B', '#0284C7', '#F59E0B', '#EF4444', '#10B981'],
                                borderRadius: 8,
                                borderSkipped: false,
                                barThickness: 28,
                            }],
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            plugins: { legend: { display: false } },
                            scales: {
                                y: {
                                    beginAtZero: true,
                                    ticks: { precision: 0, font: { size: 10 } },
                                    grid: { color: '#F1F5F9' },
                                },
                                x: {
                                    ticks: { font: { size: 10 } },
                                    grid: { display: false },
                                },
                            },
                        },
                    });
                }

                // 2. Doughnut Chart: Modal Distribution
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
                                borderColor: '#FFFFFF',
                            }],
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            cutout: '66%',
                            plugins: { legend: { display: false } },
                        },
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
                    ? 'admin-filter-pill cursor-pointer px-2.5 py-1 rounded-lg text-[11px] font-bold transition-all bg-brand-sky text-white shadow-sm'
                    : 'admin-filter-pill cursor-pointer px-2.5 py-1 rounded-lg text-[11px] font-bold transition-all text-slate-600 hover:text-slate-900';
            });
        };
    </script>
</x-app-layout>
