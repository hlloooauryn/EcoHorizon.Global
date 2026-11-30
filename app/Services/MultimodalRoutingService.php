<?php

namespace App\Services;

use App\Models\CarbonEmissionFactor;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\ServiceLevel;
use App\Models\Shipment;
use App\Models\TransportLeg;

class MultimodalRoutingService
{
    /**
     * Cache resolved active carriers per mode within a single request cycle.
     *
     * @var array<string, \Illuminate\Support\Collection<int, Carrier>>
     */
    protected static array $carrierCache = [];

    /**
     * Resolve an active carrier name dynamically from the carriers master table.
     */
    public static function resolveActiveCarrier(string $mode, int $slot = 0): string
    {
        if (!isset(self::$carrierCache[$mode])) {
            self::$carrierCache[$mode] = Carrier::where('transport_mode', $mode)
                ->where('is_active', true)
                ->orderBy('id')
                ->get();
        }

        $carriers = self::$carrierCache[$mode];
        if ($carriers->isNotEmpty()) {
            return $carriers[$slot % $carriers->count()]->name;
        }

        return match ($mode) {
            'sea' => 'EcoHorizon Ocean Carrier',
            'air' => 'EcoHorizon Air Cargo',
            default => 'EcoHorizon Overland Fleet',
        };
    }

    /**
     * Find nearest location of a specific type (seaport, airport, warehouse).
     */
    public static function findNearestLocation(float $lat, float $lon, string $type, ?int $excludeId = null): ?Location
    {
        $locations = Location::where('type', $type);
        if ($excludeId) {
            $locations->where('id', '!=', $excludeId);
        }
        $candidates = $locations->get();

        $nearest = null;
        $minDist = PHP_FLOAT_MAX;

        foreach ($candidates as $loc) {
            $d = DistanceCalculationService::calculate($lat, $lon, $loc->latitude, $loc->longitude, 'air');
            if ($d < $minDist) {
                $minDist = $d;
                $nearest = $loc;
            }
        }

        return $nearest;
    }

