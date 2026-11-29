<x-app-layout title="{{ __('Shipment Registry') }} — EcoHorizon Global">
    <div class="space-y-6">

        <!-- Top Header -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-4 border-b border-slate-200">
            <div>
                <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">{{ __('Shipment Registry') }}</h1>
                <p class="text-sm text-slate-500 mt-1">
                    {{ __('Multimodal freight manifests, tracking references, and journey status across sea, land, and air corridors.') }}
                </p>
            </div>
            @if(auth()->user()->canManageShipments())
                <div class="flex items-center gap-3">
                    <a href="{{ route('shipments.create') }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-xs font-bold bg-brand-sky text-white hover:bg-sky-700 shadow-md shadow-sky-600/20 transition-all">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                        {{ __('Create New Shipment') }}
                    </a>
                </div>
            @endif
        </div>

        <!-- Filter & Search Panel -->
        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-2xs">
            <x-shipment-filter-bar
                :action="route('shipments.index')"
                :serviceLevels="$serviceLevels"
                :carriers="$carriers"
                :locations="$locations"
                :showServiceLevel="true"
            />
        </div>

        <!-- Shipments Data Table -->
        <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-2xs">
            <div class="overflow-x-auto w-full">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-slate-50/80 text-[10px] font-bold uppercase tracking-wider text-slate-500 border-b border-slate-200">
                            <th class="py-3 px-3">{{ __('Tracking Code') }}</th>
                            <th class="py-3 px-3">{{ __('Shipper & Consignee') }}</th>
                            <th class="py-3 px-3">{{ __('Corridor Origin & Destination') }}</th>
                            <th class="py-3 px-3">{{ __('Service Level') }}</th>
                            <th class="py-3 px-3">{{ __('Status') }}</th>
                            <th class="py-3 px-3">{{ __('Schedule (ETA)') }}</th>
                            <th class="py-3 px-3">{{ __('Carbon (CO₂e)') }}</th>
                            <th class="py-3 px-3 text-right">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($shipments as $shipment)
                            @php
                                $destTypeLabel = [
                                    'business_warehouse' => __('Business Warehouse (B2B)'),
                                    'fulfillment_center' => __('Fulfillment Center'),
                                    'seaport_terminal' => __('Seaport Container Terminal'),
                                    'airport_terminal' => __('Airport Cargo Terminal'),
                                ][$shipment->destination_type] ?? ucwords(str_replace('_', ' ', (string) $shipment->destination_type));
                            @endphp
                            <tr class="hover:bg-slate-50/80 transition-colors">
                                <!-- Tracking Code -->
                                <td class="py-3 px-3 font-mono font-bold text-slate-900 whitespace-nowrap">
                                    <a href="{{ route('shipments.show', $shipment->id) }}" class="text-brand-sky hover:underline">
                                        {{ $shipment->tracking_number }}
                                    </a>
                                    <span class="block text-[10px] font-normal text-slate-400 font-sans truncate max-w-[140px]" title="{{ $shipment->cargo_description }}">
                                        {{ $shipment->cargo_description }}
                                    </span>
                                </td>

                                <!-- Parties -->
                                <td class="py-3 px-3">
                                    <div class="font-semibold text-slate-900 truncate max-w-[130px]" title="{{ $shipment->sender_business_name }}">
                                        {{ $shipment->sender_business_name }}
                                    </div>
                                    <div class="text-[11px] text-slate-500 truncate max-w-[130px]" title="{{ $shipment->receiver_business_name }}">
                                        &darr; {{ $shipment->receiver_business_name }}
                                    </div>
                                </td>

                                <!-- Corridor -->
                                <td class="py-3 px-3">
                                    <div class="font-medium text-slate-800 truncate max-w-[150px]" title="{{ $shipment->originLocation->name }} → {{ $shipment->destinationLocation->name }}">
                                        {{ $shipment->originLocation->city }} &rarr; {{ $shipment->destinationLocation->city }}
                                    </div>
                                    <div class="text-[10px] text-slate-400">
                                        {{ $destTypeLabel }}
                                    </div>
                                </td>

                                <!-- Service Level -->
                                <td class="py-3 px-3">
                                    <span class="inline-flex px-2 py-0.5 rounded text-[10px] font-semibold bg-slate-100 text-slate-800 whitespace-nowrap">
                                        {{ __($shipment->serviceLevel->name) }}
                                    </span>
                                </td>

                                <!-- Status -->
                                <td class="py-3 px-3 whitespace-nowrap">
                                    <x-status-badge :status="$shipment->current_status" />
                                </td>

                                <!-- ETA -->
                                <td class="py-3 px-3 font-mono text-slate-700 whitespace-nowrap">
                                    <div>{{ $shipment->eta ? $shipment->eta->format('M d, Y H:i') . ' UTC' : __('Pending') }}</div>
                                    @if($shipment->isDelayed())
                                        <span class="text-[10px] text-amber-600 font-bold block">{{ __('Delayed') }}</span>
                                    @endif
                                </td>

                                <!-- Carbon -->
                                <td class="py-3 px-3 font-mono font-medium text-emerald-700 whitespace-nowrap">
                                    {{ number_format($shipment->total_estimated_co2e_kg, 1) }} kg
                                    <span class="block text-[10px] text-slate-400 font-sans">
                                        {{ number_format($shipment->total_distance_km) }} km
                                    </span>
                                </td>

                                <!-- Action Buttons -->
                                <td class="py-3 px-3 text-right whitespace-nowrap">
                                    <div class="flex items-center justify-end gap-1.5">
                                        <a href="{{ route('shipments.show', $shipment->id) }}"
                                            class="px-2.5 py-1 rounded-lg text-xs font-semibold bg-brand-sky text-white hover:bg-sky-700 transition-colors shadow-2xs">
                                            {{ __('Cockpit') }}
                                        </a>
                                        <a href="{{ route('track.show', $shipment->tracking_number) }}" target="_blank"
                                            class="p-1 rounded-lg text-slate-400 hover:text-brand-sky hover:bg-slate-100 transition-colors" title="{{ __('Public Tracking Page') }}">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="py-12 text-center text-slate-400 text-xs">
                                    {{ __('No shipments match your current criteria.') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($shipments->hasPages())
                <div class="px-6 py-4 border-t border-slate-200">
                    {{ $shipments->links() }}
                </div>
            @endif
        </div>

    </div>
</x-app-layout>
