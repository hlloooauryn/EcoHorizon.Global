<x-app-layout :title="__('Edit Location — EcoHorizon Global')">
    <x-slot:header>
        {{ __('Edit Location') }}
    </x-slot:header>

    <div class="max-w-2xl mx-auto space-y-6">
        <div class="pb-4 border-b border-slate-200">
            <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">{{ __('Edit Location') }}: {{ $location->name }}</h1>
            <p class="text-sm text-slate-500 mt-1">{{ __('Update facility metadata and geospatial coordinates.') }}</p>
        </div>

        <form action="{{ route('admin.locations.update', $location->id) }}" method="POST" class="bg-white p-6 sm:p-8 rounded-2xl border border-slate-200 shadow-2xs space-y-4">
            @csrf
            @method('PUT')
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="sm:col-span-2">
                    <label class="block text-xs font-bold text-slate-700 uppercase mb-1">{{ __('Location Name') }} *</label>
                    <input type="text" name="name" required value="{{ old('name', $location->name) }}" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-300">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase mb-1">{{ __('Code') }} *</label>
                    <input type="text" name="code" required value="{{ old('code', $location->code) }}" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-300 font-mono uppercase">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase mb-1">{{ __('Facility Type') }} *</label>
                    <select name="type" required class="w-full py-2 px-3 text-xs rounded-xl border border-slate-300 bg-white">
                        @foreach(['seaport' => 'Seaport', 'airport' => 'Airport', 'warehouse' => 'Warehouse', 'inland_hub' => 'Inland Hub', 'distribution_center' => 'Distribution Center'] as $tVal => $tLabel)
                            <option value="{{ $tVal }}" {{ old('type', $location->type) === $tVal ? 'selected' : '' }}>{{ __($tLabel) }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase mb-1">{{ __('Country Code (ISO-3)') }} *</label>
                    <input type="text" name="country_code" required maxlength="3" value="{{ old('country_code', $location->country_code) }}" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-300 font-mono uppercase">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase mb-1">{{ __('City') }} *</label>
                    <input type="text" name="city" required value="{{ old('city', $location->city) }}" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-300">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase mb-1">{{ __('Country') }} *</label>
                    <input type="text" name="country" required value="{{ old('country', $location->country) }}" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-300">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase mb-1">{{ __('Latitude') }} *</label>
                    <input type="number" step="0.00001" name="latitude" required value="{{ old('latitude', $location->latitude) }}" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-300 font-mono">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase mb-1">{{ __('Longitude') }} *</label>
                    <input type="number" step="0.00001" name="longitude" required value="{{ old('longitude', $location->longitude) }}" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-300 font-mono">
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase mb-1">{{ __('Street Address') }} *</label>
                <textarea name="address" required rows="2" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-300">{{ old('address', $location->address) }}</textarea>
            </div>

            <div class="flex justify-end gap-3 pt-4 border-t border-slate-100">
                <a href="{{ route('admin.locations.index') }}" class="px-4 py-2 rounded-xl text-xs font-bold bg-slate-100 text-slate-700">{{ __('Cancel') }}</a>
                <button type="submit" class="px-5 py-2 rounded-xl text-xs font-bold bg-brand-sky text-white">{{ __('Update Location') }}</button>
            </div>
        </form>
    </div>
</x-app-layout>
