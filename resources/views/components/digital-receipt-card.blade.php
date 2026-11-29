@props(['shipment'])

<div class="bg-white p-5 sm:p-6 rounded-2xl border border-slate-200/90 shadow-2xs space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-3">
        <div class="flex items-center gap-2.5">
            <div class="w-9 h-9 rounded-xl bg-gradient-to-br from-[#0284C7] to-[#0D9488] text-white font-mono font-extrabold text-xs flex items-center justify-center">EHG</div>
            <div>
                <h3 class="text-xs font-extrabold uppercase tracking-wider text-slate-900">{{ __('Official Digital Waybill & Receipt') }}</h3>
                <p class="text-[11px] text-slate-500">{{ __('Issued upon booking for consignment tracking and dock verification.') }}</p>
            </div>
        </div>
        <div class="flex items-center gap-2 print:hidden">
            <a href="{{ route('track.show', $shipment->tracking_number) }}" target="_blank"
               class="px-3 py-1.5 rounded-xl text-xs font-semibold bg-sky-50 text-brand-sky border border-sky-200 hover:bg-sky-100 transition-colors">
                {{ __('Track Link') }}
            </a>
            <button type="button" onclick="window.print()"
                    class="cursor-pointer px-3 py-1.5 rounded-xl text-xs font-bold bg-brand-sky text-white hover:bg-sky-700 transition-colors">
                🖨 {{ __('Print / Save PDF') }}
            </button>
        </div>
    </div>

    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs bg-slate-50/80 p-3.5 rounded-xl border border-slate-100">
        <div>
            <span class="text-[10px] font-bold uppercase text-slate-400 block">{{ __('Receipt / Tracking #') }}</span>
            <span class="font-mono font-extrabold text-slate-900">{{ $shipment->tracking_number }}</span>
        </div>
        <div>
            <span class="text-[10px] font-bold uppercase text-slate-400 block">{{ __('Booked At (UTC)') }}</span>
            <span class="font-mono text-slate-700">{{ $shipment->created_at?->copy()->setTimezone('UTC')->format('Y-m-d H:i') }} UTC</span>
        </div>
        <div>
            <span class="text-[10px] font-bold uppercase text-slate-400 block">{{ __('Service Level') }}</span>
            <span class="font-semibold text-slate-800">{{ __($shipment->serviceLevel?->name ?? 'Standard Freight') }}</span>
        </div>
        <div>
            <span class="text-[10px] font-bold uppercase text-slate-400 block">{{ __('Estimated Carbon') }}</span>
            <span class="font-mono font-bold text-emerald-700">{{ number_format($shipment->total_estimated_co2e_kg, 1) }} kg CO₂e</span>
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
        <div class="p-3 rounded-xl border border-slate-100">
            <div class="text-[10px] font-bold uppercase text-slate-400 mb-1">{{ __('Shipper / Origin') }}</div>
            <div class="font-bold text-slate-900">{{ $shipment->sender_business_name }}</div>
            <div class="text-slate-600">{{ $shipment->sender_contact_name }} &bull; {{ $shipment->sender_phone }}</div>
            <div class="text-[11px] text-slate-500 mt-1">{{ $shipment->originLocation?->name }} ({{ $shipment->originLocation?->country }})</div>
        </div>
        <div class="p-3 rounded-xl border border-slate-100">
            <div class="text-[10px] font-bold uppercase text-slate-400 mb-1">{{ __('Consignee / Destination') }}</div>
            <div class="font-bold text-slate-900">{{ $shipment->receiver_business_name }}</div>
            <div class="text-slate-600">{{ $shipment->receiver_contact_name }} &bull; {{ $shipment->receiver_phone }}</div>
            <div class="text-[11px] text-slate-500 mt-1">{{ $shipment->destinationLocation?->name }} ({{ $shipment->destinationLocation?->country }})</div>
        </div>
    </div>
</div>
