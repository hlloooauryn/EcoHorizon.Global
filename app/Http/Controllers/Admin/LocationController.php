<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Location;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class LocationController extends Controller
{
    public function index(Request $request): View
    {
        $query = Location::query();

        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        if ($request->filled('search')) {
            $search = trim((string) $request->search);
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('code', 'like', "%{$search}%")
                  ->orWhere('city', 'like', "%{$search}%")
                  ->orWhere('country', 'like', "%{$search}%");
            });
        }

        $locations = $query->orderBy('country')->orderBy('city')->orderBy('name')->paginate(12)->withQueryString();

        return view('admin.locations.index', compact('locations'));
    }

    public function create(): View
    {
        return view('admin.locations.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge([
            'latitude' => \App\Services\ShipmentService::normalizeDecimalInput($request->input('latitude')),
            'longitude' => \App\Services\ShipmentService::normalizeDecimalInput($request->input('longitude')),
        ]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:50', 'unique:locations,code'],
            'type' => ['required', 'string', 'in:seaport,airport,warehouse,inland_hub,distribution_center'],
            'address' => ['required', 'string'],
            'city' => ['required', 'string', 'max:120'],
            'state' => ['nullable', 'string', 'max:120'],
            'country' => ['required', 'string', 'max:120'],
            'country_code' => ['required', 'string', 'min:2', 'max:3'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'contact_person' => ['nullable', 'string', 'max:255'],
            'contact_phone' => ['nullable', 'string', 'max:50'],
        ]);

        $location = Location::create([
            ...$validated,
            'code' => strtoupper(trim($validated['code'])),
            'country_code' => strtoupper(trim($validated['country_code'])),
        ]);

        AuditLog::log('CREATE_LOCATION', $location, "Created location {$location->name} ({$location->code}).", null, $location->toArray());

        return redirect()->route('admin.locations.index')
            ->with('success', __('Location :name created successfully.', ['name' => $location->name]));
    }

    public function edit(Location $location): View
    {
        return view('admin.locations.edit', compact('location'));
    }

    public function update(Request $request, Location $location): RedirectResponse
    {
        $request->merge([
            'latitude' => \App\Services\ShipmentService::normalizeDecimalInput($request->input('latitude')),
            'longitude' => \App\Services\ShipmentService::normalizeDecimalInput($request->input('longitude')),
        ]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:50', Rule::unique('locations', 'code')->ignore($location->id)],
            'type' => ['required', 'string', 'in:seaport,airport,warehouse,inland_hub,distribution_center'],
            'address' => ['required', 'string'],
            'city' => ['required', 'string', 'max:120'],
            'state' => ['nullable', 'string', 'max:120'],
            'country' => ['required', 'string', 'max:120'],
            'country_code' => ['required', 'string', 'min:2', 'max:3'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'contact_person' => ['nullable', 'string', 'max:255'],
            'contact_phone' => ['nullable', 'string', 'max:50'],
        ]);

        $old = $location->toArray();
        $location->update([
            ...$validated,
            'code' => strtoupper(trim($validated['code'])),
            'country_code' => strtoupper(trim($validated['country_code'])),
        ]);

        AuditLog::log('UPDATE_LOCATION', $location, "Updated location {$location->name} ({$location->code}).", $old, $location->toArray());

        return redirect()->route('admin.locations.index')
            ->with('success', __('Location :name updated successfully.', ['name' => $location->name]));
    }

    public function destroy(Location $location): RedirectResponse
    {
        if ($location->outboundShipments()->exists() || $location->inboundShipments()->exists()) {
            return back()->with('error', __('Cannot delete a location currently referenced by existing shipments.'));
        }

        $name = $location->name;
        AuditLog::log('DELETE_LOCATION', $location, "Deleted location {$name}.", $location->toArray(), null);
        $location->delete();

        return redirect()->route('admin.locations.index')
            ->with('success', __('Location :name deleted successfully.', ['name' => $name]));
    }
}
