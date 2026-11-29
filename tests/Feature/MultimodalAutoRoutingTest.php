<?php

namespace Tests\Feature;

use App\Models\Location;
use App\Models\ServiceLevel;
use App\Models\Shipment;
use App\Models\User;
use Database\Seeders\CarbonEmissionFactorSeeder;
use Database\Seeders\LocationSeeder;
use Database\Seeders\ServiceLevelSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MultimodalAutoRoutingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([
            UserSeeder::class,
            ServiceLevelSeeder::class,
            LocationSeeder::class,
            CarbonEmissionFactorSeeder::class,
        ]);
    }

    public function test_creates_intercontinental_green_eco_multimodal_legs_under_b2b_service_level()
    {
        $operator = User::where('role', 'operator')->first();
        $origin = Location::where('code', 'CGK')->first(); // Airport in Jakarta/Tangerang
        $dest = Location::where('code', 'AMS')->first(); // Airport in Amsterdam
        $b2b = ServiceLevel::where('code', 'B2B')->first();

        $response = $this->actingAs($operator)->post(route('shipments.store'), [
            'shipping_tier' => 'sea',
            'service_level_id' => $b2b->id,
            'destination_type' => 'business_warehouse',
            'origin_location_id' => $origin->id,
            'destination_location_id' => $dest->id,
            'sender_business_name' => 'PT Nusantara Global Export',
            'sender_contact_name' => 'Budi Pratama',
            'sender_phone' => '+62 812 3456 7890',
            'sender_address' => 'Kawasan Industri Cikarang, Indonesia',
            'receiver_business_name' => 'Amsterdam Central Logistics B.V.',
            'receiver_contact_name' => 'Jan de Boer',
            'receiver_phone' => '+31 20 123 4567',
            'receiver_address' => 'Schiphol Boulevard 120, Amsterdam',
            'cargo_description' => 'Precision Electronic Components',
            'cargo_weight_tonnes' => 14.5,
            'cargo_volume_cbm' => 32.0,
            'package_count' => 20,
            'package_type' => 'Standard Pallets',
            'initial_leg_mode' => 'sea',
            'initial_carrier_name' => 'Maersk Line Global',
        ]);

        $response->assertSessionHasNoErrors();
        $shipment = Shipment::latest('id')->first();
        $this->assertNotNull($shipment);

        // Under B2B from Jakarta airport to Amsterdam airport with Green Eco (sea):
        // Expect 3 legs: Land (drayage to seaport) -> Sea (intercontinental) -> Land (delivery from seaport to airport/yard)
        $legs = $shipment->transportLegs()->orderBy('sequence_number')->get();
        $this->assertGreaterThanOrEqual(2, $legs->count());

        $hasSea = $legs->contains(fn($leg) => $leg->transport_mode === 'sea');
        $hasLand = $legs->contains(fn($leg) => $leg->transport_mode === 'land');
        $this->assertTrue($hasSea, 'Expected at least one maritime leg for Green Eco intercontinental corridor.');
        $this->assertTrue($hasLand, 'Expected land drayage/delivery leg for B2B door-to-door service.');

        // Total distance and emissions must be positive
        $this->assertGreaterThan(5000, $shipment->total_distance_km);
        $this->assertGreaterThan(100, $shipment->total_estimated_co2e_kg);
    }

    public function test_creates_intercontinental_balanced_relay_legs()
    {
        $operator = User::where('role', 'operator')->first();
        $origin = Location::where('code', 'CGK')->first();
        $dest = Location::where('code', 'AMS')->first();
        $b2b = ServiceLevel::where('code', 'B2B')->first();

        $response = $this->actingAs($operator)->post(route('shipments.store'), [
            'shipping_tier' => 'balanced',
            'service_level_id' => $b2b->id,
            'destination_type' => 'business_warehouse',
            'origin_location_id' => $origin->id,
            'destination_location_id' => $dest->id,
            'sender_business_name' => 'PT Nusantara Global Export',
            'sender_contact_name' => 'Budi Pratama',
            'sender_phone' => '+62 812 3456 7890',
            'sender_address' => 'Kawasan Industri Cikarang, Indonesia',
            'receiver_business_name' => 'Amsterdam Central Logistics B.V.',
            'receiver_contact_name' => 'Jan de Boer',
            'receiver_phone' => '+31 20 123 4567',
            'receiver_address' => 'Schiphol Boulevard 120, Amsterdam',
            'cargo_description' => 'Hybrid Multimodal Consignment',
            'cargo_weight_tonnes' => 10.0,
            'package_count' => 15,
            'package_type' => 'Standard Pallets',
            'initial_leg_mode' => 'land',
            'initial_carrier_name' => 'Nusantara Heavy Freight',
        ]);

        $response->assertSessionHasNoErrors();
        $shipment = Shipment::latest('id')->first();
        $this->assertNotNull($shipment);

        $legs = $shipment->transportLegs()->orderBy('sequence_number')->get();
        // Balanced route should generate sequential multimodal legs
        $this->assertGreaterThanOrEqual(2, $legs->count());
        $modes = $legs->pluck('transport_mode')->unique()->toArray();
        $this->assertGreaterThanOrEqual(2, count($modes), 'Balanced tier should combine multiple transport modes.');
    }

    public function test_creates_intercontinental_express_air_legs()
    {
        $operator = User::where('role', 'operator')->first();
        $origin = Location::where('type', 'seaport')->first() ?? Location::first();
        $dest = Location::where('type', 'seaport')->where('country', '!=', $origin->country)->first() ?? Location::last();
        $b2b = ServiceLevel::where('code', 'B2B')->first();

        $response = $this->actingAs($operator)->post(route('shipments.store'), [
            'shipping_tier' => 'air',
            'service_level_id' => $b2b->id,
            'destination_type' => 'business_warehouse',
            'origin_location_id' => $origin->id,
            'destination_location_id' => $dest->id,
            'sender_business_name' => 'PT Bio Farma Global',
            'sender_contact_name' => 'Dr. Haryanto',
            'sender_phone' => '+628123456789',
            'sender_address' => 'Jl. Pasteur No. 28, Bandung',
            'receiver_business_name' => 'Bavaria Health Logistics',
            'receiver_contact_name' => 'Klaus Schmidt',
            'receiver_phone' => '+4989123456',
            'receiver_address' => 'Industriestrasse 10, Munich',
            'cargo_description' => 'Temperature-Sensitive Vaccines',
            'cargo_weight_tonnes' => 1.5,
            'package_count' => 5,
            'package_type' => 'Insulated Coolers',
            'initial_leg_mode' => 'air',
            'initial_carrier_name' => 'Lufthansa Cargo AG',
        ]);

        $response->assertSessionHasNoErrors();
        $shipment = Shipment::latest('id')->first();
        $this->assertNotNull($shipment);

        $legs = $shipment->transportLegs()->orderBy('sequence_number')->get();
        $hasAir = $legs->contains(fn($leg) => $leg->transport_mode === 'air');
        $this->assertTrue($hasAir, 'Express air tier must include dedicated air leg.');
    }

    public function test_port_to_port_service_level_excludes_first_and_last_mile_drayage()
    {
        $operator = User::where('role', 'operator')->first();
        $originSeaport = Location::where('type', 'seaport')->where('country', 'Indonesia')->first();
        $destSeaport = Location::where('type', 'seaport')->where('country', 'Netherlands')->first();
        $portToPort = ServiceLevel::where('code', 'PORT_TO_PORT')->first();

        $response = $this->actingAs($operator)->post(route('shipments.store'), [
            'shipping_tier' => 'sea',
            'service_level_id' => $portToPort->id,
            'destination_type' => 'seaport_terminal',
            'origin_location_id' => $originSeaport->id,
            'destination_location_id' => $destSeaport->id,
            'sender_business_name' => 'Exporter Corp',
            'sender_contact_name' => 'Sender Contact',
            'sender_phone' => '+62811111111',
            'sender_address' => 'Port Berth 4',
            'receiver_business_name' => 'Importer BV',
            'receiver_contact_name' => 'Receiver Contact',
            'receiver_phone' => '+3110222222',
            'receiver_address' => 'Maasvlakte Quay 3',
            'cargo_description' => 'Dry Bulk Grain',
            'cargo_weight_tonnes' => 50.0,
            'package_count' => 1,
            'package_type' => 'Bulk Container',
            'initial_leg_mode' => 'sea',
            'initial_carrier_name' => 'Maersk Line Global',
        ]);

        $response->assertSessionHasNoErrors();
        $shipment = Shipment::latest('id')->first();
        $this->assertNotNull($shipment);

        $legs = $shipment->transportLegs()->orderBy('sequence_number')->get();
        // Since origin and destination are both seaports and Service Level is PORT_TO_PORT,
        // exactly 1 maritime container leg should be generated without drayage.
        $this->assertCount(1, $legs);
        $this->assertEquals('sea', $legs->first()->transport_mode);
        $this->assertEquals($originSeaport->id, $legs->first()->origin_location_id);
        $this->assertEquals($destSeaport->id, $legs->first()->destination_location_id);
    }

    public function test_door_to_port_service_level_includes_first_mile_but_no_final_delivery()
    {
        $operator = User::where('role', 'operator')->first();
        $originWarehouse = Location::where('type', '!=', 'seaport')->where('country', 'Indonesia')->first();
        $destSeaport = Location::where('type', 'seaport')->where('country', 'Netherlands')->first();
        $doorToPort = ServiceLevel::where('code', 'DOOR_TO_PORT')->first();

        $response = $this->actingAs($operator)->post(route('shipments.store'), [
            'shipping_tier' => 'sea',
            'service_level_id' => $doorToPort->id,
            'destination_type' => 'seaport_terminal',
            'origin_location_id' => $originWarehouse->id,
            'destination_location_id' => $destSeaport->id,
            'sender_business_name' => 'Exporter Factory',
            'sender_contact_name' => 'Factory Manager',
            'sender_phone' => '+62811111111',
            'sender_address' => 'Factory Warehouse',
            'receiver_business_name' => 'Importer BV',
            'receiver_contact_name' => 'Customs Broker',
            'receiver_phone' => '+3110222222',
            'receiver_address' => 'Port Customs Terminal',
            'cargo_description' => 'Textile Consignment',
            'cargo_weight_tonnes' => 8.0,
            'package_count' => 10,
            'package_type' => 'Cartons',
            'initial_leg_mode' => 'sea',
            'initial_carrier_name' => 'Maersk Line Global',
        ]);

        $response->assertSessionHasNoErrors();
        $shipment = Shipment::latest('id')->first();
        $this->assertNotNull($shipment);

        $legs = $shipment->transportLegs()->orderBy('sequence_number')->get();
        // Door-to-Port: Pickup from warehouse to port (Leg 1 Land), Main ocean transit to dest seaport (Leg 2 Sea),
        // but NO Leg 3 (consignee collects at port)
        $this->assertCount(2, $legs);
        $this->assertEquals('land', $legs[0]->transport_mode);
        $this->assertEquals('sea', $legs[1]->transport_mode);
        $this->assertEquals($destSeaport->id, $legs[1]->destination_location_id);
    }

    public function test_domestic_route_generates_single_overland_leg()
    {
        $operator = User::where('role', 'operator')->first();
        // Two distinct Indonesian locations close to each other
        $origin = Location::where('code', 'CGK')->first();
        $dest = Location::where('code', 'IDTPP')->first();
        $b2b = ServiceLevel::where('code', 'B2B')->first();

        $response = $this->actingAs($operator)->post(route('shipments.store'), [
            'shipping_tier' => 'balanced',
            'service_level_id' => $b2b->id,
            'destination_type' => 'business_warehouse',
            'origin_location_id' => $origin->id,
            'destination_location_id' => $dest->id,
            'sender_business_name' => 'Local Shipper',
            'sender_contact_name' => 'Ahmad',
            'sender_phone' => '+628123456',
            'sender_address' => 'Jakarta Barat',
            'receiver_business_name' => 'Local Consignee',
            'receiver_contact_name' => 'Budi',
            'receiver_phone' => '+628654321',
            'receiver_address' => 'Jakarta Utara',
            'cargo_description' => 'Domestic Equipment Parts',
            'cargo_weight_tonnes' => 3.0,
            'package_count' => 5,
            'package_type' => 'Wooden Crates',
            'initial_leg_mode' => 'land',
            'initial_carrier_name' => 'Nusantara Heavy Freight',
        ]);

        $response->assertSessionHasNoErrors();
        $shipment = Shipment::latest('id')->first();
        $this->assertNotNull($shipment);

        $legs = $shipment->transportLegs()->orderBy('sequence_number')->get();
        $this->assertCount(1, $legs);
        $this->assertEquals('land', $legs->first()->transport_mode);
    }
}
