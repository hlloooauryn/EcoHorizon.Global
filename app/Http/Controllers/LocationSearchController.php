<?php

namespace App\Http\Controllers;

use App\Models\Location;
use App\Models\Shipment;
use App\Services\GeocodingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class LocationSearchController extends Controller
{
    public function __construct(
        protected GeocodingService $geocoding
    ) {}

    /**
     * Search local registered facilities first, then append live Geoapify Maps suggestions.
     */
    public function search(Request $request): JsonResponse
    {
        Gate::authorize('create', Shipment::class);

        $query = trim((string) $request->query('q', ''));
        if (mb_strlen($query) < 2) {
            return response()->json([
                'local' => [],
                'external' => [],
                'provider' => config('services.geocoding.provider', 'geoapify'),
            ]);
        }

        $localMatches = Location::query()
            ->where(function ($q) use ($query) {
                $q->where('name', 'like', "%{$query}%")
                  ->orWhere('city', 'like', "%{$query}%")
                  ->orWhere('country', 'like', "%{$query}%")
                  ->orWhere('code', 'like', "%{$query}%");
            })
            ->orderBy('name')
            ->limit(8)
            ->get();

        $externalMatches = [];
        if (mb_strlen($query) >= 3) {
            $rawExternal = $this->geocoding->searchPlaces($query, 6);
            foreach ($rawExternal as $ext) {
                // Skip external hits that closely match an already returned local hub (~2km radius)
                $duplicate = $localMatches->contains(function (Location $loc) use ($ext) {
                    $sameName = strcasecmp($loc->name, $ext['name']) === 0;
                    $nearCoords = abs($loc->latitude - $ext['latitude']) < 0.02
                        && abs($loc->longitude - $ext['longitude']) < 0.02;

                    return $sameName || $nearCoords;
                });

                if (!$duplicate) {
                    $externalMatches[] = $ext;
                }
            }
        }

        return response()->json([
            'local' => $localMatches,
            'external' => $externalMatches,
            'provider' => config('services.geocoding.provider', 'geoapify'),
        ]);
    }

    /**
     * Persist or match a selected Geoapify Maps place into the locations table so shipments
     * and multimodal routing can compute distances, polylines, and GLEC emissions seamlessly.
     */
    public function resolve(Request $request): JsonResponse
    {
        Gate::authorize('create', Shipment::class);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'type' => ['nullable', 'string', 'in:seaport,airport,warehouse,inland_hub,distribution_center'],
            'address' => ['nullable', 'string', 'max:500'],
            'city' => ['required', 'string', 'max:120'],
            'state' => ['nullable', 'string', 'max:120'],
            'country' => ['required', 'string', 'max:120'],
            'country_code' => ['nullable', 'string', 'min:2', 'max:3'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
        ]);

        $lat = round((float) $validated['latitude'], 6);
        $lon = round((float) $validated['longitude'], 6);
        $name = trim($validated['name']);
        $city = trim($validated['city']);

        $existing = Location::query()
            ->where('city', $city)
            ->whereBetween('latitude', [$lat - 0.005, $lat + 0.005])
            ->whereBetween('longitude', [$lon - 0.005, $lon + 0.005])
            ->where('name', $name)
            ->first();

        if ($existing) {
            return response()->json(['location' => $existing]);
        }

        $prefix = strtoupper(preg_replace('/[^A-Z]/i', '', $city) ?: 'LOC');
        $prefix = substr($prefix, 0, 3) ?: 'LOC';
        do {
            $code = 'MAP-' . $prefix . '-' . strtoupper(Str::random(4));
        } while (Location::where('code', $code)->exists());

        $iso3 = strtoupper(trim((string) ($validated['country_code'] ?? 'GLB')));
        if (strlen($iso3) < 2) {
            $iso3 = 'GLB';
        }

        $location = Location::create([
            'name' => $name,
            'code' => $code,
            'type' => $validated['type'] ?? 'inland_hub',
            'address' => trim((string) ($validated['address'] ?? "{$name}, {$city}, {$validated['country']}")),
            'city' => $city,
            'state' => $validated['state'] ?? null,
            'country' => trim($validated['country']),
            'country_code' => substr($iso3, 0, 3),
            'latitude' => $lat,
            'longitude' => $lon,
        ]);

        return response()->json(['location' => $location], 201);
    }
}
