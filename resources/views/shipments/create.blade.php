<x-app-layout :title="__('Dispatch New Multimodal Shipment — EcoHorizon Global')">
    <x-slot:header>
        {{ __('Dispatch Multimodal Freight') }}
    </x-slot:header>

    <div class="max-w-5xl mx-auto space-y-6" x-data="shipmentCreateWizard()">

        <!-- Breadcrumb & Header -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pb-3 border-b border-slate-200">
            <div>
                <div class="flex items-center gap-2 text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">
                    <a href="{{ route('shipments.index') }}" class="hover:text-brand-sky">{{ __('Shipment Registry') }}</a>
                    <span>/</span>
                    <span class="text-brand-sky">{{ __('New Shipment') }}</span>
                </div>
                <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">{{ __('Dispatch Multimodal Freight') }}</h1>
                <p class="text-xs sm:text-sm text-slate-500 mt-0.5">
                    {{ __('Complete 2 concise steps to configure route, parties, and cargo specifications with automated GLEC calculations.') }}
                </p>
            </div>
            <button type="button" @click="clearFormFields()"
                    class="self-start sm:self-auto cursor-pointer inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-semibold bg-white hover:bg-slate-100 text-slate-700 border border-slate-200 shadow-2xs transition-all">
                <svg class="w-3.5 h-3.5 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                <span>{{ __('Clear Form') }}</span>
            </button>
        </div>

        <!-- Compact 2-Step Visual Progress Guide -->
        <div class="bg-white px-5 py-3 rounded-2xl border border-slate-200/90 shadow-2xs flex flex-wrap items-center justify-between gap-4 text-xs">
            <div class="flex items-center gap-2">
                <span class="w-6 h-6 rounded-full bg-brand-sky text-white flex items-center justify-center font-mono font-bold text-[11px]">1</span>
                <span class="font-bold text-slate-800">{{ __('Route, Service & Shipment Parties') }}</span>
            </div>
            <span class="hidden sm:block flex-1 h-px bg-slate-200"></span>
            <div class="flex items-center gap-2">
                <span class="w-6 h-6 rounded-full bg-brand-sky text-white flex items-center justify-center font-mono font-bold text-[11px]">2</span>
                <span class="font-bold text-slate-800">{{ __('Cargo Specifications & Transit Strategy') }}</span>
            </div>
        </div>

        @if($errors->any())
            <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-900 text-xs space-y-1.5 shadow-2xs">
                <div class="font-bold flex items-center gap-2">
                    <svg class="w-4 h-4 text-rose-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                    <span>{{ __('Please fix the following errors:') }}</span>
                </div>
                <ul class="list-disc list-inside space-y-0.5 text-rose-800">
                    @foreach($errors->all() as $error)
                        <li>{{ __($error) }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('shipments.store') }}" method="POST" id="shipmentCreateForm" @submit="syncPhonesBeforeSubmit()" class="space-y-6">
            @csrf

            <!-- ===================================================================== -->
            <!-- STEP 1: ROUTE, SERVICE LEVEL & SHIPMENT PARTIES                       -->
            <!-- ===================================================================== -->
            <div class="bg-white p-5 sm:p-6 rounded-2xl border border-slate-200/90 shadow-2xs space-y-5">
                <div class="border-b border-slate-100 pb-3">
                    <h2 class="text-sm font-bold text-slate-900 flex items-center gap-2">
                        <span class="w-6 h-6 rounded-full bg-brand-sky text-white text-xs flex items-center justify-center font-mono">1</span>
                        {{ __('Route, Service & Shipment Parties') }}
                    </h2>
                    <p class="text-xs text-slate-500 mt-0.5">
                        {{ __('Select route facilities, service agreement, contracting client account, pickup details, and consignee contact.') }}
                    </p>
                </div>

                <!-- Searchable Origin & Destination Comboboxes -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                    <!-- Origin Typeahead -->
                    <div class="relative" @click.away="originOpen = false">
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                            {{ __('Origin Facility / Port') }} <span class="text-red-500">*</span>
                        </label>
                        <input type="hidden" name="origin_location_id" :value="originId">
                        <div class="relative">
                            <input type="text"
                                   x-model="originQuery"
                                   @focus="originOpen = true"
                                   @input="onTypeQuery('origin')"
                                   placeholder="{{ __('Type city, port, or airport origin...') }}"
                                   autocomplete="off"
                                   class="w-full py-2.5 pl-3 pr-9 text-xs rounded-xl border border-slate-300 bg-white focus:outline-none focus:ring-2 focus:ring-brand-sky">
                            <button type="button" x-show="originId || originQuery" @click="clearOrigin()"
                                    class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 text-xs font-bold cursor-pointer">&times;</button>
                        </div>

                        <div x-cloak x-show="originOpen"
                             class="absolute left-0 right-0 mt-1.5 max-h-72 overflow-y-auto bg-white rounded-xl border border-slate-200 shadow-xl z-40 divide-y divide-slate-100">
                            <div x-show="filteredOrigins.length > 0" class="px-3 py-1.5 bg-slate-50 text-[10px] font-bold uppercase tracking-wider text-slate-500">
                                {{ __('Registered Ports & Hubs') }}
                            </div>
                            <template x-for="loc in filteredOrigins" :key="'orig-' + loc.id">
                                <button type="button" @click="selectOrigin(loc)"
                                        class="w-full text-left px-3 py-2 hover:bg-sky-50/70 transition-colors flex items-center justify-between gap-2 text-xs cursor-pointer">
                                    <div class="min-w-0">
                                        <div class="font-bold text-slate-900 truncate" x-text="loc.name"></div>
                                        <div class="text-[11px] text-slate-500 truncate" x-text="loc.city + ', ' + loc.country + ' (' + loc.code + ')'"></div>
                                    </div>
                                    <span class="shrink-0 px-2 py-0.5 rounded-full text-[10px] font-bold"
                                          :class="locTypeBadgeClass(loc.type)"
                                          x-text="locTypeLabel(loc.type)"></span>
                                </button>
                            </template>

                            <template x-if="originSearchingMaps || originExternalResults.length > 0">
                                <div class="bg-sky-50/40 divide-y divide-slate-100">
                                    <div class="px-3 py-1.5 bg-sky-50/90 text-[10px] font-bold uppercase tracking-wider text-brand-sky flex items-center justify-between">
                                        <span>🗺️ {{ __('Maps Search Results (Geoapify)') }}</span>
                                        <span x-show="originSearchingMaps" class="text-[10px] font-normal text-slate-500">{{ __('Searching Maps...') }}</span>
                                    </div>
                                    <template x-for="ext in originExternalResults" :key="'orig-ext-' + ext.external_id">
                                        <button type="button" @click="selectExternalPlace('origin', ext)"
                                                class="w-full text-left px-3 py-2 hover:bg-sky-50 transition-colors flex items-center justify-between gap-2 text-xs cursor-pointer">
                                            <div class="min-w-0">
                                                <div class="font-bold text-slate-900 truncate" x-text="ext.name"></div>
                                                <div class="text-[11px] text-slate-500 truncate" x-text="ext.address"></div>
                                            </div>
                                            <span class="shrink-0 px-2 py-0.5 rounded-full text-[10px] font-bold"
                                                  :class="locTypeBadgeClass(ext.type)"
                                                  x-text="locTypeLabel(ext.type)"></span>
                                        </button>
                                    </template>
                                </div>
                            </template>

                            <div x-show="filteredOrigins.length === 0 && !originSearchingMaps && originExternalResults.length === 0" class="px-3 py-4 text-center text-xs text-slate-400">
                                {{ __('No matching hub or map place found.') }}
                            </div>
                        </div>
                    </div>

                    <!-- Destination Typeahead -->
                    <div class="relative" @click.away="destOpen = false">
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                            {{ __('Destination Facility / Port') }} <span class="text-red-500">*</span>
                        </label>
                        <input type="hidden" name="destination_location_id" :value="destId">
                        <div class="relative">
                            <input type="text"
                                   x-model="destQuery"
                                   @focus="destOpen = true"
                                   @input="onTypeQuery('dest')"
                                   placeholder="{{ __('Type city, port, or airport destination...') }}"
                                   autocomplete="off"
                                   class="w-full py-2.5 pl-3 pr-9 text-xs rounded-xl border border-slate-300 bg-white focus:outline-none focus:ring-2 focus:ring-brand-sky">
                            <button type="button" x-show="destId || destQuery" @click="clearDest()"
                                    class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 text-xs font-bold cursor-pointer">&times;</button>
                        </div>

                        <div x-cloak x-show="destOpen"
                             class="absolute left-0 right-0 mt-1.5 max-h-72 overflow-y-auto bg-white rounded-xl border border-slate-200 shadow-xl z-40 divide-y divide-slate-100">
                            <div x-show="filteredDestinations.length > 0" class="px-3 py-1.5 bg-slate-50 text-[10px] font-bold uppercase tracking-wider text-slate-500">
                                {{ __('Registered Ports & Hubs') }}
                            </div>
                            <template x-for="loc in filteredDestinations" :key="'dest-' + loc.id">
                                <button type="button" @click="selectDest(loc)"
                                        class="w-full text-left px-3 py-2 hover:bg-sky-50/70 transition-colors flex items-center justify-between gap-2 text-xs cursor-pointer">
                                    <div class="min-w-0 flex-1">
                                        <div class="font-bold text-slate-900 truncate" x-text="loc.name"></div>
                                        <div class="text-[11px] text-slate-500 truncate flex items-center gap-1.5">
                                            <span x-text="loc.city + ', ' + loc.country"></span>
                                            <template x-if="originObj && loc.id !== originObj.id">
                                                <span class="font-mono text-emerald-700 font-semibold"
                                                      x-text="'• ~' + previewOptionDist(loc).toLocaleString() + ' km' + (weightTonnes > 0 ? ' • ~' + previewOptionCo2(loc).toLocaleString(undefined, {maximumFractionDigits: 0}) + ' kg CO₂e' : '')"></span>
                                            </template>
                                        </div>
                                    </div>
                                    <span class="shrink-0 px-2 py-0.5 rounded-full text-[10px] font-bold"
                                          :class="locTypeBadgeClass(loc.type)"
                                          x-text="locTypeLabel(loc.type)"></span>
                                </button>
                            </template>

                            <template x-if="destSearchingMaps || destExternalResults.length > 0">
                                <div class="bg-sky-50/40 divide-y divide-slate-100">
                                    <div class="px-3 py-1.5 bg-sky-50/90 text-[10px] font-bold uppercase tracking-wider text-brand-sky flex items-center justify-between">
                                        <span>🗺️ {{ __('Maps Search Results (Geoapify)') }}</span>
                                        <span x-show="destSearchingMaps" class="text-[10px] font-normal text-slate-500">{{ __('Searching Maps...') }}</span>
                                    </div>
                                    <template x-for="ext in destExternalResults" :key="'dest-ext-' + ext.external_id">
                                        <button type="button" @click="selectExternalPlace('dest', ext)"
                                                class="w-full text-left px-3 py-2 hover:bg-sky-50 transition-colors flex items-center justify-between gap-2 text-xs cursor-pointer">
                                            <div class="min-w-0 flex-1">
                                                <div class="font-bold text-slate-900 truncate" x-text="ext.name"></div>
                                                <div class="text-[11px] text-slate-500 truncate flex items-center gap-1.5">
                                                    <span x-text="ext.address"></span>
                                                    <template x-if="originObj">
                                                        <span class="font-mono text-emerald-700 font-semibold"
                                                              x-text="'• ~' + previewOptionDist(ext).toLocaleString() + ' km'"></span>
                                                    </template>
                                                </div>
                                            </div>
                                            <span class="shrink-0 px-2 py-0.5 rounded-full text-[10px] font-bold"
                                                  :class="locTypeBadgeClass(ext.type)"
                                                  x-text="locTypeLabel(ext.type)"></span>
                                        </button>
                                    </template>
                                </div>
                            </template>

                            <div x-show="filteredDestinations.length === 0 && !destSearchingMaps && destExternalResults.length === 0" class="px-3 py-4 text-center text-xs text-slate-400">
                                {{ __('No matching hub or map place found.') }}
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Single Unified Service Level Dropdown (Destination Facility Type Auto-Derived) -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-5 pt-3 border-t border-slate-100 items-start">
                    <div>
                        <label for="service_level_id" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                            {{ __('Agreed Service Level') }} <span class="text-red-500">*</span>
                        </label>
                        <select id="service_level_id" name="service_level_id" required x-model="serviceLevelId"
                                class="w-full py-2.5 px-3 text-xs font-semibold rounded-xl border border-slate-300 bg-white focus:outline-none focus:ring-2 focus:ring-brand-sky">
                            @foreach($serviceLevels as $sl)
                                <option value="{{ $sl->id }}">{{ __($sl->name) }}</option>
                            @endforeach
                        </select>
                        <input type="hidden" name="destination_type" :value="computedDestinationType">
                    </div>

                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80 text-xs space-y-1">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">{{ __('Auto Delivery Protocol') }}</span>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-sky-50 text-brand-sky border border-sky-200"
                                  x-text="computedDestinationTypeLabel"></span>
                        </div>
                        <p class="text-[11px] text-slate-600 leading-snug" x-text="serviceScopeSummary"></p>
                    </div>
                </div>

                <!-- Client Account Owner & Assigned Dispatch Operator -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-5 pt-3 border-t border-slate-100">
                    <div>
                        <label for="customer_user_id" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                            {{ __('Contracting Client / Account Owner (Optional)') }}
                        </label>
                        <select id="customer_user_id" name="customer_user_id" x-model="customerId" @change="onCustomerChange()"
                                class="w-full py-2.5 px-3 text-xs rounded-xl border border-slate-300 bg-white focus:outline-none focus:ring-2 focus:ring-brand-sky">
                            <option value="">{{ __('-- Guest Consignment / Track via Receipt Number --') }}</option>
                            @foreach($customers as $c)
                                <option value="{{ $c->id }}">{{ $c->name }} ({{ $c->company_name ?? $c->email }})</option>
                            @endforeach
                        </select>
                        <p class="text-[11px] text-slate-400 mt-1">
                            {{ __('Registered customers receive portal notifications; unregistered guests track with their receipt number.') }}
                        </p>
                    </div>

                    <div>
                        <label for="assigned_operator_id" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                            {{ __('Assigned Dispatch Operator') }}
                        </label>
                        <select id="assigned_operator_id" name="assigned_operator_id"
                                class="w-full py-2.5 px-3 text-xs rounded-xl border border-slate-300 bg-white focus:outline-none focus:ring-2 focus:ring-brand-sky">
                            @foreach($operators as $op)
                                <option value="{{ $op->id }}" {{ old('assigned_operator_id', auth()->id()) == $op->id ? 'selected' : '' }}>
                                    {{ $op->name }} ({{ $op->email }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <!-- Origin Pickup & Destination Consignee Parties (Combined into Step 1) -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 pt-4 border-t border-slate-100">
                    <!-- Origin Shipper (Phone auto-filled from selected client + manual pickup address) -->
                    <div class="space-y-3.5">
                        <h3 class="text-xs font-bold uppercase tracking-wider text-brand-sky border-b border-slate-100 pb-1.5 flex items-center gap-1.5">
                            <span>📦</span> {{ __('Origin Shipper & Pickup Point') }}
                        </h3>

                        <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80 text-xs">
                            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">{{ __('Shipper / Ordering Identity') }}</span>
                            <span class="font-bold text-slate-800" x-text="selectedCustomerObj ? `${selectedCustomerObj.company_name || selectedCustomerObj.name} (${selectedCustomerObj.name})` : '{{ __('Guest Consignment (Walk-in / Unregistered)') }}'"></span>
                        </div>

                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1">{{ __('Sender Phone Number') }} *</label>
                            <div class="flex gap-1.5">
                                <select id="sender_country_code" name="sender_country_code" x-model="senderCode"
                                        class="w-40 sm:w-44 px-2 py-2 text-xs rounded-xl border border-slate-300 bg-white focus:outline-none focus:ring-2 focus:ring-brand-sky font-medium truncate">
                                    <x-phone-country-options :selected="old('sender_country_code', '+62')" />
                                </select>
                                <input type="text" id="sender_phone_local" name="sender_phone_local" x-model="senderLocal" required
                                       class="flex-1 min-w-0 px-2.5 py-2 text-xs rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-brand-sky font-mono"
                                       placeholder="812 3456 7890">
                            </div>
                            <input type="hidden" name="sender_phone" id="sender_phone" :value="senderPhoneFull">
                        </div>

                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1">{{ __('Physical Pickup Address') }} *</label>
                            <textarea name="sender_address" id="sender_address" required rows="3"
                                      placeholder="{{ __('e.g. Kawasan Industri GIIC Blok AA No. 5, Cikarang, Jawa Barat, Indonesia') }}"
                                      class="w-full px-3 py-2 text-xs rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-brand-sky">{{ old('sender_address') }}</textarea>
                        </div>
                    </div>

                    <!-- Destination Consignee (All fields preserved) -->
                    <div class="space-y-3.5">
                        <h3 class="text-xs font-bold uppercase tracking-wider text-brand-emerald border-b border-slate-100 pb-1.5 flex items-center gap-1.5">
                            <span>🎯</span> {{ __('Destination Consignee') }}
                        </h3>
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1">{{ __('Receiving Business Name') }} *</label>
                            <input type="text" name="receiver_business_name" id="receiver_business_name" required value="{{ old('receiver_business_name') }}"
                                   placeholder="{{ __('e.g. Bavaria Automotive GmbH') }}"
                                   class="w-full px-3 py-2 text-xs rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-brand-sky">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1">{{ __('Receiving Contact') }} *</label>
                            <input type="text" name="receiver_contact_name" id="receiver_contact_name" required value="{{ old('receiver_contact_name') }}"
                                   placeholder="{{ __('e.g. Klaus Schneider') }}"
                                   class="w-full px-3 py-2 text-xs rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-brand-sky">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1">{{ __('Receiving Phone') }} *</label>
                            <div class="flex gap-1.5">
                                <select id="receiver_country_code" name="receiver_country_code" x-model="receiverCode"
                                        class="w-40 sm:w-44 px-2 py-2 text-xs rounded-xl border border-slate-300 bg-white focus:outline-none focus:ring-2 focus:ring-brand-sky font-medium truncate">
                                    <x-phone-country-options :selected="old('receiver_country_code', '+49')" />
                                </select>
                                <input type="text" id="receiver_phone_local" name="receiver_phone_local" x-model="receiverLocal" required
                                       class="flex-1 min-w-0 px-2.5 py-2 text-xs rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-brand-sky font-mono"
                                       placeholder="89 2345 6789">
                            </div>
                            <input type="hidden" name="receiver_phone" id="receiver_phone" :value="receiverPhoneFull">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1">{{ __('Delivery / Handover Address') }} *</label>
                            <textarea name="receiver_address" id="receiver_address" required rows="2"
                                      placeholder="{{ __('e.g. Gewerbepark Nord 14, 80331 Munich, Germany') }}"
                                      class="w-full px-3 py-2 text-xs rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-brand-sky">{{ old('receiver_address') }}</textarea>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ===================================================================== -->
            <!-- STEP 2: CARGO SPECIFICATIONS & AUTO GLEC CARBON / ETA                 -->
            <!-- ===================================================================== -->
            <div class="bg-white p-5 sm:p-6 rounded-2xl border border-slate-200/90 shadow-2xs space-y-5">
                <div class="border-b border-slate-100 pb-3">
                    <h2 class="text-sm font-bold text-slate-900 flex items-center gap-2">
                        <span class="w-6 h-6 rounded-full bg-brand-sky text-white text-xs flex items-center justify-center font-mono">2</span>
                        {{ __('Cargo Specifications & Transit Strategy') }}
                    </h2>
                    <p class="text-xs text-slate-500 mt-0.5">
                        {{ __('Enter the 4 essential cargo details. Distance, ETA, and ISO 14083 carbon emissions calculate automatically.') }}
                    </p>
                </div>

                <!-- 4 Core Inputs -->
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">{{ __('Commodity Description') }} *</label>
                        <input type="text" name="cargo_description" id="cargo_description" required value="{{ old('cargo_description') }}"
                               class="w-full px-3 py-2.5 text-xs rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-brand-sky"
                               placeholder="{{ __('e.g. High-Precision Electronic Sensors & Controllers') }}">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-emerald-800 uppercase tracking-wider mb-1.5">
                            {{ __('Weight in Tonnes (t)') }} <span class="text-red-500">*</span>
                        </label>
                        <input type="number" step="0.001" min="0.001" name="cargo_weight_tonnes" id="cargo_weight_tonnes" required
                               x-model.number="weightTonnes"
                               class="w-full px-3 py-2.5 text-xs rounded-xl border border-emerald-300 bg-emerald-50/20 font-bold text-emerald-900 focus:outline-none focus:ring-2 focus:ring-brand-emerald"
                               placeholder="e.g. 14.500">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">{{ __('Package Count & Type') }} *</label>
                        <div class="flex gap-1.5">
                            <input type="number" name="package_count" id="package_count" min="1" required value="{{ old('package_count') }}" placeholder="20"
                                   class="w-16 px-2 py-2.5 text-xs rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-brand-sky text-center">
                            <input type="text" name="package_type" id="package_type" required value="{{ old('package_type') }}" placeholder="{{ __('Pallets / Crates') }}"
                                   class="flex-1 min-w-0 px-2.5 py-2.5 text-xs rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-brand-sky">
                        </div>
                    </div>
                </div>

                <!-- Clean Strategy Focus Dropdown + Auto-Calculated Carbon / ETA Read-Only Strip -->
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-stretch pt-2">
                    <div class="lg:col-span-5">
                        <label for="shipping_tier" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                            {{ __('Route & Sustainability Strategy') }} <span class="text-red-500">*</span>
                        </label>
                        <select name="shipping_tier" id="shipping_tier" x-model="shippingTier"
                                class="w-full py-2.5 px-3 text-xs font-semibold rounded-xl border border-slate-300 bg-white focus:outline-none focus:ring-2 focus:ring-brand-sky">
                            <option value="sea">🌿 {{ __('Eco (Low Emission Focus)') }}</option>
                            <option value="balanced">⚖️ {{ __('Balanced (Standard Priority)') }}</option>
                            <option value="air">⚡ {{ __('Express (Speed Priority)') }}</option>
                        </select>
                        <input type="hidden" name="initial_leg_mode" :value="shippingTier === 'balanced' ? 'land' : shippingTier">
                    </div>

                    <!-- Auto-Calculated White Read-Only KPI Card (ETA & CO2e) -->
                    <div class="lg:col-span-7 p-3.5 rounded-xl bg-white border border-slate-200/90 shadow-2xs flex flex-col justify-center">
                        <div class="grid grid-cols-3 divide-x divide-slate-200 items-center">
                            <div class="pr-3">
                                <div class="text-[10px] uppercase font-bold text-slate-500 tracking-wider">{{ __('Route Distance') }}</div>
                                <div class="text-sm font-black font-mono text-slate-900 mt-0.5" x-text="calculatedDistanceKm > 0 ? ('~' + calculatedDistanceKm.toLocaleString() + ' km') : '—'"></div>
                            </div>
                            <div class="px-3">
                                <div class="text-[10px] uppercase font-bold text-emerald-700 tracking-wider">{{ __('Carbon Estimate (CO₂e)') }}</div>
                                <div class="text-sm font-black font-mono text-emerald-600 mt-0.5" x-text="calculatedCo2eKg > 0 ? ('~' + calculatedCo2eKg.toLocaleString(undefined, {minimumFractionDigits: 1, maximumFractionDigits: 1}) + ' kg') : '—'"></div>
                            </div>
                            <div class="pl-3">
                                <div class="text-[10px] uppercase font-bold text-brand-sky tracking-wider">{{ __('Estimated Arrival (ETA)') }}</div>
                                <div class="text-sm font-black font-mono text-brand-sky mt-0.5" x-text="estimatedDurationLabel"></div>
                                <input type="hidden" name="eta" :value="computedEtaIso">
                            </div>
                        </div>
                        <div x-show="calculatedDistanceKm <= 0 || !weightTonnes" x-cloak
                             class="mt-2 pt-1.5 border-t border-slate-100 text-[10px] italic text-slate-400">
                            {{ __('Auto-calculates once origin, destination, and weight are filled.') }}
                        </div>
                    </div>
                </div>

                <!-- Accordion: Optional Cargo Details (Closed by Default) -->
                <div class="border border-slate-200 rounded-xl overflow-hidden" x-data="{ optionalOpen: false }">
                    <button type="button" @click="optionalOpen = !optionalOpen"
                            class="w-full px-4 py-3 bg-slate-50 hover:bg-slate-100 flex items-center justify-between text-xs font-bold text-slate-700 cursor-pointer transition-colors">
                        <span>+ {{ __('Optional Details (Volume, Handling Precautions & Sub-Items)') }}</span>
                        <svg class="w-4 h-4 text-slate-500 transition-transform" :class="optionalOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                    </button>

                    <div x-cloak x-show="optionalOpen" class="p-4 space-y-4 border-t border-slate-200 bg-white">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-medium text-slate-700 mb-1">{{ __('Volume (CBM)') }}</label>
                                <input type="number" step="0.01" name="cargo_volume_cbm" value="{{ old('cargo_volume_cbm') }}" placeholder="e.g. 32.00"
                                       class="w-full px-3 py-2 text-xs rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-brand-sky">
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-slate-700 mb-1">{{ __('Handling Notes / Special Instructions') }}</label>
                                <input type="text" name="special_instructions" value="{{ old('special_instructions') }}"
                                       placeholder="{{ __('e.g. Maintain temperature 18C - 24C.') }}"
                                       class="w-full px-3 py-2 text-xs rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-brand-sky">
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">{{ __('Cargo Handling Precautions & Warnings') }}</label>
                            <div class="flex flex-wrap gap-2">
                                <label class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-xl border border-slate-200 bg-slate-50 text-xs font-medium cursor-pointer">
                                    <input type="checkbox" name="handling_tags[]" value="FRAGILE" class="rounded text-red-600">
                                    <span>🍷 {{ __('Fragile') }}</span>
                                </label>
                                <label class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-xl border border-slate-200 bg-slate-50 text-xs font-medium cursor-pointer">
                                    <input type="checkbox" name="handling_tags[]" value="KEEP_DRY" class="rounded text-blue-600">
                                    <span>☔ {{ __('Keep Dry') }}</span>
                                </label>
                                <label class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-xl border border-slate-200 bg-slate-50 text-xs font-medium cursor-pointer">
                                    <input type="checkbox" name="handling_tags[]" value="THIS_WAY_UP" class="rounded text-amber-600">
                                    <span>⬆️ {{ __('This Way Up') }}</span>
                                </label>
                                <label class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-xl border border-slate-200 bg-slate-50 text-xs font-medium cursor-pointer">
                                    <input type="checkbox" name="handling_tags[]" value="TEMPERATURE_CONTROLLED" class="rounded text-sky-600">
                                    <span>❄️ {{ __('Temperature Controlled') }}</span>
                                </label>
                                <label class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-xl border border-slate-200 bg-slate-50 text-xs font-medium cursor-pointer">
                                    <input type="checkbox" name="handling_tags[]" value="DO_NOT_STACK" class="rounded text-purple-600">
                                    <span>⚠️ {{ __('Do Not Stack') }}</span>
                                </label>
                            </div>
                        </div>

                        <div class="space-y-2 pt-2 border-t border-slate-100">
                            <div class="flex items-center justify-between">
                                <h4 class="text-xs font-bold text-slate-800 uppercase tracking-wider">{{ __('Cargo Manifest Breakdown (Sub-Items)') }}</h4>
                                <button type="button" @click="addManifestItem()" class="px-2.5 py-1 text-[11px] font-bold rounded-lg bg-slate-100 hover:bg-slate-200 text-brand-sky cursor-pointer">
                                    + {{ __('Add Package Item') }}
                                </button>
                            </div>
                            <div class="overflow-x-auto rounded-xl border border-slate-200">
                                <table class="w-full text-left text-xs">
                                    <thead class="bg-slate-50 text-[10px] font-bold uppercase text-slate-500 border-b border-slate-200">
                                        <tr>
                                            <th class="py-2 px-3">{{ __('Package / Commodity Item') }}</th>
                                            <th class="py-2 px-3 w-16 text-center">{{ __('Qty') }}</th>
                                            <th class="py-2 px-3 w-28">{{ __('Weight (kg)') }}</th>
                                            <th class="py-2 px-3 w-28">{{ __('HS Code') }}</th>
                                            <th class="py-2 px-2 w-8"></th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100">
                                        <template x-for="(item, idx) in manifestItems" :key="idx">
                                            <tr>
                                                <td class="p-1.5">
                                                    <input type="text" :name="`items[${idx}][item_description]`" x-model="item.description"
                                                           class="w-full px-2 py-1 text-xs rounded-lg border border-slate-300" placeholder="{{ __('Item description...') }}">
                                                </td>
                                                <td class="p-1.5">
                                                    <input type="number" :name="`items[${idx}][quantity]`" x-model="item.qty" min="1"
                                                           class="w-full px-2 py-1 text-xs rounded-lg border border-slate-300 text-center">
                                                </td>
                                                <td class="p-1.5">
                                                    <input type="number" step="0.1" :name="`items[${idx}][weight_kg]`" x-model="item.weight" min="0.1"
                                                           class="w-full px-2 py-1 text-xs rounded-lg border border-slate-300" placeholder="kg">
                                                </td>
                                                <td class="p-1.5">
                                                    <input type="text" :name="`items[${idx}][hs_code]`" x-model="item.hs"
                                                           class="w-full px-2 py-1 text-xs rounded-lg border border-slate-300" placeholder="8504.40">
                                                </td>
                                                <td class="p-1.5 text-center">
                                                    <button type="button" x-show="manifestItems.length > 1" @click="manifestItems.splice(idx, 1)" class="text-rose-500 hover:text-rose-700 font-bold cursor-pointer">&times;</button>
                                                </td>
                                            </tr>
                                        </template>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Submit Action Bar -->
            <div class="bg-white px-5 py-4 rounded-2xl border border-slate-200/90 shadow-2xs flex items-center justify-between gap-3">
                <a href="{{ route('shipments.index') }}"
                   class="px-4 py-2.5 rounded-xl text-xs font-bold bg-white border border-slate-300 text-slate-700 hover:bg-slate-50 transition-colors">
                    {{ __('Cancel') }}
                </a>
                <button type="submit"
                        class="flex-1 sm:flex-initial sm:min-w-[280px] px-6 py-2.5 rounded-xl text-xs font-bold text-white bg-gradient-to-r from-brand-sky via-brand-teal to-brand-emerald hover:opacity-95 shadow-md shadow-sky-600/20 transition-all flex items-center justify-center gap-2 cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                    <span>{{ __('Dispatch Shipment & Generate Tracking') }}</span>
                </button>
            </div>
        </form>
    </div>

    <script>
        function shipmentCreateWizard() {
            const locations = @json($locations);
            const customers = @json($customers);
            const serviceLevels = @json($serviceLevels);
            const knownDialCodes = ['+971', '+966', '+852', '+62', '+65', '+60', '+81', '+82', '+86', '+61', '+31', '+49', '+32', '+44', '+55', '+33', '+66', '+84', '+91', '+1'];
            const countryToDial = {
                'Indonesia': '+62', 'Germany': '+49', 'Netherlands': '+31', 'Singapore': '+65',
                'Malaysia': '+60', 'United Arab Emirates': '+971', 'United States': '+1',
                'United Kingdom': '+44', 'China': '+86', 'Japan': '+81', 'South Korea': '+82',
                'Australia': '+61', 'Brazil': '+55', 'Belgium': '+32', 'Canada': '+1', 'Hong Kong': '+852',
                'France': '+33', 'Thailand': '+66', 'Vietnam': '+84', 'India': '+91', 'Saudi Arabia': '+966'
            };

            const oldOriginId = @json(old('origin_location_id', ''));
            const oldDestId = @json(old('destination_location_id', ''));
            const initialOrigin = locations.find(l => String(l.id) === String(oldOriginId)) || null;
            const initialDest = locations.find(l => String(l.id) === String(oldDestId)) || null;

            return {
                locations,
                customers,
                originOpen: false,
                destOpen: false,
                originId: oldOriginId || '',
                destId: oldDestId || '',
                originQuery: initialOrigin ? `${initialOrigin.name} (${initialOrigin.city}, ${initialOrigin.country})` : '',
                destQuery: initialDest ? `${initialDest.name} (${initialDest.city}, ${initialDest.country})` : '',
                originSearchingMaps: false,
                destSearchingMaps: false,
                originExternalResults: [],
                destExternalResults: [],
                _searchTimers: { origin: null, dest: null },
                customerId: @json(old('customer_user_id', '')),
                serviceLevelId: @json(old('service_level_id', $serviceLevels->first()?->id)),
                senderCode: @json(old('sender_country_code', '+62')),
                senderLocal: @json(old('sender_phone_local', '')),
                receiverCode: @json(old('receiver_country_code', '+49')),
                receiverLocal: @json(old('receiver_phone_local', '')),
                weightTonnes: @json(old('cargo_weight_tonnes', '')),
                shippingTier: @json(old('shipping_tier', 'sea')),
                manifestItems: [{ description: '', qty: 1, weight: '', hs: '' }],

                get originObj() {
                    return this.locations.find(l => String(l.id) === String(this.originId)) || null;
                },
                get destObj() {
                    return this.locations.find(l => String(l.id) === String(this.destId)) || null;
                },
                get selectedServiceLevelObj() {
                    return serviceLevels.find(s => String(s.id) === String(this.serviceLevelId)) || serviceLevels[0] || null;
                },
                get computedDestinationType() {
                    const slCode = String(this.selectedServiceLevelObj?.code || '');
                    if (slCode === 'DOOR_TO_PORT' || slCode === 'PORT_TO_PORT') {
                        return this.destObj?.type === 'airport' ? 'airport_terminal' : 'seaport_terminal';
                    }
                    return 'business_warehouse';
                },
                get computedDestinationTypeLabel() {
                    const t = this.computedDestinationType;
                    if (t === 'airport_terminal') return @json(__('Airport Cargo Terminal'));
                    if (t === 'seaport_terminal') return @json(__('Seaport Container Terminal'));
                    return @json(__('Business Warehouse (B2B)'));
                },
                get serviceScopeSummary() {
                    const slCode = String(this.selectedServiceLevelObj?.code || '');
                    if (slCode === 'DOOR_TO_PORT') {
                        return @json(__('Pickup from shipper address and deliver up to destination port/airport terminal for consignee collection.'));
                    }
                    if (slCode === 'PORT_TO_PORT') {
                        return @json(__('Direct port-to-port carriage between terminals. Shipper drops off and consignee collects at terminal.'));
                    }
                    return @json(__('Full pickup from shipper and final truck delivery to consignee warehouse with dock officer sign-off.'));
                },
                get selectedCustomerObj() {
                    return this.customers.find(c => String(c.id) === String(this.customerId)) || null;
                },
                get senderPhoneFull() {
                    return this.senderLocal ? `${this.senderCode} ${this.senderLocal}`.trim() : '';
                },
                get receiverPhoneFull() {
                    return this.receiverLocal ? `${this.receiverCode} ${this.receiverLocal}`.trim() : '';
                },
                get filteredOrigins() {
                    const q = (this.originQuery || '').toLowerCase().trim();
                    if (!q || (this.originObj && this.originQuery.includes(this.originObj.name))) return this.locations;
                    return this.locations.filter(l =>
                        `${l.name} ${l.city} ${l.country} ${l.code} ${l.type}`.toLowerCase().includes(q)
                    );
                },
                get filteredDestinations() {
                    const q = (this.destQuery || '').toLowerCase().trim();
                    if (!q || (this.destObj && this.destQuery.includes(this.destObj.name))) return this.locations;
                    return this.locations.filter(l =>
                        `${l.name} ${l.city} ${l.country} ${l.code} ${l.type}`.toLowerCase().includes(q)
                    );
                },
                get calculatedDistanceKm() {
                    if (!this.originObj || !this.destObj || this.originObj.id === this.destObj.id) return 0;
                    return this.previewOptionDist(this.destObj);
                },
                get tierFactorG() {
                    if (this.shippingTier === 'air') return 512.0;
                    if (this.shippingTier === 'balanced') return 62.0;
                    return 16.14;
                },
                get calculatedCo2eKg() {
                    const w = parseFloat(this.weightTonnes) || 0;
                    if (w <= 0 || this.calculatedDistanceKm <= 0) return 0;
                    return (w * this.calculatedDistanceKm * this.tierFactorG) / 1000;
                },
                get estimatedDays() {
                    const d = this.calculatedDistanceKm;
                    if (d <= 0) return 0;
                    if (this.shippingTier === 'air') {
                        return d > 4000 ? 4 : 3;
                    }
                    if (this.shippingTier === 'balanced') {
                        return Math.min(21, Math.max(3, Math.round(3 + (d / 1200))));
                    }
                    return Math.min(35, Math.max(5, Math.round(5 + (d / 650))));
                },
                get estimatedDurationLabel() {
                    const days = this.estimatedDays;
                    if (days <= 0) return '—';
                    return `~${days} {{ __('days') }}`;
                },
                get computedEtaIso() {
                    const days = this.estimatedDays;
                    if (days <= 0) return '';
                    const target = new Date(Date.now() + days * 24 * 3600 * 1000);
                    return target.toISOString().slice(0, 16);
                },
                onCustomerChange() {
                    const cust = this.selectedCustomerObj;
                    if (!cust || !cust.phone) {
                        this.senderLocal = '';
                        return;
                    }
                    const rawPhone = String(cust.phone).trim();
                    const matchedDial = knownDialCodes.find(code => rawPhone.startsWith(code));
                    if (matchedDial) {
                        this.senderCode = matchedDial;
                        this.senderLocal = rawPhone.slice(matchedDial.length).trim();
                    } else {
                        this.senderLocal = rawPhone;
                    }
                },
                haversine(lat1, lon1, lat2, lon2) {
                    const R = 6371;
                    const dLat = (lat2 - lat1) * Math.PI / 180;
                    const dLon = (lon2 - lon1) * Math.PI / 180;
                    const a = Math.sin(dLat / 2) ** 2 + Math.cos(lat1 * Math.PI / 180) * Math.cos(lat2 * Math.PI / 180) * Math.sin(dLon / 2) ** 2;
                    return Math.round(R * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a)));
                },
                previewOptionDist(loc) {
                    if (!this.originObj || !loc) return 0;
                    const base = this.haversine(parseFloat(this.originObj.latitude), parseFloat(this.originObj.longitude), parseFloat(loc.latitude), parseFloat(loc.longitude));
                    const mult = this.shippingTier === 'air' ? 1.05 : 1.18;
                    return Math.round(base * mult);
                },
                previewOptionCo2(loc) {
                    const w = parseFloat(this.weightTonnes) || 0;
                    if (w <= 0) return 0;
                    return (w * this.previewOptionDist(loc) * this.tierFactorG) / 1000;
                },
                locTypeLabel(type) {
                    if (type === 'airport') return '✈️ {{ __('Airport') }}';
                    if (type === 'seaport') return '⛴️ {{ __('Seaport') }}';
                    if (type === 'inland_hub') return '📍 {{ __('City Hub') }}';
                    return '🏢 {{ __('Warehouse') }}';
                },
                locTypeBadgeClass(type) {
                    if (type === 'airport') return 'bg-indigo-50 text-indigo-700 border border-indigo-200';
                    if (type === 'seaport') return 'bg-sky-50 text-sky-700 border border-sky-200';
                    if (type === 'inland_hub') return 'bg-teal-50 text-teal-700 border border-teal-200';
                    return 'bg-emerald-50 text-emerald-700 border border-emerald-200';
                },
                onTypeQuery(side) {
                    const isOrig = side === 'origin';
                    const q = (isOrig ? this.originQuery : this.destQuery || '').trim();
                    if (isOrig) {
                        this.originOpen = true;
                        if (!q) {
                            this.originId = '';
                            this.originExternalResults = [];
                            this.originSearchingMaps = false;
                        }
                    } else {
                        this.destOpen = true;
                        if (!q) {
                            this.destId = '';
                            this.destExternalResults = [];
                            this.destSearchingMaps = false;
                        }
                    }

                    clearTimeout(this._searchTimers[side]);
                    if (q.length < 3) {
                        if (isOrig) this.originExternalResults = [];
                        else this.destExternalResults = [];
                        return;
                    }

                    if (isOrig) this.originSearchingMaps = true;
                    else this.destSearchingMaps = true;

                    this._searchTimers[side] = setTimeout(async () => {
                        try {
                            const url = `{{ route('locations.search') }}?q=${encodeURIComponent(q)}`;
                            const res = await fetch(url, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' });
                            if (!res.ok) return;
                            const data = await res.json();
                            const ext = Array.isArray(data.external) ? data.external : [];
                            if (isOrig) this.originExternalResults = ext;
                            else this.destExternalResults = ext;
                        } catch (_) {
                            if (isOrig) this.originExternalResults = [];
                            else this.destExternalResults = [];
                        } finally {
                            if (isOrig) this.originSearchingMaps = false;
                            else this.destSearchingMaps = false;
                        }
                    }, 350);
                },
                async selectExternalPlace(side, place) {
                    try {
                        const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                        const res = await fetch('{{ route('locations.resolve') }}', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': csrf,
                            },
                            credentials: 'same-origin',
                            body: JSON.stringify({
                                name: place.name,
                                type: place.type,
                                address: place.address,
                                city: place.city,
                                state: place.state,
                                country: place.country,
                                country_code: place.country_code,
                                latitude: place.latitude,
                                longitude: place.longitude,
                            }),
                        });
                        if (!res.ok) return;
                        const data = await res.json();
                        const resolved = data?.location;
                        if (!resolved) return;

                        if (!this.locations.some(l => String(l.id) === String(resolved.id))) {
                            this.locations.push(resolved);
                        }
                        if (side === 'origin') {
                            this.originExternalResults = [];
                            this.selectOrigin(resolved);
                        } else {
                            this.destExternalResults = [];
                            this.selectDest(resolved);
                        }
                    } catch (_) {
                        // Ignore transient error cleanly
                    }
                },
                selectOrigin(loc) {
                    this.originId = loc.id;
                    this.originQuery = `${loc.name} (${loc.city}, ${loc.country})`;
                    this.originOpen = false;
                    if (!this.senderLocal && countryToDial[loc.country]) {
                        this.senderCode = countryToDial[loc.country];
                    }
                },
                selectDest(loc) {
                    this.destId = loc.id;
                    this.destQuery = `${loc.name} (${loc.city}, ${loc.country})`;
                    this.destOpen = false;
                    if (countryToDial[loc.country]) this.receiverCode = countryToDial[loc.country];
                },
                clearOrigin() { this.originId = ''; this.originQuery = ''; this.originExternalResults = []; },
                clearDest() { this.destId = ''; this.destQuery = ''; this.destExternalResults = []; },
                syncPhonesBeforeSubmit() {},
                addManifestItem() {
                    this.manifestItems.push({ description: '', qty: 1, weight: '', hs: '' });
                },
                clearFormFields() {
                    this.originId = ''; this.originQuery = '';
                    this.destId = ''; this.destQuery = '';
                    this.customerId = '';
                    this.senderLocal = ''; this.receiverLocal = '';
                    this.weightTonnes = '';
                    document.getElementById('shipmentCreateForm')?.reset();
                }
            };
        }
    </script>
</x-app-layout>
