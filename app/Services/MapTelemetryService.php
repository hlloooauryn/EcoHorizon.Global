<?php

namespace App\Services;

use App\Models\DeliveryException;
use App\Models\Shipment;
use Illuminate\Support\Collection;

class MapTelemetryService
{
    /**
     * Build unified, antimeridian-safe shipment route payloads with full active exception metadata
     * for Admin, Operator, and Customer fleet overview maps.
     *
     * @param  Collection<int, Shipment>  $shipments
     * @return Collection<int, array<string, mixed>>
     */
    public static function buildFleetMapPayload(Collection $shipments, bool $allowLiveOsrm = false): Collection
    {
        $oneWeekAgo = now()->subDays(7);
        $liveBudget = $allowLiveOsrm ? 4 : 0;

        return $shipments->map(function (Shipment $s) use ($oneWeekAgo, &$liveBudget) {
            $mainLeg = $s->transportLegs->first();
            $originLat = $s->originLocation?->latitude !== null ? (float) $s->originLocation->latitude : null;
            $originLon = $s->originLocation?->longitude !== null ? (float) $s->originLocation->longitude : null;
            $destLat = $s->destinationLocation?->latitude !== null ? (float) $s->destinationLocation->latitude : null;
            $destLon = $s->destinationLocation?->longitude !== null ? (float) $s->destinationLocation->longitude : null;

            $isDelivered = in_array($s->current_status, ['DELIVERED', 'ARRIVED_AT_DESTINATION', 'DELIVERED_TO_WAREHOUSE', 'COMPLETED'], true);
            $deliveredDate = $s->actual_delivery_date ?? $s->proof_of_delivery_at ?? ($isDelivered ? $s->updated_at : null);
            $isHistory = $isDelivered && $deliveredDate && $deliveredDate->lt($oneWeekAgo);

            $activeExceptions = self::formatActiveExceptions($s);

            $legs = $s->transportLegs->sortBy('sequence_number')->values()->map(function ($leg) use (&$liveBudget) {
                $legOriginLat = $leg->originLocation?->latitude !== null ? (float) $leg->originLocation->latitude : null;
                $legOriginLon = $leg->originLocation?->longitude !== null ? (float) $leg->originLocation->longitude : null;
                $legDestLat = $leg->destinationLocation?->latitude !== null ? (float) $leg->destinationLocation->latitude : null;
                $legDestLon = $leg->destinationLocation?->longitude !== null ? (float) $leg->destinationLocation->longitude : null;

                $mode = $leg->transport_mode ?? 'sea';
                $geometry = ['segments' => [], 'source' => 'none'];

                if ($legOriginLat !== null && $legOriginLon !== null && $legDestLat !== null && $legDestLon !== null) {
                    $canLive = $mode === 'land' && $liveBudget > 0;
                    if ($canLive) {
                        $liveBudget--;
                    }
                    $geometry = RouteGeometryService::getLegGeometry(
                        $legOriginLat,
                        $legOriginLon,
                        $legDestLat,
                        $legDestLon,
                        $mode,
                        $canLive
                    );
                }

                return [
                    'id' => $leg->id,
                    'sequence' => $leg->sequence_number,
                    'mode' => $mode,
                    'carrier' => $leg->carrier_name,
                    'status' => $leg->status,
                    'distance_km' => (float) $leg->distance_km,
                    'geometry_segments' => $geometry['segments'],
                    'geometry_source' => $geometry['source'],
                    'origin' => [
                        'name' => $leg->originLocation?->name,
                        'city' => $leg->originLocation?->city,
                        'country' => $leg->originLocation?->country_code,
                        'type' => $leg->originLocation?->type,
                        'lat' => $legOriginLat,
                        'lon' => $legOriginLon,
                    ],
                    'destination' => [
                        'name' => $leg->destinationLocation?->name,
                        'city' => $leg->destinationLocation?->city,
                        'country' => $leg->destinationLocation?->country_code,
                        'type' => $leg->destinationLocation?->type,
                        'lat' => $legDestLat,
                        'lon' => $legDestLon,
                    ],
                ];
            })->toArray();

            $fallbackGeometry = [];
            if (empty($legs) && $originLat !== null && $originLon !== null && $destLat !== null && $destLon !== null) {
                $fallbackGeometry = RouteGeometryService::getLegGeometry(
                    $originLat,
                    $originLon,
                    $destLat,
                    $destLon,
                    $mainLeg?->transport_mode ?? 'sea',
                    false
                )['segments'];
            }

            return [
                'id' => $s->id,
                'tracking_number' => $s->tracking_number,
                'status' => $s->current_status,
                'is_delayed' => $s->isDelayed(),
                'has_exception' => $activeExceptions->isNotEmpty() || in_array($s->current_status, ['DELIVERY_EXCEPTION', 'CRITICAL_EXCEPTION', 'DELAYED'], true),
                'active_exceptions' => $activeExceptions->values()->toArray(),
                'is_history' => (bool) $isHistory,
                'delivered_at' => $deliveredDate ? $deliveredDate->copy()->setTimezone('UTC')->format('M d, Y H:i') . ' UTC' : null,
                'eta' => $s->eta ? $s->eta->copy()->setTimezone('UTC')->format('M d, Y H:i') . ' UTC' : 'Pending',
                'service_level' => $s->serviceLevel?->name ?? 'Standard Freight',
                'carrier' => $mainLeg?->carrier_name ?? 'EcoHorizon Global',
                'mode' => $mainLeg?->transport_mode ?? 'sea',
                'weight' => $s->cargo_weight_tonnes,
                'co2e' => $s->total_estimated_co2e_kg,
                'cargo_description' => $s->cargo_description,
                'legs' => $legs,
                'fallback_geometry' => $fallbackGeometry,
                'origin' => [
                    'name' => $s->originLocation?->name ?? 'Origin Terminal',
                    'city' => $s->originLocation?->city ?? 'Origin',
                    'country' => $s->originLocation?->country_code ?? 'ORG',
                    'type' => $s->originLocation?->type ?? 'hub',
                    'lat' => $originLat,
                    'lon' => $originLon,
                ],
                'destination' => [
                    'name' => $s->destinationLocation?->name ?? 'Destination Terminal',
                    'city' => $s->destinationLocation?->city ?? 'Destination',
                    'country' => $s->destinationLocation?->country_code ?? 'DST',
                    'type' => $s->destinationLocation?->type ?? 'hub',
                    'lat' => $destLat,
                    'lon' => $destLon,
                ],
            ];
        })->values();
    }

