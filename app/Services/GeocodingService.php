<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GeocodingService
{
    /**
     * Common ISO-2 to ISO-3 country code mapping for Geoapify results.
     *
     * @var array<string, string>
     */
    protected const ISO2_TO_ISO3 = [
        'id' => 'IDN', 'sg' => 'SGP', 'my' => 'MYS', 'th' => 'THA', 'vn' => 'VNM',
        'ph' => 'PHL', 'cn' => 'CHN', 'hk' => 'HKG', 'jp' => 'JPN', 'kr' => 'KOR',
        'tw' => 'TWN', 'in' => 'IND', 'au' => 'AUS', 'nz' => 'NZL', 'ae' => 'ARE',
        'sa' => 'SAU', 'qa' => 'QAT', 'de' => 'DEU', 'nl' => 'NLD', 'be' => 'BEL',
        'gb' => 'GBR', 'fr' => 'FRA', 'es' => 'ESP', 'it' => 'ITA', 'us' => 'USA',
        'ca' => 'CAN', 'br' => 'BRA', 'mx' => 'MEX', 'za' => 'ZAF', 'eg' => 'EGY',
    ];

    /**
     * Search places globally using configured provider (Geoapify primary, OpenStreetMap fallback).
     *
     * @return array<int, array<string, mixed>>
     */
    public function searchPlaces(string $query, int $limit = 6): array
    {
        $cleanQuery = trim($query);
        if (mb_strlen($cleanQuery) < 3) {
            return [];
        }

        $provider = strtolower((string) config('services.geocoding.provider', 'geoapify'));
        $ttl = max(60, (int) config('services.geocoding.cache_ttl', 3600));
        $cacheKey = 'geocode_search_' . md5($provider . '|' . mb_strtolower($cleanQuery) . '|' . $limit);

        $cached = Cache::get($cacheKey);
        if (is_array($cached) && !empty($cached)) {
            return $cached;
        }

        $results = [];

        if ($provider === 'geoapify' && !empty(config('services.geocoding.geoapify_key'))) {
            $results = $this->searchGeoapify($cleanQuery, $limit);
        }

        if (empty($results)) {
            $results = $this->searchNominatim($cleanQuery, $limit);
        }

        if (!empty($results)) {
            Cache::put($cacheKey, $results, $ttl);
        }

        return $results;
    }

    /**
     * Query Geoapify Autocomplete API cleanly with timeout and structured normalization.
     *
     * @return array<int, array<string, mixed>>
     */
    protected function searchGeoapify(string $query, int $limit): array
    {
        $apiKey = (string) config('services.geocoding.geoapify_key');
        if ($apiKey === '') {
            return [];
        }

        $url = trim((string) config('services.geocoding.geoapify_url', ''));
        if ($url === '') {
            return [];
        }
        $timeout = max(2, (int) config('services.geocoding.timeout', 4));

        try {
            $response = Http::timeout($timeout)->get($url, [
                'text' => $query,
                'limit' => $limit,
                'format' => 'json',
                'apiKey' => $apiKey,
            ]);

            if (!$response->successful()) {
                return [];
            }

            $payload = $response->json();
            $items = $payload['results'] ?? [];

            if (empty($items) && !empty($payload['features'])) {
                $items = array_map(fn ($f) => $f['properties'] ?? [], $payload['features']);
            }

            $normalized = [];
            foreach ($items as $item) {
                $lat = isset($item['lat']) ? (float) $item['lat'] : null;
                $lon = isset($item['lon']) ? (float) $item['lon'] : null;
                if ($lat === null || $lon === null) {
                    continue;
                }

                $city = trim((string) ($item['city'] ?? $item['town'] ?? $item['village'] ?? $item['county'] ?? $item['state'] ?? ''));
                $country = trim((string) ($item['country'] ?? ''));
                $name = trim((string) ($item['name'] ?? $item['address_line1'] ?? $city ?: $item['formatted'] ?? ''));

                if ($name === '') {
                    continue;
                }

                if ($city === '') {
                    $city = $name;
                }

                $iso2 = strtolower(trim((string) ($item['country_code'] ?? '')));
                $iso3 = self::ISO2_TO_ISO3[$iso2] ?? strtoupper(substr($iso2 !== '' ? $iso2 : 'GLB', 0, 3));

                $categoryText = implode(' ', array_filter([
                    (string) ($item['result_type'] ?? ''),
                    is_array($item['category'] ?? null) ? implode(' ', $item['category']) : (string) ($item['category'] ?? ''),
                    $name,
                    (string) ($item['formatted'] ?? ''),
                ]));

                $normalized[] = [
                    'source' => 'geoapify',
                    'external_id' => (string) ($item['place_id'] ?? md5($lat . ',' . $lon . '|' . $name)),
                    'name' => mb_substr($name, 0, 200),
                    'address' => trim((string) ($item['formatted'] ?? $item['address_line2'] ?? "{$name}, {$city}, {$country}")),
                    'city' => mb_substr($city, 0, 120),
                    'state' => mb_substr(trim((string) ($item['state'] ?? '')), 0, 120) ?: null,
                    'country' => mb_substr($country !== '' ? $country : 'Global', 0, 120),
                    'country_code' => $iso3,
                    'latitude' => round($lat, 6),
                    'longitude' => round($lon, 6),
                    'type' => $this->inferFacilityType($categoryText, (string) ($item['result_type'] ?? '')),
                ];
            }

            return $normalized;
        } catch (\Throwable $e) {
            Log::warning('Geoapify geocoding lookup failed cleanly', ['message' => $e->getMessage()]);
            return [];
        }
    }

    /**
     * Fallback search against OpenStreetMap Nominatim when primary provider is unset or unreachable.
     *
     * @return array<int, array<string, mixed>>
     */
    protected function searchNominatim(string $query, int $limit): array
    {
        $url = trim((string) config('services.geocoding.nominatim_url', ''));
        if ($url === '') {
            return [];
        }
        $userAgent = (string) config('services.geocoding.user_agent', 'EcoHorizonGlobal/1.0');
        $timeout = max(2, (int) config('services.geocoding.timeout', 4));

        try {
            $response = Http::timeout($timeout)
                ->withHeaders(['User-Agent' => $userAgent])
                ->get($url, [
                    'q' => $query,
                    'format' => 'jsonv2',
                    'addressdetails' => 1,
                    'limit' => $limit,
                ]);

            if (!$response->successful()) {
                return [];
            }

            $normalized = [];
            foreach ($response->json() ?? [] as $item) {
                $lat = isset($item['lat']) ? (float) $item['lat'] : null;
                $lon = isset($item['lon']) ? (float) $item['lon'] : null;
                if ($lat === null || $lon === null) {
                    continue;
                }

                $addr = $item['address'] ?? [];
                $city = trim((string) ($addr['city'] ?? $addr['town'] ?? $addr['village'] ?? $addr['county'] ?? $addr['state'] ?? ''));
                $country = trim((string) ($addr['country'] ?? 'Global'));
                $name = trim((string) ($item['name'] ?? '')) ?: trim(explode(',', (string) ($item['display_name'] ?? ''))[0]);
                if ($name === '') {
                    continue;
                }

                if ($city === '') {
                    $city = $name;
                }

                $iso2 = strtolower(trim((string) ($addr['country_code'] ?? '')));
                $iso3 = self::ISO2_TO_ISO3[$iso2] ?? strtoupper(substr($iso2 !== '' ? $iso2 : 'GLB', 0, 3));

                $categoryText = implode(' ', [
                    (string) ($item['category'] ?? ''),
                    (string) ($item['type'] ?? ''),
                    $name,
                    (string) ($item['display_name'] ?? ''),
                ]);

                $normalized[] = [
                    'source' => 'openstreetmap',
                    'external_id' => (string) ($item['place_id'] ?? md5($lat . ',' . $lon)),
                    'name' => mb_substr($name, 0, 200),
                    'address' => trim((string) ($item['display_name'] ?? "{$name}, {$city}, {$country}")),
                    'city' => mb_substr($city, 0, 120),
                    'state' => mb_substr(trim((string) ($addr['state'] ?? '')), 0, 120) ?: null,
                    'country' => mb_substr($country, 0, 120),
                    'country_code' => $iso3,
                    'latitude' => round($lat, 6),
                    'longitude' => round($lon, 6),
                    'type' => $this->inferFacilityType($categoryText, (string) ($item['type'] ?? '')),
                ];
            }

            return $normalized;
        } catch (\Throwable $e) {
            Log::warning('OpenStreetMap Nominatim lookup failed cleanly', ['message' => $e->getMessage()]);
            return [];
        }
    }

    /**
     * Map external map categories onto valid EcoHorizon facility types (no rail/train types).
     */
    protected function inferFacilityType(string $text, string $resultType): string
    {
        $lower = strtolower($text);

        if (preg_match('/\b(airport|aerodrome|bandara|airfield|airfreight|air cargo)\b/', $lower)) {
            return 'airport';
        }

        if (preg_match('/\b(seaport|harbour|harbor|pelabuhan|marina|ferry_terminal|port of|container terminal|dermaga)\b/', $lower)) {
            return 'seaport';
        }

        if (in_array(strtolower($resultType), ['city', 'town', 'county', 'state', 'district', 'suburb', 'postcode'], true)) {
            return 'inland_hub';
        }

        return 'warehouse';
    }
}
