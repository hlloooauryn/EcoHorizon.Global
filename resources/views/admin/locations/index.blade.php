<x-app-layout :title="__('Global Locations & Hubs — EcoHorizon Global')">
    <x-slot:header>
        {{ __('Master Locations') }}
    </x-slot:header>

    <div class="space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-4 border-b border-slate-200">
            <div>
                <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">{{ __('Global Ports, Airports & Logistics Hubs') }}</h1>
                <p class="text-sm text-slate-500 mt-1">
                    {{ __('Manage geospatial coordinates and terminal endpoints used for distance calculation and live route mapping.') }}
                </p>
            </div>
            <a href="{{ route('admin.locations.create') }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-xs font-bold bg-brand-sky text-white hover:bg-sky-700 shadow-sm transition-all">
                <span>+ {{ __('Add Location') }}</span>
            </a>
        </div>

        <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-2xs">
            <form action="{{ route('admin.locations.index') }}" method="GET" class="flex flex-wrap items-center gap-3">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="{{ __('Search hub name, code, city, country...') }}"
                       class="flex-1 min-w-[200px] px-3 py-2 text-xs rounded-xl border border-slate-300 bg-slate-50 focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-sky">
                <select name="type" class="py-2 px-3 text-xs rounded-xl border border-slate-300 bg-slate-50">
                    <option value="">{{ __('All Facility Types') }}</option>
                    <option value="seaport" {{ request('type') === 'seaport' ? 'selected' : '' }}>{{ __('Seaport') }}</option>
                    <option value="airport" {{ request('type') === 'airport' ? 'selected' : '' }}>{{ __('Airport') }}</option>
                    <option value="warehouse" {{ request('type') === 'warehouse' ? 'selected' : '' }}>{{ __('Warehouse') }}</option>
                    <option value="inland_hub" {{ request('type') === 'inland_hub' ? 'selected' : '' }}>{{ __('Inland Hub') }}</option>
                    <option value="distribution_center" {{ request('type') === 'distribution_center' ? 'selected' : '' }}>{{ __('Distribution Center') }}</option>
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
                            <th class="py-3 px-4">{{ __('Location / Terminal') }}</th>
                            <th class="py-3 px-4">{{ __('Facility Type') }}</th>
                            <th class="py-3 px-4">{{ __('City / Country') }}</th>
                            <th class="py-3 px-4">{{ __('Coordinates') }}</th>
                            <th class="py-3 px-4 text-right">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($locations as $loc)
                            <tr class="hover:bg-slate-50/80 transition-colors">
                                <td class="py-3 px-4 font-mono font-bold text-slate-900">{{ $loc->code }}</td>
                                <td class="py-3 px-4 font-bold text-slate-900">{{ $loc->name }}</td>
                                <td class="py-3 px-4 uppercase text-[10px] font-bold">
                                    <span class="px-2 py-0.5 rounded bg-sky-50 text-sky-800 border border-sky-200">{{ __(ucwords(str_replace('_', ' ', $loc->type))) }}</span>
                                </td>
                                <td class="py-3 px-4 text-slate-700">{{ $loc->city }}, {{ $loc->country }} ({{ $loc->country_code }})</td>
                                <td class="py-3 px-4 font-mono text-[11px] text-slate-500">{{ number_format($loc->latitude, 4) }}, {{ number_format($loc->longitude, 4) }}</td>
                                <td class="py-3 px-4 text-right">
                                    <div class="flex items-center justify-end gap-2">
                                        <a href="{{ route('admin.locations.edit', $loc->id) }}" class="px-2.5 py-1 rounded bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-[11px]">{{ __('Edit') }}</a>
                                        <form action="{{ route('admin.locations.destroy', $loc->id) }}" method="POST" onsubmit="return confirm('{{ __('Delete this location?') }}')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="px-2.5 py-1 rounded text-red-700 hover:bg-red-50 font-semibold text-[11px]">{{ __('Delete') }}</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="py-8 text-center text-slate-400">{{ __('No locations found.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($locations->hasPages())
                <div class="px-6 py-3 border-t border-slate-200">{{ $locations->links() }}</div>
            @endif
        </div>
    </div>
</x-app-layout>
