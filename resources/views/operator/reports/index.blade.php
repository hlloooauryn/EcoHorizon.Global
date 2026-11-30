<x-app-layout :title="__('Operational Dispatch & SLA Report — EcoHorizon Global')">
    <x-slot:header>
        {{ __('SLA Reports') }}
    </x-slot:header>

    <div class="space-y-6">

        <!-- Export & Print Bar (Hidden on print) -->
        <div class="flex flex-wrap items-center justify-between gap-4 print:hidden">
            <div>
                <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">{{ __('Operational Dispatch & SLA Performance Report') }}</h1>
                <p class="text-xs text-slate-500 mt-0.5">{{ __('Official carrier SLA adherence, exception root-cause breakdown, and UTC dispatch ledger.') }}</p>
            </div>
            <div class="flex items-center gap-2.5">
                <a href="{{ route('operator.reports.export-csv', request()->query()) }}"
                   class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs font-bold bg-emerald-600 text-white hover:bg-emerald-700 shadow-xs transition-all">
                    <span>{{ __('Export CSV') }}</span>
                </a>
                <button type="button" onclick="window.print()"
                        class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs font-bold bg-brand-sky text-white hover:bg-sky-700 shadow-xs transition-all cursor-pointer">
                    <span>{{ __('Print / PDF') }}</span>
                </button>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200/90 p-6 sm:p-8 shadow-xs print:border-none print:shadow-none print:p-0">

            <!-- Clean Organization Letterhead -->
            <div class="border-b-2 border-brand-sky/30 pb-6 mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div class="flex items-center gap-3">
                    <div class="w-12 h-12 rounded-xl bg-gradient-to-br from-[#0284C7] via-[#0891B2] to-[#0D9488] text-white flex items-center justify-center font-extrabold text-xl font-mono shadow-sm">
                        EHG
                    </div>
                    <div>
                        <div class="text-xl font-black tracking-tight text-slate-900 uppercase">EcoHorizon Global</div>
                        <div class="text-xs font-medium text-slate-500">{{ __('Multimodal Freight Visibility & GLEC Carbon Intelligence Network') }}</div>
                    </div>
                </div>

                <div class="text-left sm:text-right font-mono text-xs text-slate-600">
                    <div><strong>{{ __('Doc Ref') }}:</strong> EHG-OPS-{{ now('UTC')->format('Ymd') }}-{{ str_pad((string) auth()->id(), 4, '0', STR_PAD_LEFT) }}</div>
                    <div><strong>{{ __('Generated') }}:</strong> {{ now('UTC')->format('Y-m-d H:i:s') }} UTC</div>
                    <div><strong>{{ __('Officer') }}:</strong> {{ auth()->user()->name }} ({{ __(auth()->user()->role_display_name) }})</div>
                </div>
            </div>

            <!-- Consistent Date Range Filter Bar -->
            <form action="{{ route('operator.reports.index') }}" method="GET" class="mb-6 p-4 rounded-xl bg-slate-50 border border-slate-200 flex flex-wrap items-center justify-between gap-4 text-xs print:hidden">
                <div class="flex flex-wrap items-center gap-3">
                    <span class="font-bold text-slate-700">{{ __('Reporting Period') }}:</span>
                    <div class="flex items-center gap-2">
                        <label class="text-slate-500">{{ __('From') }}:</label>
                        <input type="date" name="start_date" value="{{ $startDate }}" class="py-1.5 px-3 rounded-lg border border-slate-300 text-xs bg-white">
                    </div>
                    <div class="flex items-center gap-2">
                        <label class="text-slate-500">{{ __('To') }}:</label>
                        <input type="date" name="end_date" value="{{ $endDate }}" class="py-1.5 px-3 rounded-lg border border-slate-300 text-xs bg-white">
                    </div>
                    <button type="submit" class="px-3.5 py-1.5 rounded-lg font-bold bg-brand-sky text-white hover:bg-sky-700 transition-colors cursor-pointer">
                        {{ __('Filter Period') }}
                    </button>
                    <a href="{{ route('operator.reports.index', ['all_time' => 1]) }}" class="px-3 py-1.5 rounded-lg font-semibold bg-white border border-slate-300 text-slate-700 hover:bg-slate-100">
                        {{ __('All Time') }}
                    </a>
                </div>
                <div class="text-slate-500 text-[11px] font-mono">
                    @if($isAllTime)
                        {{ __('Showing all historical records (UTC)') }}
                    @else
                        {{ __('Showing records from') }} <strong class="text-slate-700">{{ $startDate }}</strong> {{ __('to') }} <strong class="text-slate-700">{{ $endDate }}</strong> (UTC)
                    @endif
                </div>
            </form>

            <!-- Key SLA Metrics -->
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 mb-8">
                <div class="p-4 rounded-xl border border-slate-200 bg-slate-50/70">
                    <div class="text-[10px] font-bold uppercase tracking-wider text-slate-500">{{ __('Total Dispatches') }}</div>
                    <div class="text-2xl font-black text-slate-900 font-mono mt-1">{{ $totalDispatches }}</div>
                    <div class="text-[11px] text-slate-500 mt-0.5">{{ number_format(round($totalCargoTonnes * 1000)) }} kg ({{ number_format($totalCargoTonnes, 2) }} t) / {{ number_format($totalDistanceKm, 0) }} km</div>
                </div>

                <div class="p-4 rounded-xl border border-emerald-200 bg-emerald-50/40">
                    <div class="text-[10px] font-bold uppercase tracking-wider text-emerald-800">{{ __('On-Time SLA Rate') }}</div>
                    <div class="text-2xl font-black text-emerald-600 font-mono mt-1">{{ $onTimeRate }}%</div>
                    <div class="text-[11px] text-emerald-700 mt-0.5">{{ __('Actual period adherence') }}</div>
                </div>

                <div class="p-4 rounded-xl border border-blue-200 bg-blue-50/40">
                    <div class="text-[10px] font-bold uppercase tracking-wider text-blue-800">{{ __('Successful Deliveries') }}</div>
                    <div class="text-2xl font-black text-blue-600 font-mono mt-1">{{ $deliveredCount }}</div>
                    <div class="text-[11px] text-blue-700 mt-0.5">{{ __('Verified dock receipts') }}</div>
                </div>

                <div class="p-4 rounded-xl border border-amber-200 bg-amber-50/40">
                    <div class="text-[10px] font-bold uppercase tracking-wider text-amber-800">{{ __('Exception Resolution') }}</div>
                    <div class="text-2xl font-black text-amber-700 font-mono mt-1">{{ $resolutionRate }}%</div>
                    <div class="text-[11px] text-amber-800 mt-0.5">{{ $resolvedExceptions }} {{ __('resolved of') }} {{ $totalExceptions }} {{ __('total') }}</div>
                </div>
            </div>

            <!-- 3-Panel Fixed-Height Layout (Left 4/12 stacked 2x h-72 + Right 8/12 wide registry) -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 mb-8 items-start">

                <!-- LEFT COLUMN (4/12): Carrier Activity (Top) & Root Cause (Bottom) -->
                <div class="lg:col-span-4 flex flex-col gap-5">
                    <div class="rounded-xl border border-slate-200 overflow-hidden bg-white">
                        <div class="px-4 py-3 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
                            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-800">{{ __('Carrier Activity & Leg Share') }}</h3>
                            <span class="text-[10px] font-mono text-slate-500">{{ $carrierStats->count() }} {{ __('Carriers') }}</span>
                        </div>
                        <div class="h-72 overflow-y-auto p-3.5 space-y-2">
                            @forelse($carrierStats as $cs)
                                <div class="p-2.5 rounded-lg bg-slate-50 flex items-center justify-between gap-2 text-xs">
                                    <div class="min-w-0">
                                        <div class="font-bold text-slate-800 truncate" title="{{ $cs->carrier_name }}">{{ $cs->carrier_name }}</div>
                                        <div class="text-[10px] text-slate-500">{{ number_format($cs->total_distance, 0) }} km {{ __('transit distance') }}</div>
                                    </div>
                                    <span class="shrink-0 font-mono font-bold text-brand-sky bg-sky-50 px-2 py-0.5 rounded border border-sky-100 text-[10px]">
                                        {{ $cs->total_legs }} {{ __('Legs') }}
                                    </span>
                                </div>
                            @empty
                                <div class="py-8 text-center text-slate-400 text-xs">{{ __('No carrier transport legs recorded.') }}</div>
                            @endforelse
                        </div>
                    </div>

                    <div class="rounded-xl border border-slate-200 overflow-hidden bg-white">
                        <div class="px-4 py-3 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
                            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-800">{{ __('Exception Root-Cause Breakdown') }}</h3>
                            <span class="text-[10px] font-mono text-slate-500">{{ $totalExceptions }} {{ __('Events') }}</span>
                        </div>
                        <div class="h-72 overflow-y-auto p-3.5 space-y-2">
                            @forelse($rootCauses as $rc)
                                <div class="p-2.5 rounded-lg bg-slate-50 flex items-center justify-between gap-2 text-xs">
                                    <span class="font-medium text-slate-700 truncate">{{ $rc->label }}</span>
                                    <span class="shrink-0 font-mono font-bold text-slate-900 bg-white px-2 py-0.5 rounded border border-slate-200">{{ $rc->count }}</span>
                                </div>
                            @empty
                                <div class="py-8 text-center text-slate-400 text-xs">{{ __('No disruptions recorded in this period.') }}</div>
                            @endforelse
                        </div>
                    </div>
                </div>

                <!-- RIGHT COLUMN (8/12): Wider Scrollable Itemized Dispatch Registry -->
                <div class="lg:col-span-8 border border-slate-200 rounded-xl overflow-hidden bg-white flex flex-col">
                    <div class="px-4 py-3 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
                        <span class="text-xs font-bold uppercase tracking-wider text-slate-700">{{ __('Itemized Dispatch Registry') }}</span>
                        <span class="text-xs font-mono text-slate-500">{{ $shipments->total() }} {{ __('Records') }}</span>
                    </div>
                    <div class="h-[626px] overflow-y-auto overflow-x-auto">
                        <table class="w-full text-left text-xs">
                            <thead class="bg-slate-50/95 text-slate-600 font-bold uppercase tracking-wider text-[10px] border-b border-slate-200 sticky top-0 z-10">
                                <tr>
                                    <th class="py-2.5 px-3">#</th>
                                    <th class="py-2.5 px-3">{{ __('Tracking Number') }}</th>
                                    <th class="py-2.5 px-3">{{ __('Client / Consignee') }}</th>
                                    <th class="py-2.5 px-3">{{ __('Route Corridor') }}</th>
                                    <th class="py-2.5 px-3">{{ __('Service Level') }}</th>
                                    <th class="py-2.5 px-3">{{ __('Weight (kg)') }}</th>
                                    <th class="py-2.5 px-3">{{ __('Status') }}</th>
                                    <th class="py-2.5 px-3">{{ __('Target ETA (UTC)') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 text-slate-700">
                                @forelse($shipments as $index => $s)
                                    <tr class="hover:bg-slate-50/60">
                                        <td class="py-2 px-3 font-mono text-[11px] text-slate-400">{{ $shipments->firstItem() + $index }}</td>
                                        <td class="py-2 px-3 font-mono font-bold text-slate-900 whitespace-nowrap">{{ $s->tracking_number }}</td>
                                        <td class="py-2 px-3 truncate max-w-[140px] font-medium">{{ $s->customer?->company_name ?? $s->receiver_business_name }}</td>
                                        <td class="py-2 px-3 text-[11px] whitespace-nowrap">{{ $s->originLocation?->city }} &rarr; {{ $s->destinationLocation?->city }}</td>
                                        <td class="py-2 px-3 font-semibold text-[11px]">{{ __($s->serviceLevel?->name ?? 'B2B / Warehouse Delivery') }}</td>
                                        <td class="py-2 px-3 font-mono whitespace-nowrap">{{ number_format(round($s->cargo_weight_tonnes * 1000, 1)) }} kg</td>
                                        <td class="py-2 px-3"><x-status-badge :status="$s->current_status" /></td>
                                        <td class="py-2 px-3 font-mono text-[11px] whitespace-nowrap">{{ $s->eta ? $s->eta->copy()->setTimezone('UTC')->format('Y-m-d H:i') . ' UTC' : __('TBD') }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="8" class="py-8 text-center text-slate-400 text-xs">{{ __('No dispatch records found.') }}</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    @if($shipments->hasPages())
                        <div class="px-5 py-3 border-t border-slate-200 bg-slate-50/50 print:hidden">
                            {{ $shipments->links() }}
                        </div>
                    @endif
                </div>

            </div>

            <!-- Clean Officer Sign-Off -->
            <div class="mt-10 pt-6 border-t border-slate-200 grid grid-cols-1 sm:grid-cols-2 gap-8 text-xs text-slate-600">
                <div>
                    <div class="font-bold text-slate-800 uppercase tracking-wider text-[11px] mb-1">{{ __('Prepared By (Operations Officer)') }}</div>
                    <div class="h-12 border-b border-dashed border-slate-300 flex items-end pb-1 font-mono text-slate-600">
                        {{ auth()->user()->name }} &bull; {{ __(auth()->user()->role_display_name) }}
                    </div>
                    <div class="text-[10px] text-slate-400 mt-1">{{ __('EcoHorizon Global Operations Desk') }}</div>
                </div>
                <div>
                    <div class="font-bold text-slate-800 uppercase tracking-wider text-[11px] mb-1">{{ __('Verification Standard') }}</div>
                    <div class="h-12 border-b border-dashed border-slate-300 flex items-end pb-1 font-mono text-slate-500">
                        {{ __('GLEC Framework v3.0 / ISO 14083') }}
                    </div>
                    <div class="text-[10px] text-slate-400 mt-1">{{ __('All timestamps normalized to UTC') }}</div>
                </div>
            </div>

        </div>
    </div>
</x-app-layout>
