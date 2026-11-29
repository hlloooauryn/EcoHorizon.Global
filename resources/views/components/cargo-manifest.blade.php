@props([
    'shipment',
])

@if($shipment->relationLoaded('items') && $shipment->items->isNotEmpty())
    <div {{ $attributes->merge(['class' => 'bg-white p-5 rounded-2xl border border-slate-200/90 shadow-2xs space-y-2']) }}>
        <div class="flex items-center justify-between gap-2">
            <span class="text-[10px] uppercase font-bold text-slate-400 tracking-wider flex items-center gap-1.5">
                {{ __('Cargo Manifest Breakdown') }} ({{ $shipment->items->count() }} {{ __('Sub-Items') }})
            </span>
            <span class="text-[10px] font-mono text-slate-500 bg-slate-100 px-2 py-0.5 rounded">
                {{ __('Master Container:') }} {{ $shipment->tracking_number }}
            </span>
        </div>
        <div class="overflow-x-auto max-h-48 overflow-y-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-[10px] font-bold uppercase text-slate-500 border-b border-slate-200 sticky top-0">
                    <tr>
                        <th class="py-1.5 px-2">{{ __('Item Description') }}</th>
                        <th class="py-1.5 px-2 text-center">{{ __('Qty') }}</th>
                        <th class="py-1.5 px-2 text-right">{{ __('Weight') }}</th>
                        <th class="py-1.5 px-2 text-right">{{ __('HS Code') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($shipment->items as $item)
                        <tr class="hover:bg-slate-50/60">
                            <td class="py-1.5 px-2 font-medium text-slate-800">{{ $item->item_description }}</td>
                            <td class="py-1.5 px-2 text-center font-mono">{{ $item->quantity }}</td>
                            <td class="py-1.5 px-2 text-right font-mono">{{ number_format($item->weight_kg, 1) }} kg</td>
                            <td class="py-1.5 px-2 text-right font-mono text-slate-500">{{ $item->hs_code ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endif