    /**
     * Build single-shipment telemetry payload (route legs with real paths, exceptions, weather).
     *
     * @return array{mapRoute: array<int, array<string, mixed>>, weatherData: ?array<string, mixed>, activeExceptions: array<int, array<string, mixed>>}
     */
    public static function buildShipmentDetailTelemetry(Shipment $shipment, bool $customerVisibleOnly = false): array
    {
        $liveBudget = 6;
        $activeExceptions = self::formatActiveExceptions($shipment, $customerVisibleOnly)->values()->toArray();

        $mapRoute = [];
        foreach ($shipment->transportLegs->sortBy('sequence_number') as $leg) {
            if (!$leg->originLocation || !$leg->destinationLocation) {
                continue;
            }

            $originLat = (float) $leg->originLocation->latitude;
            $originLon = (float) $leg->originLocation->longitude;
            $destLat = (float) $leg->destinationLocation->latitude;
            $destLon = (float) $leg->destinationLocation->longitude;
            $canLive = $leg->transport_mode === 'land' && $liveBudget > 0;
            if ($canLive) {
                $liveBudget--;
            }

            $geometry = RouteGeometryService::getLegGeometry(
                $originLat,
                $originLon,
                $destLat,
                $destLon,
                $leg->transport_mode,
                $canLive
            );

            $legExceptions = array_values(array_filter(
                $activeExceptions,
                fn($ex) => $ex['transport_leg_id'] === null || $ex['transport_leg_id'] === $leg->id
            ));

            $mapRoute[] = [
                'id' => $leg->id,
                'sequence' => $leg->sequence_number,
                'mode' => $leg->transport_mode,
                'carrier' => $leg->carrier_name,
                'reference' => $leg->transport_reference,
                'status' => $leg->status,
                'distance_km' => (float) $leg->distance_km,
                'geometry_segments' => $geometry['segments'],
                'geometry_source' => $geometry['source'],
                'exceptions' => $legExceptions,
                'origin' => [
                    'name' => $leg->originLocation->name,
                    'city' => $leg->originLocation->city,
                    'country' => $leg->originLocation->country,
                    'type' => $leg->originLocation->type,
                    'lat' => $originLat,
                    'lon' => $originLon,
                ],
                'destination' => [
                    'name' => $leg->destinationLocation->name,
                    'city' => $leg->destinationLocation->city,
                    'country' => $leg->destinationLocation->country,
                    'type' => $leg->destinationLocation->type,
                    'lat' => $destLat,
                    'lon' => $destLon,
                ],
            ];
        }

        $activeLeg = $shipment->transportLegs->where('status', 'IN_TRANSIT')->first()
            ?? $shipment->transportLegs->where('status', 'PENDING')->first()
            ?? $shipment->transportLegs->last();

        $weatherLocation = $activeLeg?->destinationLocation ?? $shipment->destinationLocation;
        $weatherData = null;

        if ($weatherLocation && $weatherLocation->latitude !== null && $weatherLocation->longitude !== null) {
            $weatherData = ExternalWeatherService::getWeather(
                (float) $weatherLocation->latitude,
                (float) $weatherLocation->longitude
            );
            $weatherData['location_name'] = $weatherLocation->name;
            $weatherData['city'] = $weatherLocation->city;
            $weatherData['country'] = $weatherLocation->country;
        }

        return [
            'mapRoute' => $mapRoute,
            'trackingPoints' => self::formatTrackingPoints($shipment, $customerVisibleOnly),
            'weatherData' => $weatherData,
            'activeExceptions' => $activeExceptions,
        ];
    }

