<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class RouteGeometryService
{
    /**
     * Global maritime waypoint network representing real international shipping lanes, straits, and canals.
     * Coordinates are positioned strictly offshore so polylines never slice across continents, peninsulas, or islands.
     *
     * @var array<string, array{0: float, 1: float}>
     */
    protected const SEA_NODES = [
        // Southeast Asia & Indonesia Archipelagic Waters
        'east_java_sea' => [-6.5, 112.9],
        'karimunjawa' => [-5.6, 110.2],
        'java_sea' => [-5.6, 107.1],
        'sunda' => [-6.05, 105.75],
        'sunda_sw' => [-6.75, 104.3],
        'bangka_e' => [-1.6, 106.5],
        'lingga' => [0.3, 105.0],
        'sgp' => [1.22, 103.85],
        'malacca_s' => [1.75, 102.45],
        'malacca_mid' => [2.95, 100.85],
        'malacca_n' => [4.5, 98.8],
        'malacca_w' => [5.8, 95.1],

        // South / East China Sea, Japan, Korea & Pacific
        'scs_s' => [4.5, 106.5],
        'scs' => [13.5, 113.8],
        'taiwan_e' => [24.2, 122.4],
        'east_china' => [30.2, 123.5],
        'korea_strait' => [34.2, 128.9],
        'busan_strait' => [34.6, 129.4],
        'osaka_offshore' => [33.3, 135.7],
        'tokyo_bay' => [34.8, 139.9],
        'ryukyu_e' => [26.2, 129.8],
        'philippine_sea' => [15.5, 136.0],
        'bismarck_n' => [-1.0, 149.0],
        'coral_sea' => [-18.0, 154.5],
        'aus_se' => [-34.1, 151.6],
        'bass_strait' => [-39.2, 146.5],
        'pacific_w1' => [38.0, 154.0],
        'pacific_dl_w' => [44.5, 178.0],
        'pacific_dl_e' => [44.5, -178.0],
        'pacific_ne' => [48.2, -142.0],
        'juan_de_fuca' => [48.45, -125.2],
        'vancouver_strait' => [48.95, -123.35],
        'pacific_e1' => [36.5, -140.0],
        'us_west' => [33.6, -119.5],

        // Indian Ocean, Arabian Sea, Persian Gulf (Oman Offshore), & Red Sea
        'indian_n' => [5.6, 80.2],
        'arabian_se' => [11.8, 66.5],
        'arabian' => [13.5, 55.0],
        'ras_al_hadd' => [22.45, 60.25],
        'gulf_oman' => [24.75, 58.35],
        'hormuz' => [26.45, 56.45],
        'persian_gulf_e' => [25.6, 55.15],
        'aden' => [12.6, 44.5],
        'bab_el_mandeb' => [12.75, 43.3],
        'red_sea' => [21.5, 38.0],
        'suez' => [30.5, 32.35],

        // Mediterranean, Gibraltar, West Europe & North Sea
        'med_e' => [34.2, 24.5],
        'sicily_strait' => [36.9, 12.1],
        'med_w' => [37.5, 6.0],
        'gibraltar' => [35.95, -5.55],
        'st_vincent' => [36.9, -9.3],
        'finisterre' => [43.1, -9.7],
        'biscay' => [46.5, -6.5],
        'ushant' => [48.55, -5.4],
        'english_ch' => [50.4, -1.5],
        'dover' => [51.05, 1.45],
        'north_sea_w' => [52.1, 3.2],
        'north_sea' => [53.2, 4.2],
        'north_sea_e' => [54.15, 7.6],

        // Atlantic, Panama, Caribbean & South America
        'atlantic_n' => [44.0, -36.0],
        'us_east' => [39.6, -71.5],
        'caribbean' => [17.0, -73.0],
        'panama_e' => [9.5, -79.9],
        'panama_w' => [8.7, -79.55],
        'canary' => [28.0, -16.8],
        'cape_good_hope' => [-35.4, 20.0],
        'south_atl' => [-23.5, -40.5],
    ];

    /**
     * Bidirectional maritime corridor edges connecting SEA_NODES through navigable waters.
     *
     * @var array<int, array{0: string, 1: string}>
     */
    protected const SEA_EDGES = [
        // Indonesia & Malacca Corridor
        ['east_java_sea', 'karimunjawa'],
        ['karimunjawa', 'java_sea'],
        ['java_sea', 'sunda'],
        ['sunda', 'sunda_sw'],
        ['sunda_sw', 'indian_n'],
        ['java_sea', 'bangka_e'],
        ['bangka_e', 'lingga'],
        ['lingga', 'sgp'],
        ['sgp', 'malacca_s'],
        ['malacca_s', 'malacca_mid'],
        ['malacca_mid', 'malacca_n'],
        ['malacca_n', 'malacca_w'],
        ['malacca_w', 'indian_n'],

        // East Asia & Australia Corridor
        ['sgp', 'scs_s'],
        ['scs_s', 'scs'],
        ['scs', 'taiwan_e'],
        ['taiwan_e', 'east_china'],
        ['taiwan_e', 'ryukyu_e'],
        ['east_china', 'korea_strait'],
        ['korea_strait', 'busan_strait'],
        ['korea_strait', 'osaka_offshore'],
        ['east_china', 'ryukyu_e'],
        ['ryukyu_e', 'osaka_offshore'],
        ['osaka_offshore', 'tokyo_bay'],
        ['ryukyu_e', 'philippine_sea'],
        ['philippine_sea', 'bismarck_n'],
        ['bismarck_n', 'coral_sea'],
        ['coral_sea', 'aus_se'],
        ['aus_se', 'bass_strait'],

        // Trans-Pacific & Americas
        ['tokyo_bay', 'pacific_w1'],
        ['pacific_w1', 'pacific_dl_w'],
        ['pacific_dl_w', 'pacific_dl_e'],
        ['pacific_dl_e', 'pacific_ne'],
        ['pacific_dl_e', 'pacific_e1'],
        ['pacific_ne', 'juan_de_fuca'],
        ['juan_de_fuca', 'vancouver_strait'],
        ['pacific_ne', 'pacific_e1'],
        ['pacific_e1', 'us_west'],
        ['us_west', 'panama_w'],
        ['panama_w', 'panama_e'],
        ['panama_e', 'caribbean'],
        ['caribbean', 'us_east'],
        ['caribbean', 'south_atl'],
        ['us_east', 'atlantic_n'],

        // Indian Ocean, Arabian Sea, Oman Offshore, & Red Sea
        ['indian_n', 'arabian_se'],
        ['arabian_se', 'arabian'],
        ['arabian_se', 'ras_al_hadd'],
        ['arabian', 'ras_al_hadd'],
        ['ras_al_hadd', 'gulf_oman'],
        ['gulf_oman', 'hormuz'],
        ['hormuz', 'persian_gulf_e'],
        ['arabian', 'aden'],
        ['aden', 'bab_el_mandeb'],
        ['bab_el_mandeb', 'red_sea'],
        ['red_sea', 'suez'],

        // Mediterranean, Iberia Offshore, Biscay & North Sea
        ['suez', 'med_e'],
        ['med_e', 'sicily_strait'],
        ['sicily_strait', 'med_w'],
        ['med_w', 'gibraltar'],
        ['gibraltar', 'st_vincent'],
        ['st_vincent', 'finisterre'],
        ['finisterre', 'biscay'],
        ['biscay', 'ushant'],
        ['ushant', 'english_ch'],
        ['english_ch', 'dover'],
        ['dover', 'north_sea_w'],
        ['north_sea_w', 'north_sea'],
        ['north_sea', 'north_sea_e'],

        // Atlantic & Cape of Good Hope
        ['atlantic_n', 'biscay'],
        ['atlantic_n', 'ushant'],
        ['st_vincent', 'canary'],
        ['canary', 'cape_good_hope'],
        ['canary', 'south_atl'],
        ['cape_good_hope', 'south_atl'],
        ['cape_good_hope', 'arabian_se'],
        ['cape_good_hope', 'indian_n'],
    ];

    /**
     * Resolve antimeridian-safe polyline segments [[lat, lon], ...] for any transport leg.
     *
     * @return array{segments: array<int, array<int, array{0: float, 1: float}>>, source: string}
     */
    public static function getLegGeometry(
        float $lat1,
        float $lon1,
        float $lat2,
        float $lon2,
        string $mode = 'sea',
        bool $allowLiveExternal = true
    ): array {
        $mode = strtolower(trim($mode));

        if ($mode === 'air') {
            $arc = self::sphericalGreatCircle([$lat1, $lon1], [$lat2, $lon2], 24);
            return [
                'segments' => self::splitAtAntimeridian($arc),
                'source' => 'great_circle',
            ];
        }

        if ($mode === 'land') {
            return self::resolveLandGeometry($lat1, $lon1, $lat2, $lon2, $allowLiveExternal);
        }

        $seaPoints = self::resolveSeaLaneGeometry($lat1, $lon1, $lat2, $lon2);
        return [
            'segments' => self::splitAtAntimeridian($seaPoints),
            'source' => 'maritime_graph',
        ];
    }

    /**
     * Split any polyline across +/- 180 deg longitude so routes crossing the Pacific
     * never stretch horizontally backward across Europe/America.
     *
     * @param  array<int, array{0: float, 1: float}>  $points
     * @return array<int, array<int, array{0: float, 1: float}>>
     */
    public static function splitAtAntimeridian(array $points): array
    {
        if (count($points) < 2) {
            return empty($points) ? [] : [$points];
        }

        $segments = [];
        $current = [$points[0]];

        for ($i = 1, $len = count($points); $i < $len; $i++) {
            [$lat1, $lon1] = $points[$i - 1];
            [$lat2, $lon2] = $points[$i];
            $dLon = $lon2 - $lon1;

            if (abs($dLon) > 180.0) {
                if ($dLon > 180.0) {
                    $unwrappedLon2 = $lon2 - 360.0;
                    $t = abs($unwrappedLon2 - $lon1) > 1e-9 ? (-180.0 - $lon1) / ($unwrappedLon2 - $lon1) : 0.5;
                    $crossLat = round($lat1 + $t * ($lat2 - $lat1), 5);
                    $current[] = [$crossLat, -180.0];
                    $segments[] = $current;
                    $current = [[$crossLat, 180.0], [$lat2, $lon2]];
                } else {
                    $unwrappedLon2 = $lon2 + 360.0;
                    $t = abs($unwrappedLon2 - $lon1) > 1e-9 ? (180.0 - $lon1) / ($unwrappedLon2 - $lon1) : 0.5;
                    $crossLat = round($lat1 + $t * ($lat2 - $lat1), 5);
                    $current[] = [$crossLat, 180.0];
                    $segments[] = $current;
                    $current = [[$crossLat, -180.0], [$lat2, $lon2]];
                }
            } else {
                $current[] = [$lat2, $lon2];
            }
        }

        if (!empty($current)) {
            $segments[] = $current;
        }

        return $segments;
    }

    /**
     * Resolve overland geometry using persistent cached OSRM response with safe fallback.
     *
     * @return array{segments: array<int, array<int, array{0: float, 1: float}>>, source: string}
     */
    protected static function resolveLandGeometry(
        float $lat1,
        float $lon1,
        float $lat2,
        float $lon2,
        bool $allowLiveExternal
    ): array {
        $cacheKey = sprintf('route_geom:land:v2:%.4f:%.4f:%.4f:%.4f', $lat1, $lon1, $lat2, $lon2);
        $cached = Cache::get($cacheKey);
        if (is_array($cached) && !empty($cached['segments'])) {
            return $cached;
        }

        $straightKm = self::haversineKm($lat1, $lon1, $lat2, $lon2);
        $provider = (string) config('services.routing.provider', 'osrm');
        $osrmBase = rtrim((string) config('services.routing.osrm_url', ''), '/');
        $timeout = min(3, max(1, (int) config('services.routing.timeout', 3)));
        $ttl = (int) config('services.routing.cache_ttl', 86400);

        if ($allowLiveExternal && $provider === 'osrm' && $osrmBase !== '' && $straightKm > 1 && $straightKm < 5500) {
            try {
                $url = sprintf('%s/route/v1/driving/%s,%s;%s,%s', $osrmBase, $lon1, $lat1, $lon2, $lat2);
                $response = Http::timeout($timeout)->get($url, [
                    'overview' => 'simplified',
                    'geometries' => 'geojson',
                ]);

                if ($response->successful()) {
                    $coords = $response->json('routes.0.geometry.coordinates');
                    if (is_array($coords) && count($coords) >= 2) {
                        $latLngPoints = self::downsampleCoords(
                            array_map(fn($c) => [round((float) $c[1], 5), round((float) $c[0], 5)], $coords),
                            75
                        );

                        $result = [
                            'segments' => self::splitAtAntimeridian($latLngPoints),
                            'source' => 'osrm_driving',
                        ];

                        Cache::put($cacheKey, $result, $ttl);
                        return $result;
                    }
                }
            } catch (\Throwable $e) {
                Log::info("OSRM route lookup unreachable, using overland corridor fallback: {$e->getMessage()}");
            }
        }

        $fallbackPoints = self::overlandCorridorFallback([$lat1, $lon1], [$lat2, $lon2]);
        return [
            'segments' => self::splitAtAntimeridian($fallbackPoints),
            'source' => 'overland_corridor',
        ];
    }

    /**
     * Compute maritime shipping lane waypoints using shortest-path Dijkstra on SEA_NODES.
     * No broad straight-line bypass so vessels always follow straits, channels, and offshore lanes.
     *
     * @return array<int, array{0: float, 1: float}>
     */
    protected static function resolveSeaLaneGeometry(float $lat1, float $lon1, float $lat2, float $lon2): array
    {
        $directKm = self::haversineKm($lat1, $lon1, $lat2, $lon2);
        if ($directKm < 90) {
            return self::sphericalGreatCircle([$lat1, $lon1], [$lat2, $lon2], 6);
        }

        $startNode = self::nearestSeaNode($lat1, $lon1);
        $endNode = self::nearestSeaNode($lat2, $lon2);

        if (!$startNode || !$endNode) {
            return self::sphericalGreatCircle([$lat1, $lon1], [$lat2, $lon2], 14);
        }

        $nodePath = ($startNode === $endNode) ? [$startNode] : self::dijkstra($startNode, $endNode);
        $waypoints = [[round($lat1, 5), round($lon1, 5)]];

        foreach ($nodePath as $nodeKey) {
            $coords = self::SEA_NODES[$nodeKey];
            if (self::haversineKm(end($waypoints)[0], end($waypoints)[1], $coords[0], $coords[1]) > 25) {
                $waypoints[] = $coords;
            }
        }

        if (self::haversineKm(end($waypoints)[0], end($waypoints)[1], $lat2, $lon2) > 5) {
            $waypoints[] = [round($lat2, 5), round($lon2, 5)];
        }

        $dense = [];
        for ($i = 0, $n = count($waypoints) - 1; $i < $n; $i++) {
            $segPts = self::sphericalGreatCircle($waypoints[$i], $waypoints[$i + 1], 8);
            if ($i > 0) {
                array_shift($segPts);
            }
            array_push($dense, ...$segPts);
        }

        return $dense;
    }

    /**
     * Find shortest path across bidirectional SEA_EDGES via Dijkstra.
     *
     * @return array<int, string>
     */
    protected static function dijkstra(string $start, string $goal): array
    {
        $adj = [];
        foreach (self::SEA_EDGES as [$a, $b]) {
            [$la1, $lo1] = self::SEA_NODES[$a];
            [$la2, $lo2] = self::SEA_NODES[$b];
            $w = self::haversineKm($la1, $lo1, $la2, $lo2);
            $adj[$a][$b] = $w;
            $adj[$b][$a] = $w;
        }

        $dist = [];
        $prev = [];
        $unvisited = [];

        foreach (array_keys(self::SEA_NODES) as $node) {
            $dist[$node] = INF;
            $prev[$node] = null;
            $unvisited[$node] = true;
        }
        $dist[$start] = 0.0;

        while (!empty($unvisited)) {
            $u = null;
            $best = INF;
            foreach ($unvisited as $node => $_) {
                if ($dist[$node] < $best) {
                    $best = $dist[$node];
                    $u = $node;
                }
            }

            if ($u === null || $u === $goal) {
                break;
            }
            unset($unvisited[$u]);

            foreach ($adj[$u] ?? [] as $v => $weight) {
                if (!isset($unvisited[$v])) {
                    continue;
                }
                $alt = $dist[$u] + $weight;
                if ($alt < $dist[$v]) {
                    $dist[$v] = $alt;
                    $prev[$v] = $u;
                }
            }
        }

        $path = [];
        $curr = $goal;
        while ($curr !== null) {
            array_unshift($path, $curr);
            $curr = $prev[$curr] ?? null;
        }

        return ($path[0] ?? null) === $start ? $path : [$start, $goal];
    }

    protected static function nearestSeaNode(float $lat, float $lon): ?string
    {
        $bestNode = null;
        $bestDist = INF;
        foreach (self::SEA_NODES as $key => [$nLat, $nLon]) {
            $d = self::haversineKm($lat, $lon, $nLat, $nLon);
            if ($d < $bestDist) {
                $bestDist = $d;
                $bestNode = $key;
            }
        }
        return $bestNode;
    }

    /**
     * Generate regional corridor points when live OSRM is unavailable/outside cache.
     *
     * @return array<int, array{0: float, 1: float}>
     */
    protected static function overlandCorridorFallback(array $origin, array $dest): array
    {
        [$lat1, $lon1] = $origin;
        [$lat2, $lon2] = $dest;

        // Java Island Trans-Java Arterial Highway Corridor
        if ($lat1 < -5.5 && $lat1 > -9.0 && $lat2 < -5.5 && $lat2 > -9.0 && $lon1 > 105 && $lon2 > 105) {
            $javaNodes = [
                'jkt' => [-6.18, 106.82],
                'ckg' => [-6.35, 107.17],
                'cbn' => [-6.73, 108.55],
                'smg' => [-6.98, 110.42],
                'slo' => [-7.55, 110.82],
                'sub' => [-7.28, 112.74],
            ];
            $mid = array_values(array_filter(
                $javaNodes,
                fn($p) => $p[1] > min($lon1, $lon2) + 0.35 && $p[1] < max($lon1, $lon2) - 0.35
            ));
            if ($lon1 > $lon2) {
                $mid = array_reverse($mid);
            }
            return array_merge([$origin], $mid, [$dest]);
        }

        return self::sphericalGreatCircle($origin, $dest, 10);
    }

    /**
     * Spherical linear interpolation (SLERP) along Earth's surface between two lat/lon pairs.
     *
     * @param  array{0: float, 1: float}  $start
     * @param  array{0: float, 1: float}  $end
     * @return array<int, array{0: float, 1: float}>
     */
    public static function sphericalGreatCircle(array $start, array $end, int $steps = 20): array
    {
        $lat1 = deg2rad($start[0]);
        $lon1 = deg2rad($start[1]);
        $lat2 = deg2rad($end[0]);
        $lon2 = deg2rad($end[1]);

        $cosDelta = sin($lat1) * sin($lat2) + cos($lat1) * cos($lat2) * cos($lon2 - $lon1);
        $delta = acos(max(-1.0, min(1.0, $cosDelta)));

        if ($delta < 1e-6) {
            return [[round($start[0], 5), round($start[1], 5)], [round($end[0], 5), round($end[1], 5)]];
        }

        $points = [];
        $sinDelta = sin($delta);

        for ($i = 0; $i <= $steps; $i++) {
            $f = $i / $steps;
            $a = sin((1 - $f) * $delta) / $sinDelta;
            $b = sin($f * $delta) / $sinDelta;

            $x = $a * cos($lat1) * cos($lon1) + $b * cos($lat2) * cos($lon2);
            $y = $a * cos($lat1) * sin($lon1) + $b * cos($lat2) * sin($lon2);
            $z = $a * sin($lat1) + $b * sin($lat2);

            $lat = rad2deg(atan2($z, sqrt($x * $x + $y * $y)));
            $lon = rad2deg(atan2($y, $x));

            $points[] = [round($lat, 5), round($lon, 5)];
        }

        return $points;
    }

    protected static function haversineKm(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $r = 6371.0;
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon / 2) ** 2;
        return 2 * $r * asin(min(1.0, sqrt($a)));
    }

    /**
     * Reduce overly dense point lists while preserving start and end anchors.
     *
     * @param  array<int, array{0: float, 1: float}>  $points
     * @return array<int, array{0: float, 1: float}>
     */
    protected static function downsampleCoords(array $points, int $maxVertices): array
    {
        $total = count($points);
        if ($total <= $maxVertices) {
            return $points;
        }

        $step = ($total - 1) / ($maxVertices - 1);
        $sampled = [];
        for ($i = 0; $i < $maxVertices - 1; $i++) {
            $sampled[] = $points[(int) round($i * $step)];
        }
        $sampled[] = $points[$total - 1];

        return $sampled;
    }
}
