@props([
    'action',
    'serviceLevels' => collect(),
    'carriers' => collect(),
    'locations' => collect(),
    'showServiceLevel' => true,
])

@php
    $filterKeys = ['search', 'status', 'service_level_id', 'destination_type', 'exception_status', 'carrier', 'origin_location_id', 'destination_location_id', 'start_date', 'end_date', 'delayed', 'sort'];
    $hasAdvanced = request()->hasAny(['carrier', 'origin_location_id', 'destination_location_id', 'start_date', 'end_date', 'delayed', 'sort']);
@endphp

<div x-data="{ showAdvanced: {{ $hasAdvanced ? 'true' : 'false' }} }" class="space-y-3">
    <form action="{{ $action }}" method="GET" class="space-y-3">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-2.5 items-center">
            <!-- Search -->
            <div class="{{ $showServiceLevel ? 'lg:col-span-4' : 'lg:col-span-5' }} relative">
                <input type="text" name="search" value="{{ request('search') }}"
                       placeholder="{{ __('Search tracking #, item, HS code, shipper, or consignee...') }}"
                       class="w-full pl-9 pr-3 py-2 text-xs rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-brand-sky bg-slate-50 focus:bg-white">
                <svg class="w-4 h-4 text-slate-400 absolute left-3 top-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
            </div>

            <!-- Status -->
            <div class="lg:col-span-2">
                <select name="status" class="w-full py-2 px-3 text-xs rounded-xl border border-slate-300 bg-slate-50 focus:outline-none focus:ring-2 focus:ring-brand-sky">
                    <option value="">{{ __('All Statuses') }}</option>
                    @foreach([
                        'CREATED' => 'Created',
                        'BOOKED' => 'Booked',
                        'PICKED_UP' => 'Picked Up',
                        'IN_TRANSIT' => 'In Transit',
                        'ARRIVED_AT_TRANSIT_HUB' => 'At Transit Hub',
                        'ARRIVED_AT_DESTINATION_TERMINAL' => 'At Destination Terminal',
                        'CUSTOMS_CLEARANCE' => 'Customs Clearance',
                        'AWAITING_CUSTOMER_PICKUP' => 'Awaiting Pickup',
                        'OUT_FOR_DELIVERY' => 'Out for Delivery',
                        'DELIVERED' => 'Delivered',
                        'DELAYED' => 'Delayed',
                        'DELIVERY_EXCEPTION' => 'Exception Active',
                    ] as $sKey => $sLabel)
                        <option value="{{ $sKey }}" {{ request('status') === $sKey ? 'selected' : '' }}>{{ __($sLabel) }}</option>
                    @endforeach
                </select>
            </div>

            @if($showServiceLevel)
                <!-- Service Level -->
                <div class="lg:col-span-2">
                    <select name="service_level_id" class="w-full py-2 px-3 text-xs rounded-xl border border-slate-300 bg-slate-50 focus:outline-none focus:ring-2 focus:ring-brand-sky">
                        <option value="">{{ __('All Service Levels') }}</option>
                        @foreach($serviceLevels as $sl)
                            <option value="{{ $sl->id }}" {{ (string) request('service_level_id') === (string) $sl->id ? 'selected' : '' }}>
                                {{ $sl->code }} ({{ __($sl->name) }})
                            </option>
                        @endforeach
                    </select>
                </div>
            @endif

            <!-- Sort -->
            <div class="{{ $showServiceLevel ? 'lg:col-span-2' : 'lg:col-span-2' }}">
                <select name="sort" class="w-full py-2 px-3 text-xs rounded-xl border border-slate-300 bg-slate-50 focus:outline-none focus:ring-2 focus:ring-brand-sky">
                    <option value="newest" {{ request('sort', 'newest') === 'newest' ? 'selected' : '' }}>{{ __('Sort: Newest') }}</option>
                    <option value="oldest" {{ request('sort') === 'oldest' ? 'selected' : '' }}>{{ __('Sort: Oldest') }}</option>
                    <option value="eta_asc" {{ request('sort') === 'eta_asc' ? 'selected' : '' }}>{{ __('Sort: Earliest ETA') }}</option>
                    <option value="eta_desc" {{ request('sort') === 'eta_desc' ? 'selected' : '' }}>{{ __('Sort: Latest ETA') }}</option>
                    <option value="weight_desc" {{ request('sort') === 'weight_desc' ? 'selected' : '' }}>{{ __('Sort: Heaviest Cargo') }}</option>
                    <option value="status" {{ request('sort') === 'status' ? 'selected' : '' }}>{{ __('Sort: Status') }}</option>
                </select>
            </div>

            <!-- Buttons -->
            <div class="{{ $showServiceLevel ? 'lg:col-span-2' : 'lg:col-span-3' }} flex items-center gap-1.5">
                <button type="submit" class="flex-1 px-3.5 py-2 rounded-xl text-xs font-bold bg-brand-sky text-white hover:bg-sky-700 transition-colors cursor-pointer">
                    {{ __('Filter') }}
                </button>
                <button type="button" @click="showAdvanced = !showAdvanced"
                        class="px-2.5 py-2 rounded-xl text-xs font-semibold border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 cursor-pointer"
                        title="{{ __('More Filters') }}">
                    <span x-text="showAdvanced ? '−' : '+'">+</span>
                </button>
                @if(request()->hasAny($filterKeys))
                    <a href="{{ $action }}" class="px-2.5 py-2 rounded-xl text-xs font-semibold bg-slate-100 hover:bg-slate-200 text-slate-700">
                        {{ __('Reset') }}
                    </a>
                @endif
            </div>
        </div>

        <!-- Extended Server Filters: Carrier, Origin, Destination, Date Range, Delay Status -->
        <div x-cloak x-show="showAdvanced" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-2.5 pt-2 border-t border-slate-100">
            <div>
                <label class="block text-[10px] font-bold uppercase text-slate-400 mb-1">{{ __('Carrier') }}</label>
                <select name="carrier" class="w-full py-1.5 px-2.5 text-xs rounded-xl border border-slate-300 bg-slate-50">
                    <option value="">{{ __('All Carriers') }}</option>
                    @foreach($carriers as $carrierName)
                        <option value="{{ $carrierName }}" {{ request('carrier') === $carrierName ? 'selected' : '' }}>{{ $carrierName }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-[10px] font-bold uppercase text-slate-400 mb-1">{{ __('Origin Hub') }}</label>
                <select name="origin_location_id" class="w-full py-1.5 px-2.5 text-xs rounded-xl border border-slate-300 bg-slate-50">
                    <option value="">{{ __('All Origins') }}</option>
                    @foreach($locations as $loc)
                        <option value="{{ $loc->id }}" {{ (string) request('origin_location_id') === (string) $loc->id ? 'selected' : '' }}>
                            {{ $loc->city }} ({{ $loc->country_code }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-[10px] font-bold uppercase text-slate-400 mb-1">{{ __('Destination Hub') }}</label>
                <select name="destination_location_id" class="w-full py-1.5 px-2.5 text-xs rounded-xl border border-slate-300 bg-slate-50">
                    <option value="">{{ __('All Destinations') }}</option>
                    @foreach($locations as $loc)
                        <option value="{{ $loc->id }}" {{ (string) request('destination_location_id') === (string) $loc->id ? 'selected' : '' }}>
                            {{ $loc->city }} ({{ $loc->country_code }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-[10px] font-bold uppercase text-slate-400 mb-1">{{ __('Date From / To') }}</label>
                <div class="grid grid-cols-2 gap-1.5">
                    <input type="date" name="start_date" value="{{ request('start_date') }}" class="w-full py-1.5 px-2 text-[11px] rounded-xl border border-slate-300 bg-slate-50">
                    <input type="date" name="end_date" value="{{ request('end_date') }}" class="w-full py-1.5 px-2 text-[11px] rounded-xl border border-slate-300 bg-slate-50">
                </div>
            </div>

            <div>
                <label class="block text-[10px] font-bold uppercase text-slate-400 mb-1">{{ __('Schedule Adherence') }}</label>
                <select name="delayed" class="w-full py-1.5 px-2.5 text-xs rounded-xl border border-slate-300 bg-slate-50">
                    <option value="">{{ __('All Schedules') }}</option>
                    <option value="delayed" {{ request('delayed') === 'delayed' ? 'selected' : '' }}>{{ __('Delayed Only') }}</option>
                    <option value="on_time" {{ request('delayed') === 'on_time' ? 'selected' : '' }}>{{ __('On-Time Only') }}</option>
                </select>
            </div>
        </div>
    </form>
</div>
