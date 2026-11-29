<?php

namespace Tests\Feature;

use App\Models\Location;
use App\Models\ServiceLevel;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CargoWeightAndManifestEnhancementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_operator_can_create_shipment_with_kg_comma_and_four_decimal_precision(): void
    {
        $operator = User::where('role', 'operator')->firstOrFail();
        $origin = Location::firstOrFail();
        $dest = Location::skip(1)->firstOrFail();
        $serviceLevel = ServiceLevel::firstOrFail();

        $response = $this->actingAs($operator)->post(route('shipments.store'), [
            'service_level_id' => $serviceLevel->id,
            'origin_location_id' => $origin->id,
            'destination_location_id' => $dest->id,
            'sender_phone' => '+62 812 1111 2222',
            'sender_address' => 'Gudang Cikarang',
            'receiver_business_name' => 'PT Penerima Jaya',
            'receiver_contact_name' => 'Andi',
            'receiver_phone' => '+62 813 3333 4444',
            'receiver_address' => 'Surabaya Hub',
            'cargo_description' => 'Baut & Mur Presisi',
            'cargo_weight_kg' => '34,5',
            'cargo_volume_cbm' => '1,25',
            'package_count' => 3,
            'package_type' => 'Kardus',
            'items' => [
                [
                    'item_description' => '',
                    'quantity' => '1',
                    'weight_kg' => '',
                    'hs_code' => '',
                ],
            ],
        ]);

        $response->assertRedirect();

        $shipment = Shipment::latest('id')->firstOrFail();
        $this->assertEquals(0.0345, (float) $shipment->cargo_weight_tonnes);
        $this->assertEquals(1.25, (float) $shipment->cargo_volume_cbm);
        $this->assertEquals(1, $shipment->items()->count());
        $this->assertEquals(34.5, (float) $shipment->items()->first()->weight_kg);

        $this->actingAs($operator)
            ->get(route('shipments.show', $shipment->id))
            ->assertStatus(200)
            ->assertSee('34.5 kg (0.0345 t)');

        $this->get(route('track.show', $shipment->tracking_number))
            ->assertStatus(200)
            ->assertSee('34.5 kg (0.0345 t)');
    }

    public function test_sub_item_validation_catches_incomplete_row_and_invalid_hs_code_without_duplicate_banner(): void
    {
        $operator = User::where('role', 'operator')->firstOrFail();
        $origin = Location::firstOrFail();
        $dest = Location::skip(1)->firstOrFail();
        $serviceLevel = ServiceLevel::firstOrFail();

        $response = $this->actingAs($operator)
            ->from(route('shipments.create'))
            ->post(route('shipments.store'), [
                'service_level_id' => $serviceLevel->id,
                'origin_location_id' => $origin->id,
                'destination_location_id' => $dest->id,
                'sender_phone' => '+62 812 1111 2222',
                'sender_address' => 'Gudang Cikarang',
                'receiver_business_name' => 'PT Penerima Jaya',
                'receiver_contact_name' => 'Andi',
                'receiver_phone' => '+62 813 3333 4444',
                'receiver_address' => 'Surabaya Hub',
                'cargo_description' => 'Bahan Bangunan',
                'cargo_weight_kg' => '50',
                'package_count' => 2,
                'package_type' => 'Ikat',
                'handling_tags' => ['KEEP_DRY'],
                'items' => [
                    [
                        'item_description' => '',
                        'quantity' => '2',
                        'weight_kg' => '20',
                        'hs_code' => 'ABC!',
                    ],
                ],
            ]);

        $response->assertRedirect(route('shipments.create'));
        $response->assertSessionHasErrors([
            'items.0.item_description',
            'items.0.hs_code',
        ]);

        // Follow redirect to verify single error banner and restored old() state
        $createPage = $this->actingAs($operator)->get(route('shipments.create'));
        $createPage->assertStatus(200)
            ->assertSee('Please correct the following errors:')
            ->assertDontSee('Please fix the following errors:')
            ->assertSee('optionalOpen: true', false)
            ->assertSee('ABC!');
    }

    public function test_edit_shipment_separates_handling_tags_and_updates_kg_volume_and_sub_items(): void
    {
        $operator = User::where('role', 'operator')->firstOrFail();
        $origin = Location::firstOrFail();
        $dest = Location::skip(1)->firstOrFail();
        $serviceLevel = ServiceLevel::firstOrFail();

        $shipment = Shipment::create([
            'tracking_number' => 'EHG-20261130-EDIT01',
            'assigned_operator_id' => $operator->id,
            'service_level_id' => $serviceLevel->id,
            'destination_type' => 'business_warehouse',
            'origin_location_id' => $origin->id,
            'destination_location_id' => $dest->id,
            'sender_business_name' => 'PT Besi Jaya',
            'sender_contact_name' => 'Budi',
            'sender_phone' => '+62 812 0000 1111',
            'sender_address' => 'Jakarta',
            'receiver_business_name' => 'PT Proyek Maju',
            'receiver_contact_name' => 'Siti',
            'receiver_phone' => '+62 813 2222 3333',
            'receiver_address' => 'Bandung',
            'cargo_description' => 'Besi & Paku',
            'cargo_weight_tonnes' => 0.05,
            'cargo_volume_cbm' => 2.5,
            'package_count' => 2,
            'package_type' => 'Ikat',
            'special_instructions' => '[HANDLING: FRAGILE, KEEP_DRY] Simpan di tempat teduh.',
            'current_status' => 'BOOKED',
        ]);

        $shipment->items()->create([
            'item_description' => 'Besi Beton',
            'quantity' => 1,
            'weight_kg' => 50,
            'hs_code' => '7214.20',
        ]);

        $editPage = $this->actingAs($operator)->get(route('shipments.edit', $shipment->id));
        $editPage->assertStatus(200)
            ->assertSee('Weight in Kilograms (kg)')
            ->assertSee('Simpan di tempat teduh.')
            ->assertDontSee('[HANDLING: FRAGILE, KEEP_DRY]');

        $updateResponse = $this->actingAs($operator)->put(route('shipments.update', $shipment->id), [
            'receiver_business_name' => 'PT Proyek Maju',
            'receiver_contact_name' => 'Siti',
            'receiver_phone' => '+62 813 2222 3333',
            'receiver_address' => 'Bandung',
            'cargo_description' => 'Bahan Bangunan Lengkap',
            'cargo_weight_kg' => '75,5',
            'cargo_volume_cbm' => '3,5',
            'package_count' => 3,
            'package_type' => 'Ikat',
            'handling_tags_submitted' => '1',
            'handling_tags' => ['THIS_WAY_UP'],
            'special_instructions' => 'Posisi berdiri.',
            'items_submitted' => '1',
            'items' => [
                [
                    'item_description' => 'Besi Bangunan',
                    'quantity' => '1',
                    'weight_kg' => '50',
                    'hs_code' => '7214.20',
                ],
                [
                    'item_description' => 'Paku Baja',
                    'quantity' => '2',
                    'weight_kg' => '25,5',
                    'hs_code' => '7317.00',
                ],
            ],
        ]);

        $updateResponse->assertRedirect(route('shipments.show', $shipment->id));

        $fresh = $shipment->fresh(['items']);
        $this->assertEquals(0.0755, (float) $fresh->cargo_weight_tonnes);
        $this->assertEquals(3.5, (float) $fresh->cargo_volume_cbm);
        $this->assertSame('[HANDLING: THIS_WAY_UP] Posisi berdiri.', $fresh->special_instructions);
        $this->assertCount(2, $fresh->items);
        $this->assertDatabaseHas('shipment_items', [
            'shipment_id' => $fresh->id,
            'item_description' => 'Paku Baja',
            'weight_kg' => 25.5,
            'hs_code' => '7317.00',
        ]);
    }

    public function test_cross_item_and_hs_search_normalizes_punctuation_and_lists_multiple_matches(): void
    {
        $operator = User::where('role', 'operator')->firstOrFail();
        $origin = Location::firstOrFail();
        $dest = Location::skip(1)->firstOrFail();
        $serviceLevel = ServiceLevel::firstOrFail();

        $makeShipment = function (string $tracking, string $cargo, string $itemDesc, string $hsCode) use ($operator, $origin, $dest, $serviceLevel): Shipment {
            $s = Shipment::create([
                'tracking_number' => $tracking,
                'assigned_operator_id' => $operator->id,
                'service_level_id' => $serviceLevel->id,
                'destination_type' => 'business_warehouse',
                'origin_location_id' => $origin->id,
                'destination_location_id' => $dest->id,
                'sender_business_name' => 'PT Shipper',
                'sender_contact_name' => 'Sender',
                'sender_phone' => '+62 811 1111',
                'sender_address' => 'Jakarta',
                'receiver_business_name' => 'PT Receiver',
                'receiver_contact_name' => 'Receiver',
                'receiver_phone' => '+62 811 2222',
                'receiver_address' => 'Rotterdam',
                'cargo_description' => $cargo,
                'cargo_weight_tonnes' => 1.0,
                'package_count' => 1,
                'package_type' => 'Crate',
                'current_status' => 'IN_TRANSIT',
            ]);
            $s->items()->create([
                'item_description' => $itemDesc,
                'quantity' => 2,
                'weight_kg' => 500,
                'hs_code' => $hsCode,
            ]);

            return $s;
        };

        $s1 = $makeShipment('EHG-20261130-SRC001', 'Inverter Cargo 1', 'Solar Inverter Alpha', '8504.40');
        $s2 = $makeShipment('EHG-20261130-SRC002', 'Inverter Cargo 2', 'Solar Inverter Beta', '8504.40');
        $s3 = $makeShipment('EHG-20261130-SRC003', 'Controller Unit', 'Microcontroller X77', '8471.50');

        // Single normalized HS match (without dot) opens directly
        $this->actingAs($operator)
            ->get(route('tracking.index', ['tracking_number' => '847150']))
            ->assertStatus(200)
            ->assertSee($s3->tracking_number)
            ->assertSee('Microcontroller X77');

        // Lowercase partial item description opens directly
        $this->actingAs($operator)
            ->get(route('tracking.index', ['tracking_number' => 'microcontroller']))
            ->assertStatus(200)
            ->assertSee($s3->tracking_number);

        // Multiple matches on internal tracking present selectable list
        $this->actingAs($operator)
            ->get(route('tracking.index', ['tracking_number' => '850440']))
            ->assertStatus(200)
            ->assertSee('Matching Consignments Found')
            ->assertSee($s1->tracking_number)
            ->assertSee($s2->tracking_number);

        // Public search single normalized HS hit redirects to track.show
        $this->get(route('track.search', ['tracking_number' => '847150']))
            ->assertRedirect(route('track.show', $s3->tracking_number));

        // Public search multiple hits redirects to home #track-bar with matches flashed
        $multiPublic = $this->get(route('track.search', ['tracking_number' => '850440']));
        $multiPublic->assertRedirect(route('home') . '#track-bar');
        $multiPublic->assertSessionHas('track_matches', function ($matches) use ($s1, $s2) {
            $codes = array_column($matches, 'tracking_number');
            return in_array($s1->tracking_number, $codes, true) && in_array($s2->tracking_number, $codes, true);
        });

        // Shipments registry index searches across sub-item description and normalized HS code
        $this->actingAs($operator)
            ->get(route('shipments.index', ['search' => '847150']))
            ->assertStatus(200)
            ->assertSee($s3->tracking_number)
            ->assertDontSee($s1->tracking_number);
    }
}
