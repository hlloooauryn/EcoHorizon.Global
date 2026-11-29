<div class="space-y-2.5 pt-2 border-t border-slate-100">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div>
            <h4 class="text-xs font-bold text-slate-800 uppercase tracking-wider">
                {{ __('Cargo Manifest Breakdown (Sub-Items)') }}
            </h4>
            <p class="text-[11px] text-slate-500 mt-0.5">
                {{ __('Optional for single-type cargo. For mixed cargo, list all items; total row weight syncs automatically to main cargo weight.') }}
            </p>
        </div>
    </div>

    <div class="overflow-x-auto rounded-xl border border-slate-200">
        <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-[10px] font-bold uppercase text-slate-500 border-b border-slate-200">
                <tr>
                    <th class="py-2 px-3">{{ __('Package / Commodity Item') }}</th>
                    <th class="py-2 px-3 w-16 text-center">{{ __('Qty') }}</th>
                    <th class="py-2 px-3 w-32">{{ __('Row Weight (kg)') }}</th>
                    <th class="py-2 px-3 w-32">{{ __('HS Code (Optional)') }}</th>
                    <th class="py-2 px-2 w-8"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <template x-for="(item, idx) in manifestItems" :key="idx">
                    <tr>
                        <td class="p-1.5">
                            <input type="text"
                                   :name="`items[${idx}][item_description]`"
                                   x-model="item.description"
                                   maxlength="255"
                                   class="w-full px-2 py-1.5 text-xs rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-brand-sky"
                                   placeholder="{{ __('Item description...') }}">
                        </td>
                        <td class="p-1.5">
                            <input type="number"
                                   :name="`items[${idx}][quantity]`"
                                   x-model="item.qty"
                                   min="1"
                                   class="w-full px-2 py-1.5 text-xs rounded-lg border border-slate-300 text-center focus:outline-none focus:ring-2 focus:ring-brand-sky">
                        </td>
                        <td class="p-1.5">
                            <input type="text"
                                   inputmode="decimal"
                                   :name="`items[${idx}][weight_kg]`"
                                   x-model="item.weight"
                                   @input="onManifestWeightChange()"
                                   @blur="item.weight = normalizeDecimalInput(item.weight)"
                                   class="w-full px-2 py-1.5 text-xs rounded-lg border border-slate-300 font-mono focus:outline-none focus:ring-2 focus:ring-brand-sky"
                                   placeholder="e.g. 34.5">
                        </td>
                        <td class="p-1.5">
                            <input type="text"
                                   :name="`items[${idx}][hs_code]`"
                                   x-model="item.hs"
                                   maxlength="20"
                                   @blur="item.hs = (item.hs || '').replace(/\s+/g, '').toUpperCase()"
                                   class="w-full px-2 py-1.5 text-xs rounded-lg border border-slate-300 font-mono focus:outline-none focus:ring-2 focus:ring-brand-sky"
                                   placeholder="8504.40">
                        </td>
                        <td class="p-1.5 text-center">
                            <button type="button"
                                    x-show="manifestItems.length > 1"
                                    @click="removeManifestItem(idx)"
                                    title="{{ __('Remove item row') }}"
                                    class="text-rose-500 hover:text-rose-700 font-bold text-base leading-none px-1 cursor-pointer">&times;</button>
                        </td>
                    </tr>
                </template>
            </tbody>
        </table>
    </div>

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 pt-1">
        <button type="button"
                @click="addManifestItem()"
                class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2 text-xs font-bold rounded-xl bg-sky-50 hover:bg-sky-100 text-brand-sky border border-sky-200 transition-colors cursor-pointer">
            <span>+ {{ __('Add Package Item') }}</span>
        </button>

        <div class="flex flex-wrap items-center gap-2 text-[11px] text-slate-600">
            <span class="px-2.5 py-1 rounded-lg bg-slate-100 border border-slate-200 font-medium">
                {{ __('Sub-Items Total:') }}
                <strong class="font-mono text-slate-900" x-text="manifestTotalQty"></strong> {{ __('units') }} &bull;
                <strong class="font-mono text-emerald-700" x-text="formattedManifestTotalKg + ' kg'"></strong>
            </span>

            <template x-if="manifestTotalWeightKg > 0 && !isWeightDivergent">
                <span class="inline-flex items-center gap-1 px-2 py-1 rounded-lg bg-emerald-50 text-emerald-700 border border-emerald-200 font-semibold">
                    <span>✓ {{ __('Synced to main weight') }}</span>
                </span>
            </template>

            <template x-if="manifestTotalWeightKg > 0 && isWeightDivergent">
                <button type="button"
                        @click="syncMainWeightFromManifest()"
                        class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-300 font-semibold cursor-pointer transition-colors">
                    <span>{{ __('Differs from main weight — Sync') }} (<span class="font-mono" x-text="formattedManifestTotalKg + ' kg'"></span>)</span>
                </button>
            </template>
        </div>
    </div>

    <p class="text-[11px] text-slate-400">
        {{ __('HS Code guide: optional 6–8 digit customs tariff code (e.g. 8504.40 for inverters/adapters). Leave blank for domestic shipments.') }}
    </p>
</div>
