<x-app-layout :title="__('Carrier Partners — EcoHorizon Global')">
    <x-slot:header>
        {{ __('Master Carriers') }}
    </x-slot:header>

    <div class="space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-4 border-b border-slate-200">
            <div>
                <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">{{ __('Carrier Registry & Partners') }}</h1>
                <p class="text-sm text-slate-500 mt-1">
                    {{ __('Configure maritime, air freight, and overland carriers used across automated multimodal route planning.') }}
                </p>
            </div>
            <a href="{{ route('admin.carriers.create') }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-xs font-bold bg-brand-sky text-white hover:bg-sky-700 shadow-sm transition-all">
                <span>+ {{ __('Add Carrier') }}</span>
            </a>
        </div>

        <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-2xs">
            <form action="{{ route('admin.carriers.index') }}" method="GET" class="flex flex-wrap items-center gap-3">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="{{ __('Search carrier name, code, or email...') }}"
                       class="flex-1 min-w-[200px] px-3 py-2 text-xs rounded-xl border border-slate-300 bg-slate-50 focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-sky">
                <select name="transport_mode" class="py-2 px-3 text-xs rounded-xl border border-slate-300 bg-slate-50">
                    <option value="">{{ __('All Transport Modes') }}</option>
                    <option value="sea" {{ request('transport_mode') === 'sea' ? 'selected' : '' }}>{{ __('Sea Freight') }}</option>
                    <option value="land" {{ request('transport_mode') === 'land' ? 'selected' : '' }}>{{ __('Land Transit') }}</option>
                    <option value="air" {{ request('transport_mode') === 'air' ? 'selected' : '' }}>{{ __('Air Cargo') }}</option>
                    <option value="multimodal" {{ request('transport_mode') === 'multimodal' ? 'selected' : '' }}>{{ __('Multimodal') }}</option>
                </select>
                <button type="submit" class="px-4 py-2 rounded-xl text-xs font-bold bg-brand-sky text-white hover:bg-sky-700">{{ __('Filter') }}</button>
            </form>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-2xs">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-slate-50 text-[10px] font-bold uppercase tracking-wider text-slate-500 border-b border-slate-200">
                            <th class="py-3 px-4">{{ __('Code') }}</th>
                            <th class="py-3 px-4">{{ __('Carrier Name') }}</th>
                            <th class="py-3 px-4">{{ __('Transport Mode') }}</th>
                            <th class="py-3 px-4">{{ __('Contact') }}</th>
                            <th class="py-3 px-4">{{ __('Status') }}</th>
                            <th class="py-3 px-4 text-right">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($carriers as $carrier)
                            <tr class="hover:bg-slate-50/80 transition-colors">
                                <td class="py-3 px-4 font-mono font-bold text-slate-900">{{ $carrier->code }}</td>
                                <td class="py-3 px-4">
                                    <div class="font-bold text-slate-900">{{ $carrier->name }}</div>
                                    @if($carrier->website)
                                        <a href="{{ $carrier->website }}" target="_blank" class="text-[11px] text-brand-sky hover:underline">{{ $carrier->website }}</a>
                                    @endif
                                </td>
                                <td class="py-3 px-4 uppercase font-bold text-[10px]">
                                    <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700">{{ __(ucfirst($carrier->transport_mode)) }}</span>
                                </td>
                                <td class="py-3 px-4 text-slate-600">
                                    <div>{{ $carrier->contact_email ?? '—' }}</div>
                                    <div class="text-[11px] text-slate-400 font-mono">{{ $carrier->contact_phone ?? '—' }}</div>
                                </td>
                                <td class="py-3 px-4">
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold {{ $carrier->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-600' }}">
                                        {{ $carrier->is_active ? __('Active') : __('Inactive') }}
                                    </span>
                                </td>
                                <td class="py-3 px-4 text-right">
                                    <div class="flex items-center justify-end gap-2">
                                        <a href="{{ route('admin.carriers.edit', $carrier->id) }}" class="px-2.5 py-1 rounded bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-[11px]">{{ __('Edit') }}</a>
                                        <form action="{{ route('admin.carriers.destroy', $carrier->id) }}" method="POST" onsubmit="return confirm('{{ __('Delete this carrier?') }}')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="px-2.5 py-1 rounded text-red-700 hover:bg-red-50 font-semibold text-[11px]">{{ __('Delete') }}</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="py-8 text-center text-slate-400">{{ __('No carriers found.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($carriers->hasPages())
                <div class="px-6 py-3 border-t border-slate-200">{{ $carriers->links() }}</div>
            @endif
        </div>
    </div>
</x-app-layout>
