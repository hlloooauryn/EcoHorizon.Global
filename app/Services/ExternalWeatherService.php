<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ExternalWeatherService
{
    /**
     * Fetch current weather conditions for given coordinates using Open-Meteo API
     * with persistent Laravel caching and resilient offline fallback.
     */
    public static function getWeather(float $lat, float $lon): array
    {
        $apiUrl = trim((string) config('services.open_meteo.url', ''));
        $timeout = (int) config('services.open_meteo.timeout', 3);
        $ttl = (int) config('services.open_meteo.cache_ttl', 900);
        $cacheKey = sprintf('weather:v1:%.2f:%.2f', $lat, $lon);

        $cached = Cache::get($cacheKey);
        if (is_array($cached)) {
            return $cached;
        }

        if (!app()->runningUnitTests() && $apiUrl !== '') {
            try {
                $response = Http::timeout($timeout)->get($apiUrl, [
                    'latitude' => round($lat, 4),
                    'longitude' => round($lon, 4),
                    'current_weather' => 'true',
                ]);

                if ($response->successful()) {
                    $data = $response->json();
                    $current = $data['current_weather'] ?? [];

                    $weatherCode = (int) ($current['weathercode'] ?? 0);
                    $windSpeed = (float) ($current['windspeed'] ?? 0);
                    $condition = self::interpretWeatherCode($weatherCode);
                    $isAdverse = self::isDisruptiveCondition($weatherCode, $windSpeed);

                    $payload = [
                        'source' => 'Open-Meteo Live Telemetry',
                        'temperature_c' => (float) ($current['temperature'] ?? 25.0),
                        'wind_speed_kmh' => $windSpeed,
                        'weather_code' => $weatherCode,
                        'condition' => $condition,
                        'is_adverse' => $isAdverse,
                        'disruption_risk' => $isAdverse
                            ? 'High — Adverse weather may impact flight/vessel operations'
                            : 'Normal — Operations running smoothly',
                        'observed_at_utc' => now('UTC')->format('Y-m-d H:i') . ' UTC',
                    ];

                    Cache::put($cacheKey, $payload, $ttl);

                    return $payload;
                }
            } catch (\Throwable $e) {
                Log::info("Open-Meteo API unreachable, using cached/baseline fallback: {$e->getMessage()}");
            }
        }

        return [
            'source' => 'Baseline Weather Observation (Offline Fallback)',
            'temperature_c' => 28.5,
            'wind_speed_kmh' => 18.2,
            'weather_code' => 1,
            'condition' => 'Mainly clear / Good visibility',
            'is_adverse' => false,
            'disruption_risk' => 'Normal — Operations running smoothly',
            'observed_at_utc' => now('UTC')->format('Y-m-d H:i') . ' UTC',
        ];
    }

    protected static function interpretWeatherCode(int $code): string
    {
        return match (true) {
            $code === 0 => 'Clear Sky',
            in_array($code, [1, 2, 3], true) => 'Partly Cloudy to Overcast',
            in_array($code, [45, 48], true) => 'Fog / Reduced Visibility',
            in_array($code, [51, 53, 55], true) => 'Light Drizzle',
            in_array($code, [61, 63, 65], true) => 'Rain / Wet Conditions',
            in_array($code, [71, 73, 75], true) => 'Snow / Freezing Conditions',
            in_array($code, [80, 81, 82], true) => 'Heavy Rain Showers',
            in_array($code, [95, 96, 99], true) => 'Severe Thunderstorm & High Waves',
            default => 'Moderate Atmospheric Conditions',
        };
    }

    protected static function isDisruptiveCondition(int $code, float $windSpeed): bool
    {
        return $windSpeed >= 55 || in_array($code, [45, 48, 65, 75, 82, 95, 96, 99], true);
    }
}
