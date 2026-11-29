<x-app-layout :title="__('System Audit Trail — EcoHorizon Global')">
    <x-slot:header>
        {{ __('Audit Trail Logs') }}
    </x-slot:header>

    <div class="space-y-6">

        <div class="pb-4 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">{{ __('System Audit Trail & Platform Governance') }}</h1>
                <p class="text-sm text-slate-500 mt-1">
                    {{ __('Tamper-evident chronological audit logs of all status transitions, exception reports, master data changes, and freight dispatches.') }}
                </p>
            </div>
            <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl bg-slate-900 text-white text-xs font-mono border border-slate-700">
                <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                <span>{{ __('Engine') }}: {{ strtoupper(config('database.default')) }}</span>
                <span class="text-slate-500">|</span>
                <span>UTC</span>
            </div>
        </div>

        <!-- Live Entity Inventory Metrics -->
        @if(isset($stats))
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
                <div class="bg-white p-3.5 rounded-xl border border-slate-200 shadow-2xs">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">{{ __('Shipments') }}</span>
                    <div class="text-lg font-bold text-slate-900 mt-0.5 font-mono">{{ number_format($stats['total_shipments'] ?? 0) }}</div>
                </div>
                <div class="bg-white p-3.5 rounded-xl border border-slate-200 shadow-2xs">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-brand-sky">{{ __('Manifest Items') }}</span>
                    <div class="text-lg font-bold text-brand-sky mt-0.5 font-mono">{{ number_format($stats['total_items'] ?? 0) }}</div>
                </div>
                <div class="bg-white p-3.5 rounded-xl border border-slate-200 shadow-2xs">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">{{ __('Carriers') }}</span>
                    <div class="text-lg font-bold text-slate-900 mt-0.5 font-mono">{{ number_format($stats['total_carriers'] ?? 0) }}</div>
                </div>
                <div class="bg-white p-3.5 rounded-xl border border-slate-200 shadow-2xs">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">{{ __('Global Hubs') }}</span>
                    <div class="text-lg font-bold text-slate-900 mt-0.5 font-mono">{{ number_format($stats['total_locations'] ?? 0) }}</div>
                </div>
                <div class="bg-white p-3.5 rounded-xl border border-amber-200 shadow-2xs">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-amber-600">{{ __('Exceptions') }}</span>
                    <div class="text-lg font-bold text-amber-700 mt-0.5 font-mono">{{ number_format($stats['total_exceptions'] ?? 0) }}</div>
                </div>
                <div class="bg-white p-3.5 rounded-xl border border-emerald-200 bg-emerald-50/20 shadow-2xs">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-emerald-800">{{ __('Audit Entries') }}</span>
                    <div class="text-lg font-bold text-emerald-700 mt-0.5 font-mono">{{ number_format($stats['total_audit_logs'] ?? 0) }}</div>
                </div>
            </div>
        @endif

        <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-2xs">
            <form action="{{ route('admin.audit-logs.index') }}" method="GET" class="flex flex-wrap items-center gap-3">
                <div class="relative flex-1 min-w-[200px]">
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="{{ __('Search description, actor, or entity ID...') }}"
                           class="w-full pl-9 pr-3 py-2 text-xs rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-brand-sky bg-slate-50">
                    <svg class="w-4 h-4 text-slate-400 absolute left-3 top-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                </div>

                <select name="action" class="py-2 px-3 text-xs rounded-xl border border-slate-300 bg-slate-50">
                    <option value="">{{ __('All Actions') }}</option>
                    @foreach($actions as $act)
                        <option value="{{ $act }}" {{ request('action') === $act ? 'selected' : '' }}>{{ $act }}</option>
                    @endforeach
                </select>

                <select name="auditable_type" class="py-2 px-3 text-xs rounded-xl border border-slate-300 bg-slate-50">
                    <option value="">{{ __('All Entities') }}</option>
                    @foreach(($entityTypes ?? collect()) as $typeClass)
                        <option value="{{ $typeClass }}" {{ request('auditable_type') === $typeClass ? 'selected' : '' }}>{{ class_basename($typeClass) }}</option>
                    @endforeach
                </select>

                <select name="user_id" class="py-2 px-3 text-xs rounded-xl border border-slate-300 bg-slate-50">
                    <option value="">{{ __('All Actors') }}</option>
                    <option value="system" {{ request('user_id') === 'system' ? 'selected' : '' }}>{{ __('System Process') }}</option>
                    @foreach(($actors ?? collect()) as $actor)
                        <option value="{{ $actor->id }}" {{ (string) request('user_id') === (string) $actor->id ? 'selected' : '' }}>{{ $actor->name }}</option>
                    @endforeach
                </select>

                <button type="submit" class="px-4 py-2 rounded-xl text-xs font-bold bg-brand-sky text-white">{{ __('Filter') }}</button>
                @if(request()->hasAny(['search', 'action', 'auditable_type', 'user_id']))
                    <a href="{{ route('admin.audit-logs.index') }}" class="px-3 py-2 rounded-xl text-xs font-semibold text-slate-600 hover:bg-slate-100">{{ __('Reset') }}</a>
                @endif
            </form>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-2xs">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-slate-50 text-[10px] font-bold uppercase tracking-wider text-slate-500 border-b border-slate-200">
                            <th class="py-3 px-4">{{ __('Timestamp (UTC)') }}</th>
                            <th class="py-3 px-4">{{ __('Action') }}</th>
                            <th class="py-3 px-4">{{ __('Entity Target') }}</th>
                            <th class="py-3 px-4">{{ __('Responsible User') }}</th>
                            <th class="py-3 px-4">{{ __('Description & Changes') }}</th>
                            <th class="py-3 px-4">{{ __('Source') }}</th>
                        </tr>
                    </thead>
                    @forelse($logs as $log)
                        @php $diffRows = $log->sanitizedDiffRows(); @endphp
                        <tbody class="divide-y divide-slate-100 border-b border-slate-100" x-data="{ openDiff: false }">
                            <tr class="hover:bg-slate-50/80 transition-colors">
                                <td class="py-3 px-4 font-mono text-slate-500 text-[11px] whitespace-nowrap">
                                    {{ $log->created_at?->copy()->setTimezone('UTC')->format('Y-m-d H:i:s') }} UTC
                                </td>
                                <td class="py-3 px-4">
                                    <span class="inline-flex px-2 py-0.5 rounded text-[10px] font-bold uppercase font-mono
                                        {{ in_array($log->action, ['STATUS_CHANGE', 'EXCEPTION_LOGGED', 'UPDATE_DELAY_THRESHOLD']) ? 'bg-amber-100 text-amber-800' : 'bg-slate-100 text-slate-700' }}">
                                        {{ $log->action }}
                                    </span>
                                </td>
                                <td class="py-3 px-4 whitespace-nowrap">
                                    <span class="inline-flex px-2 py-0.5 rounded bg-sky-50 text-sky-800 border border-sky-200 font-mono text-[10px] font-bold">
                                        {{ $log->shortAuditableLabel() }}
                                    </span>
                                </td>
                                <td class="py-3 px-4 font-medium text-slate-800">
                                    {{ $log->user?->name ?? __('System Process') }}
                                    <span class="block text-[10px] text-slate-400 font-mono">{{ $log->user?->email ?? '—' }}</span>
                                </td>
                                <td class="py-3 px-4 text-slate-700 leading-relaxed">
                                    <div>{{ $log->description }}</div>
                                    @if(!empty($diffRows))
                                        <button type="button" @click="openDiff = !openDiff"
                                                class="mt-1 inline-flex items-center gap-1 text-[11px] font-bold text-brand-sky hover:underline cursor-pointer">
                                            <span x-text="openDiff ? '{{ __('Hide Changed Data') }}' : '{{ __('Inspect Changed Data') }} ({{ count($diffRows) }})'"></span>
                                        </button>
                                    @endif
                                </td>
                                <td class="py-3 px-4 font-mono text-slate-400 text-[11px]">{{ $log->ip_address ?: __('System / CLI') }}</td>
                            </tr>
                            @if(!empty($diffRows))
                                <tr x-show="openDiff" x-cloak class="bg-slate-50/90">
                                    <td colspan="6" class="px-4 py-3">
                                        <div class="rounded-xl border border-slate-200 bg-white overflow-hidden">
                                            <table class="w-full text-[11px] font-mono">
                                                <thead>
                                                    <tr class="bg-slate-100 text-[10px] uppercase text-slate-500">
                                                        <th class="py-1.5 px-3 text-left">{{ __('Field') }}</th>
                                                        <th class="py-1.5 px-3 text-left">{{ __('Old Value') }}</th>
                                                        <th class="py-1.5 px-3 text-left">{{ __('New Value') }}</th>
                                                    </tr>
                                                </thead>
                                                <tbody class="divide-y divide-slate-100">
                                                    @foreach($diffRows as $row)
                                                        <tr>
                                                            <td class="py-1.5 px-3 font-bold text-slate-700">{{ $row['field'] }}</td>
                                                            <td class="py-1.5 px-3 text-red-700 bg-red-50/40 break-all">{{ $row['old'] !== null && $row['old'] !== '' ? $row['old'] : '—' }}</td>
                                                            <td class="py-1.5 px-3 text-emerald-700 bg-emerald-50/40 break-all">{{ $row['new'] !== null && $row['new'] !== '' ? $row['new'] : '—' }}</td>
                                                        </tr>
                                                    @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                    </td>
                                </tr>
                            @endif
                        </tbody>
                    @empty
                        <tbody>
                            <tr>
                                <td colspan="6" class="py-8 text-center text-xs text-slate-400">{{ __('No audit records match criteria.') }}</td>
                            </tr>
                        </tbody>
                    @endforelse
                </table>
            </div>
            @if($logs->hasPages())
                <div class="px-6 py-4 border-t border-slate-200 bg-slate-50/50">
                    {{ $logs->links() }}
                </div>
            @endif
        </div>

    </div>
</x-app-layout>
