<x-app-layout :title="__('Edit Carrier — EcoHorizon Global')">
    <x-slot:header>
        {{ __('Edit Carrier') }}
    </x-slot:header>

    <div class="max-w-2xl mx-auto space-y-6">
        <div class="pb-4 border-b border-slate-200">
            <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">{{ __('Edit Carrier Partner') }}: {{ $carrier->name }}</h1>
            <p class="text-sm text-slate-500 mt-1">{{ __('Update carrier routing profile and operational contact details.') }}</p>
        </div>

        <form action="{{ route('admin.carriers.update', $carrier->id) }}" method="POST" class="bg-white p-6 sm:p-8 rounded-2xl border border-slate-200 shadow-2xs space-y-4">
            @csrf
            @method('PUT')
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="sm:col-span-2">
                    <label class="block text-xs font-bold text-slate-700 uppercase mb-1">{{ __('Carrier Name') }} *</label>
                    <input type="text" name="name" required value="{{ old('name', $carrier->name) }}" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-300">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase mb-1">{{ __('Code') }} *</label>
                    <input type="text" name="code" required value="{{ old('code', $carrier->code) }}" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-300 font-mono uppercase">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase mb-1">{{ __('Transport Mode') }} *</label>
                    <select name="transport_mode" required class="w-full py-2 px-3 text-xs rounded-xl border border-slate-300 bg-white">
                        @foreach(['sea' => 'Sea Freight', 'land' => 'Land Transit', 'air' => 'Air Cargo', 'multimodal' => 'Multimodal'] as $mVal => $mLabel)
                            <option value="{{ $mVal }}" {{ old('transport_mode', $carrier->transport_mode) === $mVal ? 'selected' : '' }}>{{ __($mLabel) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex items-end pb-2">
                    <label class="inline-flex items-center gap-2 text-xs font-semibold text-slate-700 cursor-pointer">
                        <input type="checkbox" name="is_active" value="1" {{ old('is_active', $carrier->is_active) ? 'checked' : '' }} class="rounded text-brand-sky">
                        <span>{{ __('Active Partner') }}</span>
                    </label>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">{{ __('Contact Email') }}</label>
                    <input type="email" name="contact_email" value="{{ old('contact_email', $carrier->contact_email) }}" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-300">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">{{ __('Contact Phone') }}</label>
                    <input type="text" name="contact_phone" value="{{ old('contact_phone', $carrier->contact_phone) }}" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-300">
                </div>
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">{{ __('Website URL') }}</label>
                <input type="url" name="website" value="{{ old('website', $carrier->website) }}" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-300">
            </div>

            <div class="flex justify-end gap-3 pt-4 border-t border-slate-100">
                <a href="{{ route('admin.carriers.index') }}" class="px-4 py-2 rounded-xl text-xs font-bold bg-slate-100 text-slate-700">{{ __('Cancel') }}</a>
                <button type="submit" class="px-5 py-2 rounded-xl text-xs font-bold bg-brand-sky text-white">{{ __('Update Carrier') }}</button>
            </div>
        </form>
    </div>
</x-app-layout>
