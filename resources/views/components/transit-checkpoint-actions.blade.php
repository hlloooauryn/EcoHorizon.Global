@props(['shipment'])

@if(auth()->user()?->canManageShipments() && !$shipment->isDelivered() && !$shipment->isCancelled())
    @php
        $legs = $shipment->transportLegs->sortBy('sequence_number')->values();
        $firstLeg = $legs->first();
        $currentLegIdx = $legs->search(fn($l) => $l->status !== 'COMPLETED');
        $currentLeg = $currentLegIdx !== false ? $legs[$currentLegIdx] : null;
        $nextLeg = ($currentLegIdx !== false && isset($legs[$currentLegIdx + 1])) ? $legs[$currentLegIdx + 1] : null;

        $originCountry = $shipment->originLocation?->country ?? '';
        $destCountry = $shipment->destinationLocation?->country ?? '';
        $isCrossBorder = $originCountry !== '' && $destCountry !== '' && strcasecmp($originCountry, $destCountry) !== 0;

        $legDestCountry = $currentLeg?->destinationLocation?->country ?? $destCountry;
        $isEnteringDestCountry = $currentLeg && (strcasecmp($legDestCountry, $destCountry) === 0 || !$nextLeg);
        $serviceCode = $shipment->serviceLevel?->code ?? 'B2B';
        $requiresLastMile = !in_array($serviceCode, ['DOOR_TO_PORT', 'PORT_TO_PORT'], true) || (bool) $nextLeg;
    @endphp

    <div class="bg-white p-5 rounded-2xl border border-sky-200 shadow-2xs space-y-4" x-data="{ issueOpen: false }">
        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
            <div>
                <h3 class="text-xs font-bold text-slate-900 uppercase tracking-wider flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full bg-brand-sky animate-pulse"></span>
                    {{ __('Quick Checkpoint & Customs Actions') }}
                </h3>
                <p class="text-[11px] text-slate-500 mt-0.5">
                    @if($currentLeg)
                        {{ __('Active Leg') }} #{{ $currentLeg->sequence_number }}:
                        <strong class="text-slate-700">{{ $currentLeg->originLocation?->city ?? $currentLeg->originLocation?->name }}</strong>
                        &rarr;
                        <strong class="text-slate-700">{{ $currentLeg->destinationLocation?->city ?? $currentLeg->destinationLocation?->name }}</strong>
                    @else
                        {{ __('All transport legs completed. Ready for final handover confirmation.') }}
                    @endif
                </p>
            </div>
            <x-status-badge :status="$shipment->current_status" />
        </div>

        @if($shipment->activeExceptions->count() > 0)
            <div class="p-3 rounded-xl bg-amber-50 border border-amber-200 text-xs text-amber-900">
                <strong>{{ __('Active Disruption Hold:') }}</strong> {{ __('Resolve the active exception below before advancing transit checkpoints.') }}
            </div>
        @else
            <div class="flex flex-wrap items-center gap-2.5">
                @if($shipment->current_status === 'CREATED')
                    <!-- Step: Confirm Booking -->
                    <form action="{{ route('tracking-events.store', $shipment->id) }}" method="POST">
                        @csrf
                        <input type="hidden" name="event_type" value="BOOKED">
                        <input type="hidden" name="new_status" value="BOOKED">
                        <input type="hidden" name="event_time" value="{{ now()->format('Y-m-d H:i:s') }}">
                        <input type="hidden" name="location_name" value="{{ $shipment->originLocation?->name ?? 'Origin Facility' }}">
                        <input type="hidden" name="latitude" value="{{ $shipment->originLocation?->latitude }}">
                        <input type="hidden" name="longitude" value="{{ $shipment->originLocation?->longitude }}">
                        <input type="hidden" name="description" value="Consignment booking confirmed and carrier allocation locked.">
                        <button type="submit" class="cursor-pointer px-4 py-2 rounded-xl text-xs font-bold bg-brand-sky hover:bg-sky-700 text-white shadow-xs transition-all">
                            ✓ {{ __('Confirm Booking (Booked)') }}
                        </button>
                    </form>
                @elseif($shipment->current_status === 'BOOKED')
                    <!-- Step: Confirm Origin Pickup -->
                    <form action="{{ route('tracking-events.store', $shipment->id) }}" method="POST">
                        @csrf
                        <input type="hidden" name="transport_leg_id" value="{{ $firstLeg?->id }}">
                        <input type="hidden" name="event_type" value="PICKUP">
                        <input type="hidden" name="new_status" value="PICKED_UP">
                        <input type="hidden" name="event_time" value="{{ now()->format('Y-m-d H:i:s') }}">
                        <input type="hidden" name="location_name" value="{{ $shipment->originLocation?->name ?? 'Origin Facility' }}">
                        <input type="hidden" name="latitude" value="{{ $shipment->originLocation?->latitude }}">
                        <input type="hidden" name="longitude" value="{{ $shipment->originLocation?->longitude }}">
                        <input type="hidden" name="description" value="Cargo collected from shipper and staged for departure.">
                        <button type="submit" class="cursor-pointer px-4 py-2 rounded-xl text-xs font-bold bg-brand-sky hover:bg-sky-700 text-white shadow-xs transition-all">
                            ✓ {{ __('Confirm Origin Pickup (Picked Up)') }}
                        </button>
                    </form>
                @elseif($currentLeg && $currentLeg->status === 'PENDING')
                    <!-- Step: Depart Current Leg -->
                    <form action="{{ route('tracking-events.store', $shipment->id) }}" method="POST">
                        @csrf
                        <input type="hidden" name="transport_leg_id" value="{{ $currentLeg->id }}">
                        <input type="hidden" name="event_type" value="DEPARTURE">
                        <input type="hidden" name="new_status" value="IN_TRANSIT">
                        <input type="hidden" name="event_time" value="{{ now()->format('Y-m-d H:i:s') }}">
                        <input type="hidden" name="location_name" value="{{ $currentLeg->originLocation?->name ?? 'Origin Terminal' }}">
                        <input type="hidden" name="latitude" value="{{ $currentLeg->originLocation?->latitude }}">
                        <input type="hidden" name="longitude" value="{{ $currentLeg->originLocation?->longitude }}">
                        <input type="hidden" name="description" value="Departed {{ $currentLeg->originLocation?->city }} toward {{ $currentLeg->destinationLocation?->city }} via {{ $currentLeg->carrier_name }}.">
                        <button type="submit" class="cursor-pointer px-4 py-2 rounded-xl text-xs font-bold bg-brand-sky hover:bg-sky-700 text-white shadow-xs transition-all">
                            🚀 {{ __('Dispatch to :dest', ['dest' => $currentLeg->destinationLocation?->city ?? $currentLeg->destinationLocation?->name]) }}
                        </button>
                    </form>
                @elseif($currentLeg && $currentLeg->status === 'IN_TRANSIT')
                    @if(!$isEnteringDestCountry && $nextLeg)
                        <!-- Intermediate Transit Hub (Not destination country yet): No import customs -->
                        <form action="{{ route('tracking-events.store', $shipment->id) }}" method="POST">
                            @csrf
                            <input type="hidden" name="transport_leg_id" value="{{ $currentLeg->id }}">
                            <input type="hidden" name="event_type" value="ARRIVED_HUB">
                            <input type="hidden" name="new_status" value="ARRIVED_AT_TRANSIT_HUB">
                            <input type="hidden" name="event_time" value="{{ now()->format('Y-m-d H:i:s') }}">
                            <input type="hidden" name="location_name" value="{{ $currentLeg->destinationLocation?->name ?? 'Transit Hub' }}">
                            <input type="hidden" name="latitude" value="{{ $currentLeg->destinationLocation?->latitude }}">
                            <input type="hidden" name="longitude" value="{{ $currentLeg->destinationLocation?->longitude }}">
                            <input type="hidden" name="description" value="Arrived at intermediate transit hub {{ $currentLeg->destinationLocation?->name }} for next leg relay.">
                            <button type="submit" class="cursor-pointer px-4 py-2 rounded-xl text-xs font-bold bg-teal-600 hover:bg-teal-700 text-white shadow-xs transition-all">
                                ✓ {{ __('Confirm Arrival at :hub', ['hub' => $currentLeg->destinationLocation?->city ?? __('Transit Hub')]) }}
                            </button>
                        </form>
                    @elseif($isCrossBorder && !in_array($shipment->current_status, ['OUT_FOR_DELIVERY', 'AWAITING_CUSTOMER_PICKUP'], true))
                        <!-- Entering Destination Country: Customs Clearance Gate -->
                        <form action="{{ route('tracking-events.store', $shipment->id) }}" method="POST">
                            @csrf
                            <input type="hidden" name="transport_leg_id" value="{{ $currentLeg->id }}">
                            <input type="hidden" name="event_type" value="CUSTOMS_CLEARED">
                            <input type="hidden" name="new_status" value="{{ $requiresLastMile ? 'OUT_FOR_DELIVERY' : 'AWAITING_CUSTOMER_PICKUP' }}">
                            <input type="hidden" name="event_time" value="{{ now()->format('Y-m-d H:i:s') }}">
                            <input type="hidden" name="location_name" value="{{ $currentLeg->destinationLocation?->name ?? 'Destination Customs Gateway' }}">
                            <input type="hidden" name="latitude" value="{{ $currentLeg->destinationLocation?->latitude }}">
                            <input type="hidden" name="longitude" value="{{ $currentLeg->destinationLocation?->longitude }}">
                            <input type="hidden" name="description" value="Import customs clearance approved. {{ $requiresLastMile ? 'Proceeding to final-mile handover.' : 'Ready for consignee terminal collection.' }}">
                            <button type="submit" class="cursor-pointer px-4 py-2 rounded-xl text-xs font-bold bg-emerald-600 hover:bg-emerald-700 text-white shadow-xs transition-all">
                                ✓ {{ __('Customs Cleared') }} &rarr; {{ $requiresLastMile ? __('Dispatch Final Mile') : __('Ready for Pickup') }}
                            </button>
                        </form>

                        <form action="{{ route('exceptions.store', $shipment->id) }}" method="POST">
                            @csrf
                            <input type="hidden" name="transport_leg_id" value="{{ $currentLeg->id }}">
                            <input type="hidden" name="category" value="CUSTOMS_HOLD">
                            <input type="hidden" name="severity" value="medium">
                            <input type="hidden" name="impact_on_eta_hours" value="24">
                            <input type="hidden" name="description" value="Consignment held at {{ $currentLeg->destinationLocation?->name }} customs gateway for inspection and document verification.">
                            <input type="hidden" name="action_taken" value="Customs broker reviewing commercial invoice and packing manifest.">
                            <button type="submit" class="cursor-pointer px-3.5 py-2 rounded-xl text-xs font-bold bg-amber-500 hover:bg-amber-600 text-white shadow-xs transition-all">
                                ⚠ {{ __('Customs Hold') }}
                            </button>
                        </form>
                    @else
                        <!-- Domestic final leg or terminal ready -->
                        <form action="{{ route('tracking-events.store', $shipment->id) }}" method="POST">
                            @csrf
                            <input type="hidden" name="transport_leg_id" value="{{ $currentLeg->id }}">
                            <input type="hidden" name="event_type" value="{{ $requiresLastMile ? 'OUT_FOR_DELIVERY' : 'AWAITING_PICKUP' }}">
                            <input type="hidden" name="new_status" value="{{ $requiresLastMile ? 'OUT_FOR_DELIVERY' : 'AWAITING_CUSTOMER_PICKUP' }}">
                            <input type="hidden" name="event_time" value="{{ now()->format('Y-m-d H:i:s') }}">
                            <input type="hidden" name="location_name" value="{{ $currentLeg->destinationLocation?->name ?? 'Destination Hub' }}">
                            <input type="hidden" name="latitude" value="{{ $currentLeg->destinationLocation?->latitude }}">
                            <input type="hidden" name="longitude" value="{{ $currentLeg->destinationLocation?->longitude }}">
                            <input type="hidden" name="description" value="Arrived at destination corridor and staged for final customer handover.">
                            <button type="submit" class="cursor-pointer px-4 py-2 rounded-xl text-xs font-bold bg-brand-sky hover:bg-sky-700 text-white shadow-xs transition-all">
                                ✓ {{ $requiresLastMile ? __('Dispatch Final Mile Delivery') : __('Mark Ready for Terminal Pickup') }}
                            </button>
                        </form>
                    @endif
                @endif

                <!-- Quick + Issue Button -->
                <button type="button" @click="issueOpen = !issueOpen"
                        class="cursor-pointer px-3 py-2 rounded-xl text-xs font-semibold bg-amber-50 text-amber-800 border border-amber-200 hover:bg-amber-100 transition-colors">
                    + {{ __('Report Issue Here') }}
                </button>
            </div>

            <!-- Collapsible 4-Preset Quick Issue Form -->
            <div x-cloak x-show="issueOpen" class="p-3.5 rounded-xl bg-amber-50/70 border border-amber-200 space-y-3">
                <div class="text-[11px] font-bold text-amber-900 uppercase tracking-wider">{{ __('Quick Exception Presets') }}</div>
                <form action="{{ route('exceptions.store', $shipment->id) }}" method="POST" class="space-y-2.5">
                    @csrf
                    <input type="hidden" name="transport_leg_id" value="{{ $currentLeg?->id }}">
                    <div class="grid grid-cols-2 gap-2">
                        <select name="category" required class="py-1.5 px-2.5 text-xs rounded-lg border border-amber-300 bg-white">
                            <option value="PORT_CONGESTION">{{ __('Port Congestion') }}</option>
                            <option value="WEATHER_DELAY">{{ __('Weather Delay') }}</option>
                            <option value="CUSTOMS_HOLD">{{ __('Customs Hold') }}</option>
                            <option value="DOCUMENTATION_ISSUE">{{ __('Documentation Issue') }}</option>
                            <option value="DAMAGED">{{ __('Damaged Cargo') }}</option>
                            <option value="MISROUTED">{{ __('Corridor Diversion / Reroute') }}</option>
                        </select>
                        <select name="severity" required class="py-1.5 px-2.5 text-xs rounded-lg border border-amber-300 bg-white">
                            <option value="low">{{ __('Low (+6h)') }}</option>
                            <option value="medium" selected>{{ __('Medium (+24h)') }}</option>
                            <option value="high">{{ __('High (+48h)') }}</option>
                            <option value="critical">{{ __('Critical (+72h)') }}</option>
                        </select>
                    </div>
                    <input type="hidden" name="impact_on_eta_hours" value="24">
                    <input type="text" name="description" required
                           placeholder="{{ __('Brief note on disruption at this checkpoint...') }}"
                           class="w-full py-1.5 px-2.5 text-xs rounded-lg border border-amber-300 bg-white">
                    <div class="flex justify-end gap-2">
                        <button type="button" @click="issueOpen = false" class="px-3 py-1 rounded-lg text-xs font-semibold bg-white border border-slate-200 text-slate-600 cursor-pointer">{{ __('Cancel') }}</button>
                        <button type="submit" class="px-3.5 py-1 rounded-lg text-xs font-bold bg-amber-600 hover:bg-amber-700 text-white cursor-pointer">{{ __('Submit Issue') }}</button>
                    </div>
                </form>
            </div>
        @endif
    </div>
@endif
