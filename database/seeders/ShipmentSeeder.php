<?php

namespace Database\Seeders;

use App\Models\CarbonEmissionFactor;
use App\Models\DeliveryException;
use App\Models\Location;
use App\Models\ServiceLevel;
use App\Models\Shipment;
use App\Models\TrackingEvent;
use App\Models\TransportLeg;
use App\Models\User;
use App\Services\CarbonEmissionCalculatorService;
use Illuminate\Database\Seeder;

class ShipmentSeeder extends Seeder
{
    public function run(): void
    {
        $operator = User::where('email', 'operator@ecohorizon.com')->first();

        // Customer accounts
        $custBudi = User::where('email', 'customer@globalcargo.com')->first();
        $custKlaus = User::where('email', 'buyer@bavariaindustries.de')->first();
        $custSamsung = User::where('email', 'apac.logistics@samsung-logistics.com')->first() ?? $custBudi;
        $custTesla = User::where('email', 'freight@tesla-europe.com')->first() ?? $custKlaus;
        $custApple = User::where('email', 'supply-chain@apple-ops.com')->first() ?? $custBudi;
        $custBioPharma = User::where('email', 'distribution@ukbiopharma.com')->first() ?? $custKlaus;
        $custEmirates = User::where('email', 'procurement@emiratesluxury.com')->first() ?? $custBudi;

        // Service Levels
        $b2bLevel = ServiceLevel::where('code', 'B2B')->first();
        $doorToPort = ServiceLevel::where('code', 'DOOR_TO_PORT')->first();
        $portToPort = ServiceLevel::where('code', 'PORT_TO_PORT')->first();

        // Locations
        $locPriok = Location::where('code', 'IDTPP')->firstOrFail();
        $locCikarang = Location::where('code', 'IDCKR')->firstOrFail();
        $locCGK = Location::where('code', 'CGK')->firstOrFail();
        $locSurabaya = Location::where('code', 'IDSUB')->firstOrFail();
        $locSingaporePort = Location::where('code', 'SGSIN')->firstOrFail();
        $locChangiAir = Location::where('code', 'SIN')->firstOrFail();
        $locPortKlang = Location::where('code', 'MYPKG')->firstOrFail();
        $locRotterdam = Location::where('code', 'NLRTM')->firstOrFail();
        $locHamburg = Location::where('code', 'DEHAM')->firstOrFail();
        $locAntwerp = Location::where('code', 'BEANR')->firstOrFail();
        $locShanghai = Location::where('code', 'CNSHA')->firstOrFail();
        $locBusan = Location::where('code', 'KRPUS')->firstOrFail();
        $locSydneyPort = Location::where('code', 'AUSYD')->firstOrFail();
        $locTokyoHaneda = Location::where('code', 'HND')->firstOrFail();
        $locLAX = Location::where('code', 'USLAX')->firstOrFail();
        $locDubaiSouth = Location::where('code', 'AEDXB')->firstOrFail();
        $locJebelAli = Location::where('code', 'AEJEA')->firstOrFail();
        $locOsaka = Location::where('code', 'JPOSA')->firstOrFail();
        $locVancouver = Location::where('code', 'CAVAN')->firstOrFail();

        // Emission Factors
        $seaDefault = CarbonEmissionFactor::where('transport_mode', 'sea')->where('is_default', true)->first();
        $roadDefault = CarbonEmissionFactor::where('transport_mode', 'land')->where('is_default', true)->first();
        $airDefault = CarbonEmissionFactor::where('transport_mode', 'air')->where('is_default', true)->first();

        // =========================================================================
        // 1. IN_TRANSIT (Created 18 days ago): Jakarta (Priok) -> Rotterdam
        // =========================================================================
        $t1 = now()->subDays(18);
        $s1 = Shipment::create([
            'tracking_number' => 'EHG-20261110-JKTRTM',
            'customer_user_id' => $custBudi->id,
            'assigned_operator_id' => $operator->id,
            'service_level_id' => $doorToPort->id,
            'destination_type' => 'seaport_terminal',
            'origin_location_id' => $locPriok->id,
            'destination_location_id' => $locRotterdam->id,
            'sender_business_name' => 'PT Nusantara Global Export',
            'sender_contact_name' => 'Budi Pratama',
            'sender_phone' => '+62 812 3456 7890',
            'sender_email' => 'customer@globalcargo.com',
            'sender_address' => 'Jl. Raya Pelabuhan No. 9, Tanjung Priok, Jakarta Utara',
            'receiver_business_name' => 'EuroPort Logistics Rotterdam B.V.',
            'receiver_contact_name' => 'Hendrik van Dijk',
            'receiver_phone' => '+31 10 252 1010',
            'receiver_email' => 'receiving@europort-rtm.nl',
            'receiver_address' => 'Maasvlakte II Distribution Quay 4, Rotterdam, Netherlands',
            'cargo_description' => 'Precision Automotive Powertrain Assemblies & Valves',
            'cargo_weight_tonnes' => 28.500,
            'cargo_volume_cbm' => 64.000,
            'package_count' => 2,
            'package_type' => '40ft Marine Containers',
            'special_instructions' => '[HANDLING: KEEP_DRY, DO_NOT_STACK] Keep moisture absorbers intact across Suez corridor.',
            'current_status' => 'IN_TRANSIT',
            'eta' => now()->addDays(6)->setHour(10)->setMinute(0),
            'original_eta' => now()->addDays(6)->setHour(10)->setMinute(0),
            'total_distance_km' => 0,
            'total_estimated_co2e_kg' => 0,
            'created_at' => $t1,
            'updated_at' => now()->subHours(5),
        ]);

        $s1l1 = TransportLeg::create([
            'shipment_id' => $s1->id,
            'sequence_number' => 1,
            'transport_mode' => 'sea',
            'origin_location_id' => $locPriok->id,
            'destination_location_id' => $locSingaporePort->id,
            'carrier_name' => 'Ocean Network Express (ONE)',
            'transport_reference' => 'MV Nusantara Feeder Voy 218N',
            'planned_departure' => $t1->copy()->addHours(12),
            'actual_departure' => $t1->copy()->addHours(13),
            'estimated_arrival' => $t1->copy()->addDays(2),
            'actual_arrival' => $t1->copy()->addDays(2)->subHour(),
            'distance_km' => 960.00,
            'emission_factor_id' => $seaDefault?->id,
            'status' => 'COMPLETED',
        ]);

        $s1l2 = TransportLeg::create([
            'shipment_id' => $s1->id,
            'sequence_number' => 2,
            'transport_mode' => 'sea',
            'origin_location_id' => $locSingaporePort->id,
            'destination_location_id' => $locRotterdam->id,
            'carrier_name' => 'Maersk Line Global',
            'transport_reference' => 'MV Maersk Horizon Voy 409W',
            'planned_departure' => $t1->copy()->addDays(3),
            'actual_departure' => $t1->copy()->addDays(3)->addHours(2),
            'estimated_arrival' => now()->addDays(6)->setHour(10)->setMinute(0),
            'distance_km' => 15420.00,
            'emission_factor_id' => $seaDefault?->id,
            'status' => 'IN_TRANSIT',
        ]);

        TrackingEvent::create([
            'shipment_id' => $s1->id,
            'transport_leg_id' => $s1l1->id,
            'event_type' => 'BOOKED',
            'status_after_event' => 'BOOKED',
            'event_time' => $t1,
            'location_name' => $locPriok->name,
            'latitude' => $locPriok->latitude,
            'longitude' => $locPriok->longitude,
            'description' => 'Door-to-Port export manifest confirmed and container berth scheduled.',
            'recorded_by_user_id' => $operator->id,
        ]);
        TrackingEvent::create([
            'shipment_id' => $s1->id,
            'transport_leg_id' => $s1l1->id,
            'event_type' => 'PICKUP',
            'status_after_event' => 'PICKED_UP',
            'event_time' => $t1->copy()->addHours(8),
            'location_name' => $locPriok->name,
            'latitude' => $locPriok->latitude,
            'longitude' => $locPriok->longitude,
            'description' => 'Containers gated in and loaded aboard feeder vessel at Tanjung Priok.',
            'recorded_by_user_id' => $operator->id,
        ]);
        TrackingEvent::create([
            'shipment_id' => $s1->id,
            'transport_leg_id' => $s1l2->id,
            'event_type' => 'ARRIVED_HUB',
            'status_after_event' => 'ARRIVED_AT_TRANSIT_HUB',
            'event_time' => $t1->copy()->addDays(2),
            'location_name' => $locSingaporePort->name,
            'latitude' => $locSingaporePort->latitude,
            'longitude' => $locSingaporePort->longitude,
            'description' => 'Transshipped at PSA Singapore Terminals onto Europe mainline container vessel.',
            'recorded_by_user_id' => $operator->id,
        ]);
        TrackingEvent::create([
            'shipment_id' => $s1->id,
            'transport_leg_id' => $s1l2->id,
            'event_type' => 'DEPARTURE',
            'status_after_event' => 'IN_TRANSIT',
            'event_time' => now()->subHours(5),
            'location_name' => 'Mediterranean Maritime Corridor (Port Said Approach)',
            'latitude' => 31.2653,
            'longitude' => 32.3019,
            'description' => 'Mainline vessel cleared Suez Canal northbound convoy en route to Rotterdam.',
            'recorded_by_user_id' => $operator->id,
        ]);
        CarbonEmissionCalculatorService::recalculateShipmentEmissions($s1);

        // =========================================================================
        // 2. IN_TRANSIT (Created 14 days ago): Tokyo (Haneda) -> Los Angeles
        // =========================================================================
        $t2 = now()->subDays(14);
        $s2 = Shipment::create([
            'tracking_number' => 'EHG-20261114-TYOLAX',
            'customer_user_id' => $custApple->id,
            'assigned_operator_id' => $operator->id,
            'service_level_id' => $doorToPort->id,
            'destination_type' => 'seaport_terminal',
            'origin_location_id' => $locTokyoHaneda->id,
            'destination_location_id' => $locLAX->id,
            'sender_business_name' => 'Nippon Precision Optics K.K.',
            'sender_contact_name' => 'Kenji Sato',
            'sender_phone' => '+81 3 5757 8111',
            'sender_email' => 'logistics@nippon-optics.jp',
            'sender_address' => 'Ota-ku Cargo Precinct 2-Chome, Tokyo, Japan',
            'receiver_business_name' => 'Pacific Coast Tech Fulfillment Inc.',
            'receiver_contact_name' => 'Marcus Sterling',
            'receiver_phone' => '+1 408 996 1010',
            'receiver_email' => 'supply-chain@apple-ops.com',
            'receiver_address' => 'San Pedro Terminal Pier 400, Los Angeles, USA',
            'cargo_description' => 'Optical LiDAR Lenses & Lithography Calibration Units',
            'cargo_weight_tonnes' => 6.400,
            'cargo_volume_cbm' => 18.200,
            'package_count' => 12,
            'package_type' => 'Shock-Damped Air Pallets',
            'special_instructions' => '[HANDLING: FRAGILE, THIS_WAY_UP] Maintain anti-vibration pallet framing.',
            'current_status' => 'IN_TRANSIT',
            'eta' => now()->addDays(2)->setHour(18)->setMinute(0),
            'original_eta' => now()->addDays(2)->setHour(18)->setMinute(0),
            'total_distance_km' => 0,
            'total_estimated_co2e_kg' => 0,
            'created_at' => $t2,
            'updated_at' => now()->subHours(8),
        ]);

        $s2l1 = TransportLeg::create([
            'shipment_id' => $s2->id,
            'sequence_number' => 1,
            'transport_mode' => 'air',
            'origin_location_id' => $locTokyoHaneda->id,
            'destination_location_id' => $locLAX->id,
            'carrier_name' => 'Lufthansa Cargo AG',
            'transport_reference' => 'Trans-Pacific Freighter LH 8920',
            'planned_departure' => $t2->copy()->addDays(1),
            'actual_departure' => $t2->copy()->addDays(1)->addMinutes(20),
            'estimated_arrival' => now()->addDays(2)->setHour(18)->setMinute(0),
            'distance_km' => 8815.00,
            'emission_factor_id' => $airDefault?->id,
            'status' => 'IN_TRANSIT',
        ]);

        TrackingEvent::create([
            'shipment_id' => $s2->id,
            'transport_leg_id' => $s2l1->id,
            'event_type' => 'BOOKED',
            'status_after_event' => 'BOOKED',
            'event_time' => $t2,
            'location_name' => $locTokyoHaneda->name,
            'latitude' => $locTokyoHaneda->latitude,
            'longitude' => $locTokyoHaneda->longitude,
            'description' => 'Priority trans-Pacific air freight allocation reserved at Haneda.',
            'recorded_by_user_id' => $operator->id,
        ]);
        TrackingEvent::create([
            'shipment_id' => $s2->id,
            'transport_leg_id' => $s2l1->id,
            'event_type' => 'DEPARTURE',
            'status_after_event' => 'IN_TRANSIT',
            'event_time' => now()->subHours(8),
            'location_name' => 'North Pacific Airway Track (38.0N, 178.0E)',
            'latitude' => 38.0000,
            'longitude' => 178.0000,
            'description' => 'Cargo freighter cruising eastbound across North Pacific corridor.',
            'recorded_by_user_id' => $operator->id,
        ]);
        CarbonEmissionCalculatorService::recalculateShipmentEmissions($s2);

        // =========================================================================
        // 3. DELAYED + EXCEPTION (Created 12 days ago): Singapore -> Hamburg
        // =========================================================================
        $t3 = now()->subDays(12);
        $s3 = Shipment::create([
            'tracking_number' => 'EHG-20261116-SINHAM',
            'customer_user_id' => $custKlaus->id,
            'assigned_operator_id' => $operator->id,
            'service_level_id' => $portToPort->id,
            'destination_type' => 'seaport_terminal',
            'origin_location_id' => $locSingaporePort->id,
            'destination_location_id' => $locHamburg->id,
            'sender_business_name' => 'Asia-Pacific Renewable Materials Pte Ltd',
            'sender_contact_name' => 'Wei Ming Tan',
            'sender_phone' => '+65 6274 7111',
            'sender_email' => 'dispatch@aprm-sg.com',
            'sender_address' => '7B Keppel Road, Tanjong Pagar Complex, Singapore',
            'receiver_business_name' => 'Bavaria Automotive GmbH',
            'receiver_contact_name' => 'Klaus Schneider',
            'receiver_phone' => '+49 89 2345 6789',
            'receiver_email' => 'buyer@bavariaindustries.de',
            'receiver_address' => 'Container Terminal Burchardkai, Hamburg, Germany',
            'cargo_description' => 'High-Density Battery Thermal Management Modules',
            'cargo_weight_tonnes' => 42.000,
            'cargo_volume_cbm' => 112.000,
            'package_count' => 3,
            'package_type' => '40ft High Cube Containers',
            'special_instructions' => 'Port-to-Port marine freight. Heavy storm advisory active.',
            'current_status' => 'DELAYED',
            'eta' => now()->addDays(7)->setHour(12)->setMinute(0),
            'original_eta' => now()->addDays(5)->setHour(12)->setMinute(0),
            'total_distance_km' => 0,
            'total_estimated_co2e_kg' => 0,
            'created_at' => $t3,
            'updated_at' => now()->subHours(4),
        ]);

        $s3l1 = TransportLeg::create([
            'shipment_id' => $s3->id,
            'sequence_number' => 1,
            'transport_mode' => 'sea',
            'origin_location_id' => $locSingaporePort->id,
            'destination_location_id' => $locHamburg->id,
            'carrier_name' => 'COSCO Shipping Lines',
            'transport_reference' => 'MV Baltic Venture Voy 711W',
            'planned_departure' => $t3->copy()->addHours(18),
            'actual_departure' => $t3->copy()->addDays(1),
            'estimated_arrival' => now()->addDays(7)->setHour(12)->setMinute(0),
            'distance_km' => 16240.00,
            'emission_factor_id' => $seaDefault?->id,
            'status' => 'IN_TRANSIT',
        ]);

        DeliveryException::create([
            'shipment_id' => $s3->id,
            'transport_leg_id' => $s3l1->id,
            'category' => DeliveryException::TYPE_WEATHER_DELAY,
            'status' => DeliveryException::STATUS_OPEN,
            'severity' => 'high',
            'detected_at' => now()->subHours(10),
            'description' => 'Adverse Weather Disruption: North Atlantic gale winds and high swell forcing speed reduction near Bay of Biscay.',
            'action_taken' => 'Vessel diverted 35nm south for storm avoidance and adjusted Hamburg berth window.',
            'assigned_operator_id' => $operator->id,
            'is_resolved' => false,
            'impact_on_eta_hours' => 48,
            'is_customer_visible' => true,
        ]);

        TrackingEvent::create([
            'shipment_id' => $s3->id,
            'transport_leg_id' => $s3l1->id,
            'event_type' => 'BOOKED',
            'status_after_event' => 'BOOKED',
            'event_time' => $t3,
            'location_name' => $locSingaporePort->name,
            'latitude' => $locSingaporePort->latitude,
            'longitude' => $locSingaporePort->longitude,
            'description' => 'Container allocation confirmed on Singapore–Hamburg mainline service.',
            'recorded_by_user_id' => $operator->id,
        ]);
        TrackingEvent::create([
            'shipment_id' => $s3->id,
            'transport_leg_id' => $s3l1->id,
            'event_type' => 'EXCEPTION_OCCURRED',
            'status_after_event' => 'DELAYED',
            'event_time' => now()->subHours(4),
            'location_name' => 'Bay of Biscay Offshore Lane',
            'latitude' => 46.2000,
            'longitude' => -5.4000,
            'description' => 'Precautionary speed reduction due to North Atlantic weather advisory (+48h ETA impact).',
            'recorded_by_user_id' => $operator->id,
        ]);
        CarbonEmissionCalculatorService::recalculateShipmentEmissions($s3);

        // =========================================================================
        // 4. DELIVERED (Created 9 days ago): Busan -> Sydney
        // =========================================================================
        $t4 = now()->subDays(9);
        $s4 = Shipment::create([
            'tracking_number' => 'EHG-20261119-PUSSYD',
            'customer_user_id' => $custSamsung->id,
            'assigned_operator_id' => $operator->id,
            'service_level_id' => $portToPort->id,
            'destination_type' => 'seaport_terminal',
            'origin_location_id' => $locBusan->id,
            'destination_location_id' => $locSydneyPort->id,
            'sender_business_name' => 'Samsung High-Tech Logistics',
            'sender_contact_name' => 'Min-jun Kim',
            'sender_phone' => '+82 2 2255 0114',
            'sender_email' => 'apac.logistics@samsung-logistics.com',
            'sender_address' => 'Busan New Port South Terminal, Gangseo-gu, South Korea',
            'receiver_business_name' => 'Oceania Grid Storage Pty Ltd',
            'receiver_contact_name' => 'Liam Gallagher',
            'receiver_phone' => '+61 2 9296 4999',
            'receiver_email' => 'receiving@oceaniagrid.com.au',
            'receiver_address' => 'Port Botany Brotherson Dock, Sydney NSW, Australia',
            'cargo_description' => 'Industrial Energy Storage Inverters & Switchgear',
            'cargo_weight_tonnes' => 19.200,
            'cargo_volume_cbm' => 44.000,
            'package_count' => 24,
            'package_type' => 'Reinforced Export Crates',
            'current_status' => 'DELIVERED',
            'eta' => now()->subDays(2),
            'original_eta' => now()->subDays(2),
            'actual_delivery_date' => now()->subDays(2)->addHours(1),
            'proof_of_delivery_receiver_name' => 'Liam Gallagher (Port Botany Wharf Supervisor)',
            'proof_of_delivery_notes' => 'Discharged at Brotherson Dock Quay 3. Customs cleared & consignee gate-out signed (#GRN-44102).',
            'proof_of_delivery_at' => now()->subDays(2)->addHours(1),
            'total_distance_km' => 0,
            'total_estimated_co2e_kg' => 0,
            'created_at' => $t4,
            'updated_at' => now()->subDays(2)->addHours(1),
        ]);

        $s4l1 = TransportLeg::create([
            'shipment_id' => $s4->id,
            'sequence_number' => 1,
            'transport_mode' => 'sea',
            'origin_location_id' => $locBusan->id,
            'destination_location_id' => $locSydneyPort->id,
            'carrier_name' => 'Ocean Network Express (ONE)',
            'transport_reference' => 'MV Tasman Star Voy 108S',
            'planned_departure' => $t4->copy()->addHours(10),
            'actual_departure' => $t4->copy()->addHours(10),
            'estimated_arrival' => now()->subDays(2),
            'actual_arrival' => now()->subDays(2)->addHours(1),
            'distance_km' => 8310.00,
            'emission_factor_id' => $seaDefault?->id,
            'status' => 'COMPLETED',
        ]);

        TrackingEvent::create([
            'shipment_id' => $s4->id,
            'transport_leg_id' => $s4l1->id,
            'event_type' => 'BOOKED',
            'status_after_event' => 'BOOKED',
            'event_time' => $t4,
            'location_name' => $locBusan->name,
            'latitude' => $locBusan->latitude,
            'longitude' => $locBusan->longitude,
            'description' => 'Export container booked at Busan New Port Terminal.',
            'recorded_by_user_id' => $operator->id,
        ]);
        TrackingEvent::create([
            'shipment_id' => $s4->id,
            'transport_leg_id' => $s4l1->id,
            'event_type' => 'DELIVERY_CONFIRMATION',
            'status_after_event' => 'DELIVERED',
            'event_time' => now()->subDays(2)->addHours(1),
            'location_name' => $locSydneyPort->name,
            'latitude' => $locSydneyPort->latitude,
            'longitude' => $locSydneyPort->longitude,
            'description' => 'Final handover completed and signed by Port Botany receiving officer.',
            'proof_notes' => 'POD verified #GRN-44102',
            'recorded_by_user_id' => $operator->id,
        ]);
        CarbonEmissionCalculatorService::recalculateShipmentEmissions($s4);

        // =========================================================================
        // 5. DELIVERED (Created 7 days ago): Surabaya -> Dubai South DC
        // =========================================================================
        $t5 = now()->subDays(7);
        $s5 = Shipment::create([
            'tracking_number' => 'EHG-20261121-SUBDXB',
            'customer_user_id' => $custEmirates->id,
            'assigned_operator_id' => $operator->id,
            'service_level_id' => $b2bLevel->id,
            'destination_type' => 'business_warehouse',
            'origin_location_id' => $locSurabaya->id,
            'destination_location_id' => $locDubaiSouth->id,
            'sender_business_name' => 'PT Nusantara Artisan Craft Export',
            'sender_contact_name' => 'Hendra Gunawan',
            'sender_phone' => '+62 813 4455 6677',
            'sender_email' => 'export@artisan-surabaya.co.id',
            'sender_address' => 'SIER Rungkut Industri IV No. 22, Surabaya',
            'receiver_business_name' => 'Emirates Luxury Goods Ltd',
            'receiver_contact_name' => 'Tariq Mansoor',
            'receiver_phone' => '+971 4 814 1111',
            'receiver_email' => 'procurement@emiratesluxury.com',
            'receiver_address' => 'Dubai South Logistics City DC Phase 1, Dubai, UAE',
            'cargo_description' => 'Handcrafted Hospitality Timber Fixtures & Acoustic Panels',
            'cargo_weight_tonnes' => 15.800,
            'cargo_volume_cbm' => 38.000,
            'package_count' => 40,
            'package_type' => 'ISPM-15 Fumigated Pallets',
            'current_status' => 'DELIVERED',
            'eta' => now()->subDay(),
            'original_eta' => now()->subDay(),
            'actual_delivery_date' => now()->subHours(22),
            'proof_of_delivery_receiver_name' => 'Tariq Mansoor (Dubai South Warehouse Lead)',
            'proof_of_delivery_notes' => 'Received intact at Dubai South DC Gate B. Moisture reading nominal.',
            'proof_of_delivery_at' => now()->subHours(22),
            'total_distance_km' => 0,
            'total_estimated_co2e_kg' => 0,
            'created_at' => $t5,
            'updated_at' => now()->subHours(22),
        ]);

        $s5l1 = TransportLeg::create([
            'shipment_id' => $s5->id,
            'sequence_number' => 1,
            'transport_mode' => 'sea',
            'origin_location_id' => $locSurabaya->id,
            'destination_location_id' => $locJebelAli->id,
            'carrier_name' => 'Maersk Line Global',
            'transport_reference' => 'MV Arabian Crescent Voy 305W',
            'planned_departure' => $t5->copy()->addHours(12),
            'actual_departure' => $t5->copy()->addHours(14),
            'estimated_arrival' => now()->subDays(2),
            'actual_arrival' => now()->subDays(2)->addHours(2),
            'distance_km' => 7450.00,
            'emission_factor_id' => $seaDefault?->id,
            'status' => 'COMPLETED',
        ]);
        $s5l2 = TransportLeg::create([
            'shipment_id' => $s5->id,
            'sequence_number' => 2,
            'transport_mode' => 'land',
            'origin_location_id' => $locJebelAli->id,
            'destination_location_id' => $locDubaiSouth->id,
            'carrier_name' => 'Aramex Freight Heavy Fleet',
            'transport_reference' => 'Flatbed DXB-4821',
            'planned_departure' => now()->subDay()->subHours(4),
            'actual_departure' => now()->subDay()->subHours(3),
            'estimated_arrival' => now()->subDay(),
            'actual_arrival' => now()->subHours(22),
            'distance_km' => 34.00,
            'emission_factor_id' => $roadDefault?->id,
            'status' => 'COMPLETED',
        ]);

        TrackingEvent::create([
            'shipment_id' => $s5->id,
            'transport_leg_id' => $s5l1->id,
            'event_type' => 'BOOKED',
            'status_after_event' => 'BOOKED',
            'event_time' => $t5,
            'location_name' => $locSurabaya->name,
            'latitude' => $locSurabaya->latitude,
            'longitude' => $locSurabaya->longitude,
            'description' => 'B2B warehouse consignment booked for Middle East delivery corridor.',
            'recorded_by_user_id' => $operator->id,
        ]);
        TrackingEvent::create([
            'shipment_id' => $s5->id,
            'transport_leg_id' => $s5l2->id,
            'event_type' => 'DELIVERY_CONFIRMATION',
            'status_after_event' => 'DELIVERED',
            'event_time' => now()->subHours(22),
            'location_name' => $locDubaiSouth->name,
            'latitude' => $locDubaiSouth->latitude,
            'longitude' => $locDubaiSouth->longitude,
            'description' => 'Completed inland drayage and delivered to Dubai South Logistics City DC.',
            'proof_notes' => 'Signed by Tariq Mansoor #DXB-8832',
            'recorded_by_user_id' => $operator->id,
        ]);
        CarbonEmissionCalculatorService::recalculateShipmentEmissions($s5);

        // =========================================================================
        // 6. CUSTOMS_CLEARANCE + CUSTOMS_HOLD EXCEPTION (Created 5 days ago): Shanghai -> Antwerp
        // =========================================================================
        $t6 = now()->subDays(5);
        $s6 = Shipment::create([
            'tracking_number' => 'EHG-20261123-SHAANR',
            'customer_user_id' => $custTesla->id,
            'assigned_operator_id' => $operator->id,
            'service_level_id' => $portToPort->id,
            'destination_type' => 'seaport_terminal',
            'origin_location_id' => $locShanghai->id,
            'destination_location_id' => $locAntwerp->id,
            'sender_business_name' => 'Shanghai Megapack Cell Manufacturing Co.',
            'sender_contact_name' => 'Lin Wei',
            'sender_phone' => '+86 21 6535 7666',
            'sender_email' => 'export@shanghai-cells.cn',
            'sender_address' => 'Yangshan Deepwater Port Terminal, Shanghai, China',
            'receiver_business_name' => 'Tesla Motors Gigafactory Berlin',
            'receiver_contact_name' => 'Elena Richter',
            'receiver_phone' => '+49 30 5566 7788',
            'receiver_email' => 'freight@tesla-europe.com',
            'receiver_address' => 'Port of Antwerp Deurganckdock Yard, Antwerp, Belgium',
            'cargo_description' => 'Lithium Iron Phosphate (LFP) Industrial Cell Modules',
            'cargo_weight_tonnes' => 54.000,
            'cargo_volume_cbm' => 136.000,
            'package_count' => 4,
            'package_type' => '40ft Temperature-Regulated Reefers',
            'special_instructions' => '[HANDLING: KEEP_DRY, TEMPERATURE_CONTROLLED] EU Battery Passport verification required at customs.',
            'current_status' => 'CUSTOMS_CLEARANCE',
            'eta' => now()->addDays(2)->setHour(9)->setMinute(0),
            'original_eta' => now()->addDay()->setHour(9)->setMinute(0),
            'total_distance_km' => 0,
            'total_estimated_co2e_kg' => 0,
            'created_at' => $t6,
            'updated_at' => now()->subHours(3),
        ]);

        $s6l1 = TransportLeg::create([
            'shipment_id' => $s6->id,
            'sequence_number' => 1,
            'transport_mode' => 'sea',
            'origin_location_id' => $locShanghai->id,
            'destination_location_id' => $locAntwerp->id,
            'carrier_name' => 'COSCO Shipping Lines',
            'transport_reference' => 'MV Antwerp Express Voy 842W',
            'planned_departure' => $t6->copy()->addHours(12),
            'actual_departure' => $t6->copy()->addHours(12),
            'estimated_arrival' => now()->addDays(2)->setHour(9)->setMinute(0),
            'distance_km' => 19680.00,
            'emission_factor_id' => $seaDefault?->id,
            'status' => 'IN_TRANSIT',
        ]);

        DeliveryException::create([
            'shipment_id' => $s6->id,
            'transport_leg_id' => $s6l1->id,
            'category' => DeliveryException::TYPE_CUSTOMS_HOLD,
            'status' => DeliveryException::STATUS_OPEN,
            'severity' => 'medium',
            'detected_at' => now()->subHours(3),
            'description' => 'Belgian Customs inspection queued at Deurganckdock for EU CBAM & Battery Passport HS 8507.60 verification.',
            'action_taken' => 'Broker submitted supplementary commercial invoice and UN38.3 compliance certificate.',
            'assigned_operator_id' => $operator->id,
            'is_resolved' => false,
            'impact_on_eta_hours' => 24,
            'is_customer_visible' => true,
        ]);

        TrackingEvent::create([
            'shipment_id' => $s6->id,
            'transport_leg_id' => $s6l1->id,
            'event_type' => 'BOOKED',
            'status_after_event' => 'BOOKED',
            'event_time' => $t6,
            'location_name' => $locShanghai->name,
            'latitude' => $locShanghai->latitude,
            'longitude' => $locShanghai->longitude,
            'description' => 'Reefer allocation confirmed at Shanghai Yangshan Terminal.',
            'recorded_by_user_id' => $operator->id,
        ]);
        TrackingEvent::create([
            'shipment_id' => $s6->id,
            'transport_leg_id' => $s6l1->id,
            'event_type' => 'CUSTOMS_INSPECTION',
            'status_after_event' => 'CUSTOMS_CLEARANCE',
            'event_time' => now()->subHours(3),
            'location_name' => $locAntwerp->name,
            'latitude' => $locAntwerp->latitude,
            'longitude' => $locAntwerp->longitude,
            'description' => 'Consignment placed in Belgian Customs secondary documentary clearance queue.',
            'recorded_by_user_id' => $operator->id,
        ]);
        CarbonEmissionCalculatorService::recalculateShipmentEmissions($s6);

        // =========================================================================
        // 7. DELIVERED (Created 4 days ago): Cikarang -> Port Klang
        // =========================================================================
        $t7 = now()->subDays(4);
        $s7 = Shipment::create([
            'tracking_number' => 'EHG-20261124-CKRPKG',
            'customer_user_id' => $custBudi->id,
            'assigned_operator_id' => $operator->id,
            'service_level_id' => $doorToPort->id,
            'destination_type' => 'seaport_terminal',
            'origin_location_id' => $locCikarang->id,
            'destination_location_id' => $locPortKlang->id,
            'sender_business_name' => 'PT Nusantara Global Export',
            'sender_contact_name' => 'Budi Pratama',
            'sender_phone' => '+62 812 3456 7890',
            'sender_email' => 'customer@globalcargo.com',
            'sender_address' => 'Kawasan Industri GIIC Blok AA No. 5, Cikarang',
            'receiver_business_name' => 'Selangor Industrial Supply Sdn Bhd',
            'receiver_contact_name' => 'Ahmad Razak',
            'receiver_phone' => '+60 3 3169 5888',
            'receiver_email' => 'receiving@selangorsupply.my',
            'receiver_address' => 'Pulau Indah Westports Terminal, Port Klang, Malaysia',
            'cargo_description' => 'CNC Machined Aluminum Heat Exchanger Cores',
            'cargo_weight_tonnes' => 11.200,
            'cargo_volume_cbm' => 22.500,
            'package_count' => 18,
            'package_type' => 'Steel-Strapped Wooden Skids',
            'current_status' => 'DELIVERED',
            'eta' => now()->subHours(14),
            'original_eta' => now()->subHours(14),
            'actual_delivery_date' => now()->subHours(14),
            'proof_of_delivery_receiver_name' => 'Ahmad Razak (Westports Gate Officer)',
            'proof_of_delivery_notes' => 'Released at Port Klang Westports Terminal Gate 2 with ASEAN Form D clearance.',
            'proof_of_delivery_at' => now()->subHours(14),
            'total_distance_km' => 0,
            'total_estimated_co2e_kg' => 0,
            'created_at' => $t7,
            'updated_at' => now()->subHours(14),
        ]);

        $s7l1 = TransportLeg::create([
            'shipment_id' => $s7->id,
            'sequence_number' => 1,
            'transport_mode' => 'land',
            'origin_location_id' => $locCikarang->id,
            'destination_location_id' => $locPriok->id,
            'carrier_name' => 'Swift Transportation Intermodal',
            'transport_reference' => 'Truck B 9421 EHG',
            'planned_departure' => $t7->copy()->addHours(4),
            'actual_departure' => $t7->copy()->addHours(4),
            'estimated_arrival' => $t7->copy()->addHours(7),
            'actual_arrival' => $t7->copy()->addHours(7),
            'distance_km' => 56.00,
            'emission_factor_id' => $roadDefault?->id,
            'status' => 'COMPLETED',
        ]);
        $s7l2 = TransportLeg::create([
            'shipment_id' => $s7->id,
            'sequence_number' => 2,
            'transport_mode' => 'sea',
            'origin_location_id' => $locPriok->id,
            'destination_location_id' => $locPortKlang->id,
            'carrier_name' => 'Ocean Network Express (ONE)',
            'transport_reference' => 'MV Malacca Strait Voy 119N',
            'planned_departure' => $t7->copy()->addHours(14),
            'actual_departure' => $t7->copy()->addHours(15),
            'estimated_arrival' => now()->subHours(14),
            'actual_arrival' => now()->subHours(14),
            'distance_km' => 1185.00,
            'emission_factor_id' => $seaDefault?->id,
            'status' => 'COMPLETED',
        ]);

        TrackingEvent::create([
            'shipment_id' => $s7->id,
            'transport_leg_id' => $s7l1->id,
            'event_type' => 'BOOKED',
            'status_after_event' => 'BOOKED',
            'event_time' => $t7,
            'location_name' => $locCikarang->name,
            'latitude' => $locCikarang->latitude,
            'longitude' => $locCikarang->longitude,
            'description' => 'Regional ASEAN consignment booked from Cikarang to Port Klang.',
            'recorded_by_user_id' => $operator->id,
        ]);
        TrackingEvent::create([
            'shipment_id' => $s7->id,
            'transport_leg_id' => $s7l2->id,
            'event_type' => 'DELIVERY_CONFIRMATION',
            'status_after_event' => 'DELIVERED',
            'event_time' => now()->subHours(14),
            'location_name' => $locPortKlang->name,
            'latitude' => $locPortKlang->latitude,
            'longitude' => $locPortKlang->longitude,
            'description' => 'Final terminal handover verified at Westports Port Klang.',
            'proof_notes' => 'Signed Form D & POD #MY-7729',
            'recorded_by_user_id' => $operator->id,
        ]);
        CarbonEmissionCalculatorService::recalculateShipmentEmissions($s7);

        // =========================================================================
        // 8. IN_TRANSIT (Created 3 days ago): Osaka -> Vancouver (Antimeridian Ocean Lane)
        // =========================================================================
        $t8 = now()->subDays(3);
        $s8 = Shipment::create([
            'tracking_number' => 'EHG-20261125-OSAVAN',
            'customer_user_id' => $custBioPharma->id,
            'assigned_operator_id' => $operator->id,
            'service_level_id' => $portToPort->id,
            'destination_type' => 'seaport_terminal',
            'origin_location_id' => $locOsaka->id,
            'destination_location_id' => $locVancouver->id,
            'sender_business_name' => 'Kansai Medical Cryo Systems Ltd.',
            'sender_contact_name' => 'Haruto Yamada',
            'sender_phone' => '+81 6 6615 7211',
            'sender_email' => 'export@kansai-cryo.jp',
            'sender_address' => 'Yumeshima Container Terminal, Osaka, Japan',
            'receiver_business_name' => 'UK BioPharma Global Distribution (North America Hub)',
            'receiver_contact_name' => 'Arthur Pendelton',
            'receiver_phone' => '+44 20 7946 0912',
            'receiver_email' => 'distribution@ukbiopharma.com',
            'receiver_address' => 'Deltaport Terminal, Delta / Vancouver, Canada',
            'cargo_description' => 'Cryogenic Biologics Cold-Chain Storage Chambers',
            'cargo_weight_tonnes' => 21.400,
            'cargo_volume_cbm' => 58.000,
            'package_count' => 2,
            'package_type' => '40ft Active Cold-Chain Containers',
            'special_instructions' => '[HANDLING: TEMPERATURE_CONTROLLED] Maintain chamber telemetry at 2C - 8C.',
            'current_status' => 'IN_TRANSIT',
            'eta' => now()->addDays(9)->setHour(15)->setMinute(0),
            'original_eta' => now()->addDays(9)->setHour(15)->setMinute(0),
            'total_distance_km' => 0,
            'total_estimated_co2e_kg' => 0,
            'created_at' => $t8,
            'updated_at' => now()->subHours(7),
        ]);

        $s8l1 = TransportLeg::create([
            'shipment_id' => $s8->id,
            'sequence_number' => 1,
            'transport_mode' => 'sea',
            'origin_location_id' => $locOsaka->id,
            'destination_location_id' => $locVancouver->id,
            'carrier_name' => 'Ocean Network Express (ONE)',
            'transport_reference' => 'MV Pacific Emerald Voy 604E',
            'planned_departure' => $t8->copy()->addHours(10),
            'actual_departure' => $t8->copy()->addHours(11),
            'estimated_arrival' => now()->addDays(9)->setHour(15)->setMinute(0),
            'distance_km' => 7920.00,
            'emission_factor_id' => $seaDefault?->id,
            'status' => 'IN_TRANSIT',
        ]);

        TrackingEvent::create([
            'shipment_id' => $s8->id,
            'transport_leg_id' => $s8l1->id,
            'event_type' => 'BOOKED',
            'status_after_event' => 'BOOKED',
            'event_time' => $t8,
            'location_name' => $locOsaka->name,
            'latitude' => $locOsaka->latitude,
            'longitude' => $locOsaka->longitude,
            'description' => 'Active cold-chain reefer berth confirmed at Port of Osaka.',
            'recorded_by_user_id' => $operator->id,
        ]);
        TrackingEvent::create([
            'shipment_id' => $s8->id,
            'transport_leg_id' => $s8l1->id,
            'event_type' => 'DEPARTURE',
            'status_after_event' => 'IN_TRANSIT',
            'event_time' => now()->subHours(7),
            'location_name' => 'Mid-Pacific International Date Line Crossing',
            'latitude' => 42.5000,
            'longitude' => -176.2000,
            'description' => 'Vessel crossing North Pacific Great Circle track eastbound to Vancouver Deltaport.',
            'recorded_by_user_id' => $operator->id,
        ]);
        CarbonEmissionCalculatorService::recalculateShipmentEmissions($s8);

        // =========================================================================
        // 9. BOOKED (Created 1 day ago): Jakarta (Soekarno-Hatta) -> Singapore Changi
        // =========================================================================
        $t9 = now()->subDay();
        $s9 = Shipment::create([
            'tracking_number' => 'EHG-20261127-JKTSIN',
            'customer_user_id' => $custBudi->id,
            'assigned_operator_id' => $operator->id,
            'service_level_id' => $b2bLevel->id,
            'destination_type' => 'airport_terminal',
            'origin_location_id' => $locCGK->id,
            'destination_location_id' => $locChangiAir->id,
            'sender_business_name' => 'PT Nusantara Global Export',
            'sender_contact_name' => 'Budi Pratama',
            'sender_phone' => '+62 812 3456 7890',
            'sender_email' => 'customer@globalcargo.com',
            'sender_address' => 'Cargo Village, Bandara Soekarno-Hatta, Tangerang',
            'receiver_business_name' => 'Marina BioMed Distribution Pte Ltd',
            'receiver_contact_name' => 'Chloe Tan',
            'receiver_phone' => '+65 6542 5555',
            'receiver_email' => 'intake@marinabiomed.sg',
            'receiver_address' => 'Changi Airfreight Centre Megaplex 1, Singapore',
            'cargo_description' => 'Diagnostic Laboratory Analyzers & Sterile Reagents',
            'cargo_weight_tonnes' => 2.150,
            'cargo_volume_cbm' => 6.800,
            'package_count' => 8,
            'package_type' => 'Insulated ULD Air Containers',
            'special_instructions' => '[HANDLING: FRAGILE, TEMPERATURE_CONTROLLED] Express priority flight slot.',
            'current_status' => 'BOOKED',
            'eta' => now()->addDays(2)->setHour(11)->setMinute(0),
            'original_eta' => now()->addDays(2)->setHour(11)->setMinute(0),
            'total_distance_km' => 0,
            'total_estimated_co2e_kg' => 0,
            'created_at' => $t9,
            'updated_at' => $t9->copy()->addHours(2),
        ]);

        $s9l1 = TransportLeg::create([
            'shipment_id' => $s9->id,
            'sequence_number' => 1,
            'transport_mode' => 'air',
            'origin_location_id' => $locCGK->id,
            'destination_location_id' => $locChangiAir->id,
            'carrier_name' => 'Garuda Indonesia Cargo',
            'transport_reference' => 'Flight GA 8240 Freighter',
            'planned_departure' => now()->addHours(14),
            'estimated_arrival' => now()->addDays(2)->setHour(11)->setMinute(0),
            'distance_km' => 896.00,
            'emission_factor_id' => $airDefault?->id,
            'status' => 'PENDING',
        ]);

        TrackingEvent::create([
            'shipment_id' => $s9->id,
            'transport_leg_id' => $s9l1->id,
            'event_type' => 'BOOKED',
            'status_after_event' => 'BOOKED',
            'event_time' => $t9,
            'location_name' => $locCGK->name,
            'latitude' => $locCGK->latitude,
            'longitude' => $locCGK->longitude,
            'description' => 'Air cargo waybill confirmed and awaiting origin warehouse pickup.',
            'recorded_by_user_id' => $operator->id,
        ]);
        CarbonEmissionCalculatorService::recalculateShipmentEmissions($s9);
    }
}