    /**
     * Plan optimized multimodal legs based on geography, service level, and sustainability strategy.
     */
    public static function planRoute(
        Location $origin,
        Location $destination,
        string $tier = 'sea',
        ?ServiceLevel $serviceLevel = null,
        float $weightTonnes = 1.0
    ): array {
        self::$carrierCache = [];

        $tier = strtolower($tier);
        if (in_array($tier, ['green_eco', 'eco'], true)) {
            $tier = 'sea';
        } elseif (in_array($tier, ['balanced', 'hybrid'], true)) {
            $tier = 'balanced';
        } elseif (in_array($tier, ['express', 'express_air'], true)) {
            $tier = 'air';
        }

        $directDist = DistanceCalculationService::calculate(
            $origin->latitude,
            $origin->longitude,
            $destination->latitude,
            $destination->longitude,
            'air'
        );

        $isSameCountry = ($origin->country === $destination->country);
        $isDomesticOverland = ($isSameCountry && $directDist < 1200) || ($directDist < 350);

        $requiresPickup = $serviceLevel ? (bool) $serviceLevel->requires_pickup : true;
        $requiresDelivery = $serviceLevel ? (bool) $serviceLevel->requires_recipient_delivery : true;
        $isPortToPort = $serviceLevel && $serviceLevel->code === 'PORT_TO_PORT';

        $legs = [];

        if ($isDomesticOverland) {
            $mode = ($tier === 'air' && $directDist > 400 && $origin->type === 'airport' && $destination->type === 'airport') ? 'air' : 'land';
            $carrier = self::resolveActiveCarrier($mode);
            $dist = DistanceCalculationService::calculate($origin->latitude, $origin->longitude, $destination->latitude, $destination->longitude, $mode);

            $legs[] = [
                'sequence_number' => 1,
                'transport_mode' => $mode,
                'origin_location_id' => $origin->id,
                'destination_location_id' => $destination->id,
                'origin' => $origin,
                'destination' => $destination,
                'carrier_name' => $carrier,
                'distance_km' => $dist,
                'label' => $mode === 'air' ? 'Domestic Air Express Freight' : 'Overland Freight Transit',
            ];
        } else {
            if ($tier === 'sea') {
                $originSeaport = ($origin->type === 'seaport') ? $origin : self::findNearestLocation($origin->latitude, $origin->longitude, 'seaport');
                $destSeaport = ($destination->type === 'seaport') ? $destination : self::findNearestLocation($destination->latitude, $destination->longitude, 'seaport', $originSeaport?->id);

                if (!$originSeaport) {
                    $originSeaport = $origin;
                }
                if (!$destSeaport) {
                    $destSeaport = $destination;
                }

                if ($requiresPickup && $origin->id !== $originSeaport->id && !$isPortToPort) {
                    $legs[] = self::buildLegDefinition(
                        count($legs) + 1,
                        'land',
                        $origin,
                        $originSeaport,
                        self::resolveActiveCarrier('land', 0),
                        'First-Mile Port Transfer & Terminal Intake'
                    );
                }

                $legs[] = self::buildLegDefinition(
                    count($legs) + 1,
                    'sea',
                    $originSeaport,
                    $destSeaport,
                    self::resolveActiveCarrier('sea', 1),
                    'Intercontinental Maritime Container Transit'
                );

                if ($requiresDelivery && $destSeaport->id !== $destination->id && !$isPortToPort) {
                    $legs[] = self::buildLegDefinition(
                        count($legs) + 1,
                        'land',
                        $destSeaport,
                        $destination,
                        self::resolveActiveCarrier('land', 0),
                        'Final-Mile Inland Delivery to Consignee Facility'
                    );
                }
            } elseif ($tier === 'air') {
                $originAirport = ($origin->type === 'airport') ? $origin : self::findNearestLocation($origin->latitude, $origin->longitude, 'airport');
                $destAirport = ($destination->type === 'airport') ? $destination : self::findNearestLocation($destination->latitude, $destination->longitude, 'airport', $originAirport?->id);

                if (!$originAirport) {
                    $originAirport = $origin;
                }
                if (!$destAirport) {
                    $destAirport = $destination;
                }

                if ($requiresPickup && $origin->id !== $originAirport->id && !$isPortToPort) {
                    $legs[] = self::buildLegDefinition(
                        count($legs) + 1,
                        'land',
                        $origin,
                        $originAirport,
                        self::resolveActiveCarrier('land', 1),
                        'Express First-Mile Airport Dispatch'
                    );
                }

                $legs[] = self::buildLegDefinition(
                    count($legs) + 1,
                    'air',
                    $originAirport,
                    $destAirport,
                    self::resolveActiveCarrier('air', 1),
                    'Intercontinental Dedicated Air Cargo Flight'
                );

                if ($requiresDelivery && $destAirport->id !== $destination->id && !$isPortToPort) {
                    $legs[] = self::buildLegDefinition(
                        count($legs) + 1,
                        'land',
                        $destAirport,
                        $destination,
                        self::resolveActiveCarrier('land', 0),
                        'Express Final-Mile Delivery to Consignee Yard'
                    );
                }
            } else {
                if ($origin->type === 'airport' && $destination->type === 'airport') {
                    $regionalHub = self::findNearestLocation($origin->latitude, $origin->longitude, 'airport', $origin->id);
                    $destSeaport = self::findNearestLocation($destination->latitude, $destination->longitude, 'seaport');

                    if ($regionalHub && $destSeaport && $directDist > 3000) {
                        $legs[] = self::buildLegDefinition(
                            count($legs) + 1,
                            'air',
                            $origin,
                            $regionalHub,
                            self::resolveActiveCarrier('air', 0),
                            'Regional Air Cargo Feeder Relay'
                        );

                        $regionalSeaport = self::findNearestLocation($regionalHub->latitude, $regionalHub->longitude, 'seaport') ?? $regionalHub;

                        if ($regionalHub->id !== $regionalSeaport->id) {
                            $legs[] = self::buildLegDefinition(
                                count($legs) + 1,
                                'land',
                                $regionalHub,
                                $regionalSeaport,
                                self::resolveActiveCarrier('land', 0),
                                'Regional Air-to-Port Transfer Feeder'
                            );
                        }

                        $legs[] = self::buildLegDefinition(
                            count($legs) + 1,
                            'sea',
                            $regionalSeaport,
                            $destSeaport,
                            self::resolveActiveCarrier('sea', 0),
                            'Main-Haul Express Maritime Transit'
                        );

                        if ($requiresDelivery && $destSeaport->id !== $destination->id && !$isPortToPort) {
                            $legs[] = self::buildLegDefinition(
                                count($legs) + 1,
                                'land',
                                $destSeaport,
                                $destination,
                                self::resolveActiveCarrier('land', 0),
                                'Multimodal Overland Feeder to Destination Terminal'
                            );
                        }
                    }
                }

                if (empty($legs)) {
                    $originSeaport = ($origin->type === 'seaport') ? $origin : self::findNearestLocation($origin->latitude, $origin->longitude, 'seaport');
                    $destSeaport = ($destination->type === 'seaport') ? $destination : self::findNearestLocation($destination->latitude, $destination->longitude, 'seaport', $originSeaport?->id);

                    if (!$originSeaport) {
                        $originSeaport = $origin;
                    }
                    if (!$destSeaport) {
                        $destSeaport = $destination;
                    }

                    if ($requiresPickup && $origin->id !== $originSeaport->id && !$isPortToPort) {
                        $legs[] = self::buildLegDefinition(
                            count($legs) + 1,
                            'land',
                            $origin,
                            $originSeaport,
                            self::resolveActiveCarrier('land', 0),
                            'Balanced Feeder Drayage to Gateway Terminal'
                        );
                    }

                    $legs[] = self::buildLegDefinition(
                        count($legs) + 1,
                        'sea',
                        $originSeaport,
                        $destSeaport,
                        self::resolveActiveCarrier('sea', 2),
                        'Balanced Speed Maritime Corridor Transit'
                    );

                    if ($requiresDelivery && $destSeaport->id !== $destination->id && !$isPortToPort) {
                        $legs[] = self::buildLegDefinition(
                            count($legs) + 1,
                            'land',
                            $destSeaport,
                            $destination,
                            self::resolveActiveCarrier('land', 0),
                            'Final-Mile Inland Transit to Consignee Facility'
                        );
                    }
                }
            }
        }

        // Attach dynamic database carbon emission factors
        $factorsByMode = CarbonEmissionFactor::where('is_default', true)->get()->keyBy('transport_mode');
        $anyFactorsByMode = CarbonEmissionFactor::all()->groupBy('transport_mode');

        $totalEmissions = 0.0;
        $totalDist = 0.0;

        foreach ($legs as &$leg) {
            $mode = $leg['transport_mode'];
            $factor = $factorsByMode->get($mode) ?? $anyFactorsByMode->get($mode)?->first();
            $factorG = $factor ? (float) $factor->factor_g_per_tonne_km : 0.0;

            $leg['factor_id'] = $factor?->id;
            $leg['factor_g'] = $factorG;

            $legCo2e = ($weightTonnes * $leg['distance_km'] * $factorG) / 1000;
            $leg['estimated_co2e_kg'] = round($legCo2e, 2);

            $totalEmissions += $legCo2e;
            $totalDist += $leg['distance_km'];
        }

        return [
            'legs' => $legs,
            'total_distance_km' => round($totalDist, 2),
            'total_estimated_co2e_kg' => round($totalEmissions, 2),
            'leg_count' => count($legs),
        ];
    }

