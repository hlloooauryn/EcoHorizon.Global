<x-app-layout :title="__('Freight & ESG Carbon Statement — EcoHorizon Global')">
    <x-slot:header>
        {{ __('My ESG Statement') }}
    </x-slot:header>

    <div class="space-y-6">

        <div class="flex flex-wrap items-center justify-between gap-4 print:hidden">
            <div>
                <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">{{ __('Freight & ESG Carbon Statement') }}</h1>
                <p class="text-xs text-slate-500 mt-0.5">{{ __('Enterprise Carbon Stewardship Certificate & itemized Well-to-Wheel emissions ledger for your consignments.') }}</p>
            </div>
            <div class="flex items-center gap-2.5">
                <a href="{{ route('customer.reports.export-csv', request()->query()) }}"
                   class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs font-bold bg-emerald-600 text-white hover:bg-emerald-700 shadow-xs transition-all">
                    <span>{{ __('Export CSV') }}</span>
                </a>
                <button type="button" onclick="window.print()"
                        class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs font-bold bg-slate-900 text-white hover:bg-slate-800 shadow-xs transition-all cursor-pointer">
                    <span>{{ __('Print / PDF') }}</span>
                </button>
            </div>
        </div>

        <!-- Certificate Header -->
        <div class="bg-gradient-to-r from-slate-900 to-teal-950 text-white p-6 rounded-2xl border border-teal-800 shadow-md flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <div class="text-[10px] font-bold uppercase tracking-wider text-teal-300 font-mono">{{ __('GLEC Framework v3.0 / ISO 14083') }}</div>
                <div class="text-lg font-extrabold mt-0.5">{{ __('Enterprise Carbon Stewardship Certificate') }}</div>
                <div class="text-xs text-slate-300 mt-0.5">{{ auth()->user()->company_name ?? auth()->user()->name }}</div>
            </div>
            <div class="text-left sm:text-right font-mono text-xs text-slate-300">
                <div>{{ __('Generated') }}: {{ now('UTC')->format('Y-m-d H:i') }} UTC</div>
                <div>{{ __('Consignments Recorded') }}: {{ $totalConsignments }}</div>
            </div>
        </div>

        <!-- Date Range Filter Bar -->
        <form action="{{ route('customer.reports.index') }}" method="GET" class="bg-white p-4 rounded-2xl border border-slate-200 flex flex-wrap items-center justify-between gap-4 text-xs print:hidden">
            <div class="flex flex-wrap items-center gap-3">
                <span class="font-bold text-slate-700">{{ __('Reporting Period') }}:</span>
                <input type="date" name="start_date" value="{{ $startDate }}" class="py-1.5 px-3 rounded-lg border border-slate-300 text-xs">
                <span class="text-slate-400">{{ __('to') }}</span>
                <input type="date" name="end_date" value="{{ $endDate }}" class="py-1.5 px-3 rounded-lg border border-slate-300 text-xs">
                <button type="submit" class="px-3.5 py-1.5 rounded-lg font-bold bg-brand-sky text-white">{{ __('Filter Period') }}</button>
                @if($startDate || $endDate)
                    <a href="{{ route('customer.reports.index') }}" class="text-xs font-semibold text-slate-500 hover:underline">{{ __('Clear') }}</a>
                @endif
            </div>
            <div class="text-[11px] font-mono text-slate-500">
                {{ __('Showing') }} {{ $shipments->total() }} {{ __('consignments recorded') }}
            </div>
        </form>

        <!-- Summary KPI Metrics -->
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
            <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-2xs">
                <div class="text-[10px] font-bold uppercase tracking-wider text-slate-500">{{ __('Total Consignments') }}</div>
                <div class="text-2xl font-black text-slate-900 font-mono mt-1">{{ $totalConsignments }}</div>
                <div class="text-[11px] text-slate-500 mt-0.5">{{ $deliveredCount }} {{ __('Delivered') }} &bull; {{ $inTransitCount }} {{ __('In Transit') }}</div>
            </div>
            <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-2xs">
                <div class="text-[10px] font-bold uppercase tracking-wider text-slate-500">{{ __('Total Freight Mass') }}</div>
                <div class="text-2xl font-black text-slate-900 font-mono mt-1">{{ number_format(round($totalCargoTonnes * 1000, 1)) }} <span class="text-xs font-normal">kg</span></div>
                <div class="text-[11px] text-slate-500 mt-0.5">{{ number_format($totalCargoTonnes, 2) }} t &bull; {{ __('Commercial cargo payload') }}</div>
            </div>
            <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-2xs">
                <div class="text-[10px] font-bold uppercase tracking-wider text-slate-500">{{ __('Total Transit Distance') }}</div>
                <div class="text-2xl font-black text-sky-600 font-mono mt-1">{{ number_format($totalDistanceKm, 0) }} <span class="text-xs font-normal">km</span></div>
                <div class="text-[11px] text-slate-500 mt-0.5">{{ __('Multimodal trade corridors') }}</div>
            </div>
            <div class="bg-white p-5 rounded-2xl border border-teal-200 bg-teal-50/20 shadow-2xs">
                <div class="text-[10px] font-bold uppercase tracking-wider text-teal-800">{{ __('Net Carbon Footprint') }}</div>
                <div class="text-2xl font-black text-teal-600 font-mono mt-1">{{ number_format($totalCo2eKg, 1) }} <span class="text-xs font-normal">kg</span></div>
                <div class="text-[11px] text-teal-700 mt-0.5">{{ __('GLEC CO₂e Equivalent') }}</div>
            </div>
        </div>

        <!-- DB-Driven Modal Share & Carbon Intensity -->
        <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-2xs">
            <h2 class="text-sm font-bold text-slate-900 uppercase tracking-wider mb-4">{{ __('Modal Transport Share & Carbon Intensity') }}</h2>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                @foreach([
                    'sea' => ['label' => __('Ocean / Sea Freight'), 'card' => 'border-sky-100 bg-sky-50/40', 'title' => 'text-sky-900', 'factor' => 'text-sky-700'],
                    'air' => ['label' => __('Air Freight'), 'card' => 'border-purple-100 bg-purple-50/40', 'title' => 'text-purple-900', 'factor' => 'text-purple-700'],
                    'land' => ['label' => __('Overland / Rail & Truck'), 'card' => 'border-emerald-100 bg-emerald-50/40', 'title' => 'text-emerald-900', 'factor' => 'text-emerald-700'],
                ] as $mKey => $mMeta)
                    @php
                        $dbFactor = $defaultFactors->get($mKey)?->factor_g_per_tonne_km;
                        $share = $modalShare->get($mKey);
                    @endphp
                    <div class="p-4 rounded-xl border {{ $mMeta['card'] }}">
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-xs font-bold {{ $mMeta['title'] }}">{{ $mMeta['label'] }}</span>
                            <span class="text-[10px] font-mono {{ $mMeta['factor'] }} font-bold">
                                {{ $dbFactor !== null ? number_format((float) $dbFactor, 2) . ' g/t-km' : 'N/A' }}
                            </span>
                        </div>
                        <div class="text-xl font-bold font-mono text-slate-800">
                            {{ number_format($share?->total_co2e ?? 0, 1) }} kg CO₂e
                        </div>
                        <div class="text-[11px] text-slate-500 mt-1">
                            {{ number_format($share?->total_distance ?? 0, 0) }} km &bull; {{ $share?->count ?? 0 }} {{ __('Legs') }}
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- Itemized Carbon Ledger Table -->
        <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-2xs">
            <div class="p-4 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-700">{{ __('Itemized Consignment & Carbon Ledger') }}</h3>
                <span class="text-xs font-mono text-slate-500">{{ $shipments->total() }} {{ __('Consignments') }}</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50/80 text-slate-500 font-bold uppercase tracking-wider text-[10px] border-b border-slate-200">
                        <tr>
                            <th class="py-3 px-4">{{ __('Tracking Number') }}</th>
                            <th class="py-3 px-4">{{ __('Cargo Description') }}</th>
                            <th class="py-3 px-4">{{ __('Route') }}</th>
                            <th class="py-3 px-4">{{ __('Service Level') }}</th>
                            <th class="py-3 px-4">{{ __('Status') }}</th>
                            <th class="py-3 px-4">{{ __('Distance (km)') }}</th>
                            <th class="py-3 px-4">{{ __('GLEC CO₂e (kg)') }}</th>
                            <th class="py-3 px-4 text-right">{{ __('Booked Date (UTC)') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700">
                        @forelse($shipments as $s)
                            <tr class="hover:bg-slate-50/70 transition-colors">
                                <td class="py-3 px-4 font-mono font-bold text-brand-sky">
                                    <a href="{{ route('shipments.show', $s->id) }}" class="hover:underline">{{ $s->tracking_number }}</a>
                                </td>
                                <td class="py-3 px-4 font-medium text-slate-800 truncate max-w-[180px]">{{ $s->cargo_description }}</td>
                                <td class="py-3 px-4 text-[11px]">{{ $s->originLocation?->city }} &rarr; {{ $s->destinationLocation?->city }}</td>
                                <td class="py-3 px-4">
                                    <span class="inline-flex px-2 py-0.5 rounded text-[10px] font-bold uppercase bg-slate-100 text-slate-700">{{ $s->serviceLevel?->code ?? 'B2B' }}</span>
                                </td>
                                <td class="py-3 px-4"><x-status-badge :status="$s->current_status" /></td>
                                <td class="py-3 px-4 font-mono text-slate-600">{{ number_format($s->total_distance_km, 1) }}</td>
                                <td class="py-3 px-4 font-mono font-bold text-teal-700">{{ number_format($s->total_estimated_co2e_kg, 2) }}</td>
                                <td class="py-3 px-4 text-right font-mono text-[11px] text-slate-500">
                                    {{ $s->created_at ? $s->created_at->copy()->setTimezone('UTC')->format('Y-m-d H:i') . ' UTC' : 'N/A' }}
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="py-8 text-center text-slate-400 text-xs">{{ __('No consignment records found in your account for selected period.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($shipments->hasPages())
                <div class="px-6 py-4 border-t border-slate-200 bg-slate-50/50 print:hidden">
                    {{ $shipments->links() }}
                </div>
            @endif
        </div>

    </div>
</x-app-layout>
