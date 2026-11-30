<x-app-layout :title="__('Operations Dispatch Cockpit — EcoHorizon Global')">
    <x-slot:header>
        {{ __('Operations Desk') }}
    </x-slot:header>

    <div class="space-y-6">

        <!-- 1. Operator Header & Primary Dispatch Action -->
        <div class="bg-gradient-to-br from-[#0284C7] via-[#0891B2] to-[#0D9488] text-white p-6 rounded-2xl border border-white/15 shadow-lg flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div>
                <div class="inline-flex items-center gap-2 px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-white/15 text-white border border-white/30 font-mono mb-2">
                    {{ __('OPERATIONS DESK') }} • {{ __('UTC Synchronized') }}
                </div>
                <h2 class="text-2xl font-extrabold tracking-tight text-white">{{ __('Logistics Operations & Dispatch Cockpit') }}</h2>
                <p class="text-xs sm:text-sm text-sky-50/90 mt-1">
                    {{ __('Manage multimodal leg dispatch, verify delivery handovers, and resolve transit exceptions.') }}
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2.5">
                <a href="{{ route('tracking.index') }}" class="px-4 py-2.5 rounded-xl text-xs font-bold bg-white/15 hover:bg-white/25 text-white border border-white/25 transition-all">
                    {{ __('Tracking Console') }}
                </a>
                <a href="{{ route('shipments.create') }}" class="px-4 py-2.5 rounded-xl text-xs font-bold bg-white hover:bg-sky-50 text-[#0284C7] shadow-sm transition-all">
                    + {{ __('New Freight') }}
                </a>
            </div>
        </div>

        <!-- 2. Operational KPI Grid -->
        <div class="grid grid-cols-2 md:grid-cols-5 gap-4">
            <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-2xs">
                <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">{{ __('In Transit') }}</div>
                <div class="text-2xl font-black text-brand-sky font-mono mt-1">{{ $stats['in_transit'] }}</div>
                <div class="text-[11px] text-slate-500 mt-0.5">{{ $stats['total_shipments'] }} {{ __('Total Registered') }}</div>
            </div>
            <div class="bg-white p-5 rounded-2xl border border-teal-200 bg-teal-50/20 shadow-2xs">
                <div class="text-[10px] font-bold uppercase tracking-wider text-teal-800">{{ __('Delivered') }}</div>
                <div class="text-2xl font-black text-teal-700 font-mono mt-1">{{ $stats['delivered'] }}</div>
                <div class="text-[11px] text-teal-700 mt-0.5">{{ __('Completed handovers') }}</div>
            </div>
            <div class="bg-white p-5 rounded-2xl border border-amber-200 bg-amber-50/20 shadow-2xs">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-amber-800">{{ __('Schedule Delayed') }}</span>
                    <span class="px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 font-mono text-[10px] font-bold">{{ $stats['delay_rate'] ?? 0 }}%</span>
                </div>
                <div class="text-2xl font-black text-amber-600 font-mono mt-1">{{ $stats['delayed'] }}</div>
                <div class="text-[11px] text-amber-700 mt-0.5">{{ __('Delay Rate') }}: {{ $stats['delay_rate'] ?? 0 }}% &bull; {{ __('Requires schedule check') }}</div>
            </div>
            <div class="bg-white p-5 rounded-2xl border border-red-200 bg-red-50/20 shadow-2xs">
                <div class="text-[10px] font-bold uppercase tracking-wider text-red-800">{{ __('Open Exceptions') }}</div>
                <div class="text-2xl font-black text-red-600 font-mono mt-1">{{ $stats['open_exceptions'] }}</div>
                <div class="text-[11px] text-red-700 mt-0.5">{{ __('Unresolved disruptions') }}</div>
            </div>
            <div class="bg-white p-5 rounded-2xl border border-emerald-200 bg-emerald-50/20 shadow-2xs">
                <div class="text-[10px] font-bold uppercase tracking-wider text-emerald-800">{{ __('On-Time SLA Rate') }}</div>
                <div class="text-2xl font-black text-emerald-600 font-mono mt-1">{{ $stats['on_time_rate'] }}%</div>
                <div class="text-[11px] text-emerald-700 mt-0.5">{{ __('Target') }}: &ge; 90%</div>
            </div>
        </div>

        <!-- 3. Balanced 2-Column Cockpit: Radar Map (8/12) + Actionable Queues (4/12) -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-stretch">

            <!-- Left Map Canvas -->
            <div class="lg:col-span-8 bg-white rounded-2xl border border-slate-200 shadow-2xs overflow-hidden flex flex-col">
                <div class="p-4 border-b border-slate-100 space-y-2.5">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h3 class="text-sm font-bold text-slate-900">{{ __('Live Fleet Corridor & Exception Radar') }}</h3>
                        <div class="flex items-center gap-2">
                            <button type="button" onclick="window._opMap?.fitWorld()" class="cursor-pointer px-2.5 py-1 rounded-lg text-xs font-semibold bg-slate-100 hover:bg-slate-200 text-slate-700">{{ __('World View') }}</button>
                            <button type="button" onclick="window._opMap?.fitAll()" class="cursor-pointer px-2.5 py-1 rounded-lg text-xs font-semibold bg-brand-sky text-white hover:bg-sky-700">{{ __('Fit Network') }}</button>
                        </div>
                    </div>
                    <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                        <span class="text-slate-500">{{ __('Real-path corridors • Red paths highlight active exception details') }}</span>
                        <div class="inline-flex items-center gap-1 p-1 bg-slate-100 rounded-xl">
                            @foreach([
                                'all' => ['label' => __('All'), 'count' => $mapFilterCounts['all']],
                                'in_transit' => ['label' => __('In Transit'), 'count' => $mapFilterCounts['in_transit']],
                                'delivered' => ['label' => __('Delivered'), 'count' => $mapFilterCounts['delivered']],
                                'delayed' => ['label' => __('Delayed / Alerts'), 'count' => $mapFilterCounts['delayed']],
                            ] as $fKey => $fMeta)
                                <button type="button"
                                        id="opFilterBtn_{{ $fKey }}"
                                        onclick="setOperatorMapFilter('{{ $fKey }}')"
                                        class="op-filter-pill cursor-pointer px-2.5 py-1 rounded-lg text-[11px] font-bold transition-all {{ $fKey === 'all' ? 'bg-brand-sky text-white shadow-2xs' : 'text-slate-600 hover:text-slate-900' }}">
                                    {{ $fMeta['label'] }} ({{ $fMeta['count'] }})
                                </button>
                            @endforeach
                        </div>
                    </div>
                </div>

                <x-corridor-map mapId="operatorDashboardMap" heightClass="h-[580px]" prefix="opMap" />
            </div>

            <!-- Right Priority Queue Panel -->
            <div class="lg:col-span-4 bg-white rounded-2xl border border-slate-200 shadow-2xs flex flex-col h-[690px]">
                <div class="p-4 border-b border-slate-100 flex items-center justify-between">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900">{{ __('Actionable Queues') }}</h3>
                        <p class="text-[11px] text-slate-500">{{ __('Active exceptions & delayed handovers') }}</p>
                    </div>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-red-100 text-red-700 font-mono">
                        {{ $stats['open_exceptions'] }} {{ __('Open') }}
                    </span>
                </div>

                <div class="flex-1 overflow-y-auto p-4 space-y-3">
                    @forelse($activeExceptions as $ex)
                        <div class="p-3.5 rounded-xl border border-red-200 bg-red-50/40 space-y-2">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-mono text-xs font-extrabold text-slate-900">
                                    {{ $ex->shipment?->tracking_number ?? __('Consignment') }}
                                </span>
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase bg-red-600 text-white">
                                    {{ __(strtoupper($ex->severity ?? 'medium')) }}
                                </span>
                            </div>
                            <div class="text-[11px] font-bold text-red-800 uppercase tracking-wide">
                                {{ __($ex->humanCategoryLabel()) }}
                                @if($ex->impact_on_eta_hours > 0)
                                    &bull; +{{ $ex->impact_on_eta_hours }}h ETA
                                @endif
                            </div>
                            <p class="text-xs text-slate-700 leading-relaxed">{{ $ex->description }}</p>
                            @if($ex->shipment_id)
                                <div class="flex justify-end pt-1">
                                    <a href="{{ route('shipments.show', $ex->shipment_id) }}" class="text-[11px] font-bold text-brand-sky hover:underline">
                                        {{ __('Manage') }} &rarr;
                                    </a>
                                </div>
                            @endif
                        </div>
                    @empty
                        <div class="p-6 text-center text-xs text-slate-400">
                            {{ __('No active exceptions requiring mitigation.') }}
                        </div>
                    @endforelse

                    @if($delayedShipments->isNotEmpty())
                        <div class="pt-3 border-t border-slate-100 space-y-2">
                            <div class="text-[10px] font-bold uppercase tracking-wider text-amber-700">{{ __('Delayed Shipments') }}</div>
                            @foreach($delayedShipments->take(4) as $ds)
                                <a href="{{ route('shipments.show', $ds->id) }}" class="block p-2.5 rounded-xl border border-amber-200 bg-amber-50/50 hover:bg-amber-50 transition-colors text-xs">
                                    <div class="flex items-center justify-between font-bold text-slate-900">
                                        <span class="font-mono">{{ $ds->tracking_number }}</span>
                                        <span class="text-[10px] text-amber-700 uppercase">{{ __('Delayed') }}</span>
                                    </div>
                                    <div class="text-[11px] text-slate-600 mt-0.5">{{ $ds->originLocation?->city }} &rarr; {{ $ds->destinationLocation?->city }}</div>
                                </a>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>

        </div>

        <!-- 4. Fleet Status Chart & Carrier Delay Rates + Recent Shipments -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <div class="lg:col-span-4 bg-white p-5 rounded-2xl border border-slate-200 shadow-2xs space-y-4">
                <div>
                    <h3 class="text-sm font-bold text-slate-900">{{ __('Fleet Status Distribution') }}</h3>
                    <p class="text-[11px] text-slate-500">{{ __('Live database volume across operational stages') }}</p>
                    <div class="h-44 mt-3 relative">
                        <canvas id="operatorStatusChart"></canvas>
                    </div>
                </div>

                <div class="pt-3 border-t border-slate-100 space-y-3">
                    <div>
                        <h4 class="text-xs font-bold uppercase tracking-wider text-slate-800">{{ __('Carrier Schedule Delay Rates') }}</h4>
                        <p class="text-[11px] text-slate-500">{{ __('Real percentage of legs currently delayed per carrier') }}</p>
                    </div>
                    @forelse($carrierStats as $cs)
                        <div>
                            <div class="flex items-center justify-between text-xs mb-1">
                                <span class="font-semibold text-slate-800 truncate">{{ $cs['name'] }}</span>
                                <span class="font-mono font-bold text-slate-700">{{ $cs['rate'] }}% ({{ $cs['delayed_legs'] }}/{{ $cs['total_legs'] }})</span>
                            </div>
                            <div class="w-full h-2 bg-slate-100 rounded-full overflow-hidden">
                                <div class="h-full rounded-full" style="width: {{ $cs['rate'] > 0 ? max(4, $cs['rate']) : 0 }}%; background: {{ $cs['color'] }}"></div>
                            </div>
                        </div>
                    @empty
                        <div class="text-xs text-slate-400">{{ __('No carrier legs recorded.') }}</div>
                    @endforelse
                </div>
            </div>

            <div class="lg:col-span-8 bg-white rounded-2xl border border-slate-200 shadow-2xs overflow-hidden">
                <div class="p-4 border-b border-slate-100 flex items-center justify-between">
                    <h3 class="text-sm font-bold text-slate-900">{{ __('Active Freight Dispatches') }}</h3>
                    <a href="{{ route('shipments.index') }}" class="text-xs font-bold text-brand-sky hover:underline">{{ __('All Shipments') }} &rarr;</a>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="bg-slate-50 text-[10px] font-bold uppercase tracking-wider text-slate-500 border-b border-slate-200">
                                <th class="py-3 px-4">{{ __('Tracking Number') }}</th>
                                <th class="py-3 px-4">{{ __('Client / Consignee') }}</th>
                                <th class="py-3 px-4">{{ __('Route') }}</th>
                                <th class="py-3 px-4">{{ __('Status') }}</th>
                                <th class="py-3 px-4">{{ __('Target ETA (UTC)') }}</th>
                                <th class="py-3 px-4 text-right">{{ __('Actions') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($recentShipments->take(6) as $rs)
                                <tr class="hover:bg-slate-50">
                                    <td class="py-2.5 px-4 font-mono font-bold text-brand-sky">{{ $rs->tracking_number }}</td>
                                    <td class="py-2.5 px-4 text-slate-700 truncate max-w-[140px]">{{ $rs->customer?->company_name ?? $rs->receiver_business_name }}</td>
                                    <td class="py-2.5 px-4 text-slate-600">{{ $rs->originLocation?->city }} &rarr; {{ $rs->destinationLocation?->city }}</td>
                                    <td class="py-2.5 px-4"><x-status-badge :status="$rs->current_status" /></td>
                                    <td class="py-2.5 px-4 font-mono text-[11px] text-slate-500">{{ $rs->eta ? $rs->eta->copy()->setTimezone('UTC')->format('Y-m-d H:i') . ' UTC' : __('TBD') }}</td>
                                    <td class="py-2.5 px-4 text-right">
                                        <a href="{{ route('shipments.show', $rs->id) }}" class="px-2.5 py-1 rounded bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-[11px]">{{ __('Manage') }}</a>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="py-6 text-center text-slate-400">{{ __('No dispatches found.') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            if (window.EcoHorizonMap) {
                window._opMap = window.EcoHorizonMap.init({
                    elementId: 'operatorDashboardMap',
                    mode: 'fleet',
                    data: @json($mapShipments),
                    mapConfig: @json($mapConfig),
                    detailUrlTemplate: "{{ url('/tracking') }}/__NUMBER__",
                    tileButtons: {
                        esri_satellite: 'opMap_btnEsri',
                        google_satellite: 'opMap_btnGoogle',
                        vector: 'opMap_btnVector',
                    },
                });

                Object.entries({
                    esri_satellite: 'opMap_btnEsri',
                    google_satellite: 'opMap_btnGoogle',
                    vector: 'opMap_btnVector',
                }).forEach(([key, btnId]) => {
                    document.getElementById(btnId)?.addEventListener('click', () => window._opMap?.switchTile(key));
                });
            }

            if (typeof Chart !== 'undefined') {
                const statusEl = document.getElementById('operatorStatusChart');
                if (statusEl) {
                    const statusPayload = @json($statusChartData);
                    new Chart(statusEl, {
                        type: 'doughnut',
                        data: {
                            labels: statusPayload.labels,
                            datasets: [{
                                data: statusPayload.counts,
                                backgroundColor: ['#64748B', '#0284C7', '#10B981', '#F59E0B'],
                                borderWidth: 2,
                                borderColor: '#FFFFFF',
                            }],
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            cutout: '62%',
                            plugins: { legend: { position: 'bottom', labels: { boxWidth: 10, font: { size: 10 } } } },
                        },
                    });
                }
            }
        });

        window.setOperatorMapFilter = function (filterKey) {
            window._opMap?.setFilter(filterKey);
            document.querySelectorAll('.op-filter-pill').forEach((btn) => {
                const active = btn.id === 'opFilterBtn_' + filterKey;
                btn.className = active
                    ? 'op-filter-pill cursor-pointer px-2.5 py-1 rounded-lg text-[11px] font-bold transition-all bg-brand-sky text-white shadow-2xs'
                    : 'op-filter-pill cursor-pointer px-2.5 py-1 rounded-lg text-[11px] font-bold transition-all text-slate-600 hover:text-slate-900';
            });
        };
    </script>
</x-app-layout>