    /**
     * Build clickable tracking event marker points for single-shipment Leaflet maps.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function formatTrackingPoints(Shipment $shipment, bool $customerVisibleOnly = false): array
    {
        $events = $shipment->relationLoaded('trackingEvents')
            ? $shipment->trackingEvents
            : $shipment->trackingEvents()->get();

        if ($customerVisibleOnly) {
            $events = $events->where('is_customer_visible', true);
        }

        $legsById = $shipment->transportLegs->keyBy('id');
        $points = [];

        foreach ($events->sortBy([['event_time', 'asc'], ['id', 'asc']]) as $ev) {
            $lat = $ev->latitude !== null ? (float) $ev->latitude : null;
            $lon = $ev->longitude !== null ? (float) $ev->longitude : null;

            if ($lat === null || $lon === null) {
                $leg = $ev->transport_leg_id ? $legsById->get($ev->transport_leg_id) : null;
                $useDest = in_array($ev->event_type, ['ARRIVED_HUB', 'HUB_ARRIVAL', 'ARRIVED_TERMINAL', 'CUSTOMS_CLEARED', 'DELIVERED', 'DELIVERY_CONFIRMATION', 'HANDOVER'], true)
                    || in_array($ev->status_after_event, ['ARRIVED_AT_TRANSIT_HUB', 'ARRIVED_AT_DESTINATION_TERMINAL', 'AWAITING_CUSTOMER_PICKUP', 'DELIVERED'], true);

                $fallbackLoc = $leg
                    ? ($useDest ? $leg->destinationLocation : $leg->originLocation)
                    : ($useDest ? $shipment->destinationLocation : $shipment->originLocation);

                if ($fallbackLoc && $fallbackLoc->latitude !== null && $fallbackLoc->longitude !== null) {
                    $lat = (float) $fallbackLoc->latitude;
                    $lon = (float) $fallbackLoc->longitude;
                }
            }

            if ($lat === null || $lon === null) {
                continue;
            }

            $isException = in_array($ev->event_type, ['EXCEPTION_LOGGED', 'DELAYED'], true)
                || in_array($ev->status_after_event, ['DELAYED', 'DELIVERY_EXCEPTION', 'CRITICAL_EXCEPTION'], true);

            $points[] = [
                'id' => $ev->id,
                'event_type' => $ev->event_type,
                'event_label' => __(ucwords(strtolower(str_replace('_', ' ', (string) $ev->event_type)))),
                'status' => $ev->status_after_event ?? $shipment->current_status,
                'event_time_utc' => $ev->event_time?->copy()->setTimezone('UTC')->format('M d, Y H:i') . ' UTC',
                'location_name' => $ev->location_name ?: ($shipment->originLocation?->name ?? 'Checkpoint'),
                'description' => __((string) $ev->description),
                'is_exception' => $isException,
                'lat' => $lat,
                'lon' => $lon,
            ];
        }

        return $points;
    }

    /**
     * Format active delivery exceptions into clean structured telemetry summaries.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public static function formatActiveExceptions(Shipment $shipment, bool $customerVisibleOnly = false): Collection
    {
        $source = $shipment->relationLoaded('activeExceptions')
            ? $shipment->activeExceptions
            : ($shipment->relationLoaded('deliveryExceptions')
                ? $shipment->deliveryExceptions->filter(fn(DeliveryException $ex) => $ex->isActive())
                : $shipment->activeExceptions()->get());

        if ($customerVisibleOnly) {
            $source = $source->where('is_customer_visible', true);
        }

        return $source->map(function (DeliveryException $ex) {
            return [
                'id' => $ex->id,
                'transport_leg_id' => $ex->transport_leg_id,
                'category' => DeliveryException::normalizeCategory($ex->category),
                'category_label' => __($ex->humanCategoryLabel()),
                'severity' => strtoupper((string) ($ex->severity ?? 'medium')),
                'status' => strtoupper((string) ($ex->status ?: DeliveryException::STATUS_OPEN)),
                'description' => $ex->description,
                'action_taken' => $ex->action_taken,
                'impact_on_eta_hours' => (int) ($ex->impact_on_eta_hours ?? 0),
                'detected_at_utc' => ($ex->detected_at ?? $ex->created_at)?->copy()->setTimezone('UTC')->format('M d, Y H:i') . ' UTC',
            ];
        });
    }

    /**
     * Compute standard map status filter pill counts across active vs >7d archived deliveries.
     *
     * @param  Collection<int, array<string, mixed>>  $mapShipments
     * @return array<string, int>
     */
    public static function computeFilterCounts(Collection $mapShipments): array
    {
        $activeMapShipments = $mapShipments->filter(fn($s) => empty($s['is_history']));
        $historyMapShipments = $mapShipments->filter(fn($s) => !empty($s['is_history']));

        return [
            'all' => $activeMapShipments->count(),
            'in_transit' => $activeMapShipments->filter(fn($s) => in_array($s['status'], ['CREATED', 'BOOKED', 'PICKED_UP', 'IN_TRANSIT', 'OUT_FOR_DELIVERY'], true))->count(),
            'delivered' => $activeMapShipments->filter(fn($s) => in_array($s['status'], ['DELIVERED', 'ARRIVED_AT_DESTINATION', 'DELIVERED_TO_WAREHOUSE'], true))->count(),
            'delayed' => $activeMapShipments->filter(fn($s) => !empty($s['is_delayed']) || !empty($s['has_exception']) || in_array($s['status'], ['DELAYED', 'CRITICAL_EXCEPTION', 'DELIVERY_EXCEPTION', 'CUSTOMS_CLEARANCE', 'AWAITING_CUSTOMER_PICKUP'], true))->count(),
            'history' => $historyMapShipments->count(),
            'total_registered' => $mapShipments->count(),
        ];
    }

