<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Location;
use App\Models\ServiceLevel;
use App\Models\Shipment;
use App\Models\ShipmentItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuditLogAndLiveEstimateTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_admin_can_access_audit_log_and_database_explorer(): void
    {
        $admin = User::where('role', 'admin')->first();

        $response = $this->actingAs($admin)->get(route('admin.audit-logs.index'));

        $response->assertStatus(200)
            ->assertSee('System Audit Trail &amp; Platform Governance', false)
            ->assertSee('Manifest Items')
            ->assertSee('Global Hubs')
            ->assertDontSee('sqlite://local')
            ->assertDontSee('http://127.0.0.1')
            ->assertDontSee('127.0.0.1:8000')
            ->assertDontSee('SQLite Viewer');
    }

    public function test_operator_can_create_shipment_with_handling_tags_and_items_manifest(): void
    {
        $operator = User::where('role', 'operator')->first();
        $origin = Location::first();
        $dest = Location::skip(1)->first();
        $serviceLevel = ServiceLevel::first();

        $response = $this->actingAs($operator)->post(route('shipments.store'), [
            'service_level_id' => $serviceLevel->id,
            'destination_type' => 'business_warehouse',
            'origin_location_id' => $origin->id,
            'destination_location_id' => $dest->id,
            'sender_business_name' => 'PT Test Shipper',
            'sender_contact_name' => 'Budi Santoso',
            'sender_phone' => '+62812345678',
            'sender_address' => 'Gudang Logistik Jakarta',
            'receiver_business_name' => 'Bavaria Motors AG',
            'receiver_contact_name' => 'Hans Gruber',
            'receiver_phone' => '+4989123456',
            'receiver_address' => 'Munich Distribution Yard',
            'cargo_description' => 'Precision Optical Inverters',
            'cargo_weight_tonnes' => 12.5,
            'package_count' => 10,
            'package_type' => 'Euro Pallets',
            'handling_tags' => ['FRAGILE', 'KEEP_DRY'],
            'special_instructions' => 'Handle with robotic lifters only.',
            'initial_leg_mode' => 'sea',
            'initial_carrier_name' => 'Maersk Triple-E Liner',
            'items' => [
                [
                    'item_description' => 'Solar Battery Sensor Unit #A1',
                    'quantity' => 5,
                    'weight_kg' => 6000.0,
                    'hs_code' => '8504.40',
                ],
                [
                    'item_description' => 'Fiber Optic Transceivers #B2',
                    'quantity' => 5,
                    'weight_kg' => 6500.0,
                    'hs_code' => '8544.49',
                ],
            ],
        ]);

        $response->assertRedirect();

        $shipment = Shipment::latest('id')->first();
        $this->assertNotNull($shipment);
        $this->assertStringContainsString('FRAGILE', $shipment->special_instructions);
        $this->assertStringContainsString('KEEP_DRY', $shipment->special_instructions);

        // Verify items were created in shipment_items table
        $this->assertEquals(2, $shipment->items()->count());
        $this->assertDatabaseHas('shipment_items', [
            'shipment_id' => $shipment->id,
            'item_description' => 'Solar Battery Sensor Unit #A1',
            'hs_code' => '8504.40',
        ]);
    }

    public function test_user_can_search_and_view_manifest_items_on_tracking(): void
    {
        $shipment = Shipment::first();
        $this->assertNotNull($shipment);

        // Ensure shipment has an item
        $item = $shipment->items()->firstOrCreate([
            'item_description' => 'High-Tech Microcontroller Pallet X99',
            'quantity' => 4,
            'weight_kg' => 1200.0,
            'hs_code' => '8471.50',
        ]);

        // Search public tracking by item description
        $searchResponse = $this->get(route('track.search', [
            'tracking_number' => 'Microcontroller Pallet X99',
        ]));

        $searchResponse->assertRedirect(route('track.show', $shipment->tracking_number));

        // Public tracking show view displays manifest breakdown
        $trackingView = $this->get(route('track.show', $shipment->tracking_number));
        $trackingView->assertStatus(200)
            ->assertSee('Cargo Manifest Breakdown')
            ->assertSee('Microcontroller Pallet X99');
    }
}
