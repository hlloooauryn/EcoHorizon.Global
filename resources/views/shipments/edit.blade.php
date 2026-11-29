<x-app-layout :title="__('Edit Shipment :number — EcoHorizon Global', ['number' => $shipment->tracking_number])">
    <x-slot:header>
        {{ __('Modify Shipment Parameters') }}
    </x-slot:header>

    <div class="max-w-4xl mx-auto space-y-6">

        <div class="pb-4 border-b border-slate-200">
            <div class="flex items-center gap-2 text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">
                <a href="{{ route('shipments.show', $shipment->id) }}" class="hover:text-brand-sky">{{ $shipment->tracking_number }}</a>
                <span>/</span>
                <span class="text-brand-sky">{{ __('Edit Cargo & Consignee Details') }}</span>
            </div>
            <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">{{ __('Modify Shipment Parameters') }}</h1>
        </div>

        @php
            $initialEditWeightKg = old(
                'cargo_weight_kg',
                rtrim(rtrim(number_format((float) $shipment->cargo_weight_tonnes * 1000, 1, '.', ''), '0'), '.')
            );
            $initialEditVolumeCbm = old(
                'cargo_volume_cbm',
                $shipment->cargo_volume_cbm !== null
                    ? rtrim(rtrim(number_format((float) $shipment->cargo_volume_cbm, 3, '.', ''), '0'), '.')
                    : ''
            );
            $initialEditItems = old(
                'items',
                $shipment->items->map(fn ($item) => [
                    'item_description' => $item->item_description,
                    'quantity' => $item->quantity,
                    'weight_kg' => rtrim(rtrim(number_format((float) $item->weight_kg, 2, '.', ''), '0'), '.'),
                    'hs_code' => $item->hs_code,
                ])->values()->all()
            );
            $selectedEditHandlingTags = old('handling_tags', $parsedHandling['tags'] ?? []);
            $initialEditNotes = old('special_instructions', $parsedHandling['notes'] ?? '');
        @endphp

        <form action="{{ route('shipments.update', $shipment->id) }}" method="POST"
              x-data="shipmentEditForm()" @submit="prepareBeforeSubmit()" class="space-y-6">
            @csrf
            @method('PUT')

            <div class="bg-white p-6 sm:p-8 rounded-2xl border border-slate-200 shadow-2xs space-y-6">
                <!-- Cargo Details -->
                <div>
                    <h2 class="text-xs font-bold uppercase tracking-wider text-slate-700 border-b border-slate-100 pb-2 mb-4">
                        {{ __('Cargo Specifications') }}
                    </h2>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-medium text-slate-700 mb-1">{{ __('Commodity Description') }} *</label>
                            <input type="text" name="cargo_description" required value="{{ old('cargo_description', $shipment->cargo_description) }}"
                                   class="w-full px-3 py-2 text-xs rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-brand-sky">
                        </div>
                        <div>
                            <label for="edit_cargo_weight_kg" class="block text-xs font-bold text-emerald-800 mb-1">{{ __('Weight in Kilograms (kg)') }} *</label>
                            <input type="text" inputmode="decimal" id="edit_cargo_weight_kg" name="cargo_weight_kg" required
                                   x-model="weightKg"
                                   @input="onMainWeightInput()"
                                   @blur="weightKg = normalizeDecimalInput(weightKg)"
                                   placeholder="e.g. 1500 or 34.5"
                                   class="w-full px-3 py-2 text-xs rounded-xl border border-emerald-300 font-bold font-mono text-emerald-900 bg-emerald-50/20 focus:outline-none focus:ring-2 focus:ring-brand-emerald">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mt-4">
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1">{{ __('Package Count & Type') }} *</label>
                            <div class="flex gap-2">
                                <input type="number" name="package_count" min="1" required value="{{ old('package_count', $shipment->package_count) }}" class="w-20 px-3 py-2 text-xs rounded-xl border border-slate-300">
                                <input type="text" name="package_type" required value="{{ old('package_type', $shipment->package_type) }}" class="flex-1 px-3 py-2 text-xs rounded-xl border border-slate-300">
                            </div>
                        </div>
                        <div>
                            <label for="edit_cargo_volume_cbm" class="block text-xs font-medium text-slate-700 mb-1">{{ __('Volume (CBM)') }}</label>
                            <input type="text" inputmode="decimal" id="edit_cargo_volume_cbm" name="cargo_volume_cbm" value="{{ $initialEditVolumeCbm }}"
                                   placeholder="e.g. 32.00"
                                   class="w-full px-3 py-2 text-xs rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-brand-sky">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1">{{ __('Target Estimated Arrival (ETA) (UTC)') }}</label>
                            <input type="datetime-local" name="eta" value="{{ old('eta', $shipment->eta ? $shipment->eta->format('Y-m-d\TH:i') : '') }}"
                                   class="w-full px-3 py-2 text-xs rounded-xl border border-slate-300">
                        </div>
                    </div>
                </div>

                <!-- Consignee Updates -->
                <div class="pt-4 border-t border-slate-100">
                    <h2 class="text-xs font-bold uppercase tracking-wider text-slate-700 border-b border-slate-100 pb-2 mb-4">
                        {{ __('Consignee Contact Details') }}
                    </h2>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1">{{ __('Receiving Business Name') }} *</label>
                            <input type="text" name="receiver_business_name" required value="{{ old('receiver_business_name', $shipment->receiver_business_name) }}"
                                   class="w-full px-3 py-2 text-xs rounded-xl border border-slate-300">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1">{{ __('Contact Officer') }} *</label>
                            <input type="text" name="receiver_contact_name" required value="{{ old('receiver_contact_name', $shipment->receiver_contact_name) }}"
                                   class="w-full px-3 py-2 text-xs rounded-xl border border-slate-300">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1">{{ __('Phone Number') }} *</label>
                            <input type="text" name="receiver_phone" required value="{{ old('receiver_phone', $shipment->receiver_phone) }}"
                                   class="w-full px-3 py-2 text-xs rounded-xl border border-slate-300">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1">{{ __('Email Address') }}</label>
                            <input type="email" name="receiver_email" value="{{ old('receiver_email', $shipment->receiver_email) }}"
                                   class="w-full px-3 py-2 text-xs rounded-xl border border-slate-300">
                        </div>
                    </div>
                    <div class="mt-4">
                        <label class="block text-xs font-medium text-slate-700 mb-1">{{ __('Delivery / Handover Address') }} *</label>
                        <textarea name="receiver_address" required rows="2" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-300">{{ old('receiver_address', $shipment->receiver_address) }}</textarea>
                    </div>
                </div>

                <!-- Handling Precautions & Clean Instructions -->
                <div class="pt-4 border-t border-slate-100 space-y-4">
                    <x-handling-tags-input :selected="$selectedEditHandlingTags" />

                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">{{ __('Handling Notes / Special Instructions') }}</label>
                        <textarea name="special_instructions" rows="2" placeholder="{{ __('e.g. Maintain temperature 18C - 24C.') }}"
                                  class="w-full px-3 py-2 text-xs rounded-xl border border-slate-300">{{ $initialEditNotes }}</textarea>
                    </div>
                </div>

                <!-- Editable Sub-Items Manifest -->
                <input type="hidden" name="items_submitted" value="1">
                <x-cargo-manifest-editor />
            </div>

            <div class="flex items-center justify-end gap-3">
                <a href="{{ route('shipments.show', $shipment->id) }}" class="px-4 py-2 rounded-xl text-xs font-bold bg-white border border-slate-300 text-slate-700 hover:bg-slate-50">
                    {{ __('Cancel') }}
                </a>
                <button type="submit" class="px-5 py-2 rounded-xl text-xs font-bold bg-brand-sky text-white hover:bg-sky-700 shadow-sm cursor-pointer">
                    {{ __('Save Changes & Recalculate') }}
                </button>
            </div>
        </form>

    </div>

    <script>
        function shipmentEditForm() {
            const initialWeightKg = @json($initialEditWeightKg);
            const initialManifestItems = @json($initialEditItems);

            const component = {
                prepareBeforeSubmit() {
                    this.normalizeBeforeSubmit();
                    const volumeEl = document.getElementById('edit_cargo_volume_cbm');
                    if (volumeEl) {
                        volumeEl.value = this.normalizeDecimalInput(volumeEl.value);
                    }
                },
            };

            return window.EcoHorizonCargoForm.attachManifestState(component, initialManifestItems, initialWeightKg);
        }
    </script>
</x-app-layout>