    /**
     * Create optimized TransportLeg models for a newly booked shipment.
     */
    public static function createOptimizedLegs(Shipment $shipment, string $tier = 'sea'): array
    {
        $plan = self::planRoute(
            $shipment->originLocation,
            $shipment->destinationLocation,
            $tier,
            $shipment->serviceLevel,
            (float) $shipment->cargo_weight_tonnes
        );

        $createdLegs = [];

        foreach ($plan['legs'] as $index => $legData) {
            $createdLeg = TransportLeg::create([
                'shipment_id' => $shipment->id,
                'sequence_number' => $index + 1,
                'transport_mode' => $legData['transport_mode'],
                'origin_location_id' => $legData['origin_location_id'],
                'destination_location_id' => $legData['destination_location_id'],
                'carrier_name' => $legData['carrier_name'],
                'transport_reference' => 'L' . ($index + 1) . '-' . strtoupper(substr($shipment->tracking_number, -6)),
                'distance_km' => $legData['distance_km'],
                'distance_source' => 'calculated_haversine',
                'emission_factor_id' => $legData['factor_id'] ?? null,
                'status' => 'PENDING',
            ]);

            $createdLegs[] = $createdLeg;
        }

        CarbonEmissionCalculatorService::recalculateShipmentEmissions($shipment);

        return $createdLegs;
    }

    /**
     * Build a consistent transport leg descriptor array.
     */
    protected static function buildLegDefinition(
        int $sequence,
        string $mode,
        Location $origin,
        Location $destination,
        string $carrier,
        string $label
    ): array {
        $dist = DistanceCalculationService::calculate(
            $origin->latitude,
            $origin->longitude,
            $destination->latitude,
            $destination->longitude,
            $mode
        );

        return [
            'sequence_number' => $sequence,
            'transport_mode' => $mode,
            'origin_location_id' => $origin->id,
            'destination_location_id' => $destination->id,
            'origin' => $origin,
            'destination' => $destination,
            'carrier_name' => $carrier,
            'distance_km' => $dist,
            'label' => $label,
        ];
    }
}