    /**
     * Expose centralized Leaflet tile provider config + localized map labels to JS.
     *
     * @return array<string, mixed>
     */
    public static function frontendMapConfig(): array
    {
        $fallbackVectorUrl = 'https://tile.openstreetmap.org/{z}/{x}/{y}.png';
        $fallbackVectorAttribution = '&copy; OpenStreetMap contributors';

        $configuredVectorUrl = (string) config('services.maps.vector_url', '');
        $configuredVectorAttribution = (string) config('services.maps.vector_attribution', '');

        // CARTO basemaps now inject "API KEY REQUIRED" watermarks on unauthenticated hosts (e.g. *.vercel.app)
        $isUnauthenticatedCarto = $configuredVectorUrl === ''
            || (str_contains(strtolower($configuredVectorUrl), 'basemaps.cartocdn.com')
                && !str_contains(strtolower($configuredVectorUrl), 'api_key='));

        $vectorUrl = $isUnauthenticatedCarto ? $fallbackVectorUrl : $configuredVectorUrl;
        $vectorAttribution = $isUnauthenticatedCarto && ($configuredVectorAttribution === '' || str_contains(strtoupper($configuredVectorAttribution), 'CARTO'))
            ? $fallbackVectorAttribution
            : $configuredVectorAttribution;

        return [
            'defaultBasemap' => config('services.maps.default_basemap', 'esri_satellite'),
            'tiles' => [
                'esri_satellite' => config('services.maps.tile_url'),
                'esri_reference' => config('services.maps.reference_url'),
                'google_satellite' => config('services.maps.google_satellite_url'),
                'vector' => $vectorUrl,
                'attribution' => config('services.maps.attribution'),
                'google_attribution' => config('services.maps.google_attribution'),
                'vector_attribution' => $vectorAttribution,
            ],
            'i18n' => [
                'origin' => __('Origin'),
                'destination' => __('Destination'),
                'carrier' => __('Carrier'),
                'cargo' => __('Cargo'),
                'eta' => __('ETA'),
                'mode' => __('Mode'),
                'delivered' => __('Delivered'),
                'exceptionAlert' => __('Exception Alert'),
                'category' => __('Category'),
                'severity' => __('Severity'),
                'impactEta' => __('ETA Impact'),
                'hours' => __('hrs'),
                'mitigation' => __('Mitigation'),
                'detected' => __('Detected'),
                'inspect' => __('Inspect Details'),
                'trackLeg' => __('Leg'),
                'sea' => __('Sea Freight'),
                'air' => __('Air Cargo'),
                'land' => __('Land Transit'),
                'checkpoint' => __('Journey Checkpoint'),
                'status' => __('Status'),
                'location' => __('Location'),
                'timestamp' => __('Time'),
            ],
        ];
    }
}
