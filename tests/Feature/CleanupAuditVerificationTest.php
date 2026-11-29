<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Carrier;
use App\Models\DeliveryException;
use App\Models\Location;
use App\Models\ServiceLevel;
use App\Models\Shipment;
use App\Models\TransportLeg;
use App\Models\User;
use App\Services\MapTelemetryService;
use App\Services\RouteGeometryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CleanupAuditVerificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_api_register_prevents_role_privilege_escalation(): void
    {
        $response = $this->postJson('/api/register', [
            'name' => 'Unauthorized Role Escalator',
            'email' => 'escalator@example.com',
            'password' => 'StrongPass!987',
            'password_confirmation' => 'StrongPass!987',
            'role' => 'admin',
            'company_name' => 'Test Freight Corp',
        ]);

        $response->assertStatus(201);
        $createdUser = User::where('email', 'escalator@example.com')->firstOrFail();
        $this->assertEquals('customer', $createdUser->role);
        $this->assertEquals('customer', $response->json('data.user.role'));
    }

    public function test_auth_login_rejects_test_domain_backdoor_and_password_swap(): void
    {
        $this->post('/login', [
            'email' => 'admin@ecohorizon.test',
            'password' => 'password123',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();

        $this->post('http://admin.localhost/login', [
            'email' => 'admin@ecohorizon.com',
            'password' => 'password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_customer_sustainability_analytics_is_strictly_scoped_and_hides_carriers(): void
    {
        $customer = User::where('email', 'customer@globalcargo.com')->firstOrFail();
        $otherShipment = Shipment::where('customer_user_id', '!=', $customer->id)->first();
        $ownShipment = Shipment::where('customer_user_id', $customer->id)->first();

        $this->assertNotNull($ownShipment);
        $this->assertNotNull($otherShipment);

        $response = $this->actingAs($customer)->get(route('sustainability.index'));
        $response->assertStatus(200)
            ->assertSee('My ESG Carbon Analytics')
            ->assertSee($ownShipment->tracking_number)
            ->assertDontSee($otherShipment->tracking_number)
            ->assertDontSee('Verified Carrier Partners Directory');
    }

    public function test_admin_carriers_and_locations_crud_and_role_restrictions(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();
        $operator = User::where('role', 'operator')->firstOrFail();
        $customer = User::where('role', 'customer')->firstOrFail();

        $this->actingAs($operator)->get(route('admin.carriers.index'))->assertStatus(403);
        $this->actingAs($customer)->get(route('admin.carriers.index'))->assertStatus(403);
        $this->actingAs($operator)->get(route('admin.locations.index'))->assertStatus(403);

        // Admin creates Carrier
        $createCarrier = $this->actingAs($admin)->post(route('admin.carriers.store'), [
            'name' => 'Pacific Emerald Shipping',
            'code' => 'PESL',
            'transport_mode' => 'sea',
            'is_active' => 1,
            'contact_email' => 'ops@pacificemerald.example',
        ]);
        $createCarrier->assertRedirect(route('admin.carriers.index'));
        $carrier = Carrier::where('code', 'PESL')->firstOrFail();

        // Admin updates & deletes Carrier
        $this->actingAs($admin)->put(route('admin.carriers.update', $carrier->id), [
            'name' => 'Pacific Emerald Line Ltd',
            'code' => 'PESL',
            'transport_mode' => 'sea',
            'is_active' => 1,
        ])->assertRedirect(route('admin.carriers.index'));
        $this->assertDatabaseHas('carriers', ['id' => $carrier->id, 'name' => 'Pacific Emerald Line Ltd']);

        $this->actingAs($admin)->delete(route('admin.carriers.destroy', $carrier->id))
            ->assertRedirect(route('admin.carriers.index'));
        $this->assertDatabaseMissing('carriers', ['id' => $carrier->id]);

        // Admin creates Location & verifies AuditLog
        $createLocation = $this->actingAs($admin)->post(route('admin.locations.store'), [
            'name' => 'Port of Makassar New Terminal',
            'code' => 'IDMAK',
            'type' => 'seaport',
            'city' => 'Makassar',
            'country' => 'Indonesia',
            'country_code' => 'IDN',
            'latitude' => -5.1180,
            'longitude' => 119.4125,
            'address' => 'Soekarno-Hatta Port Terminal, Makassar',
        ]);
        $createLocation->assertRedirect(route('admin.locations.index'));
        $createLocation->assertSessionHasNoErrors();
        $location = Location::where('code', 'IDMAK')->firstOrFail();
        $this->assertTrue(AuditLog::where('action', 'CREATE_LOCATION')->where('auditable_id', $location->id)->exists());

        $this->actingAs($admin)->delete(route('admin.locations.destroy', $location->id))
            ->assertRedirect(route('admin.locations.index'));
        $this->assertDatabaseMissing('locations', ['id' => $location->id]);
    }

    public function test_route_geometry_splits_antimeridian_and_telemetry_exposes_exceptions(): void
    {
        // Transpacific Japan -> California crossing +-180 meridian
        $airGeom = RouteGeometryService::getLegGeometry(35.5494, 139.7798, 33.9416, -118.4085, 'air', false);
        $segments = $airGeom['segments'];
        $this->assertGreaterThanOrEqual(2, count($segments));

        foreach ($segments as $segment) {
            for ($i = 1; $i < count($segment); $i++) {
                $dLon = abs($segment[$i][1] - $segment[$i - 1][1]);
                $this->assertLessThanOrEqual(180.0001, $dLon, 'Segment jumped across antimeridian without splitting');
            }
        }

        // Maritime sea-lane routing (Singapore -> Rotterdam uses Suez/Malacca waypoints)
        $seaGeom = RouteGeometryService::getLegGeometry(1.264, 103.822, 51.956, 4.053, 'sea', false);
        $seaSegments = $seaGeom['segments'];
        $this->assertGreaterThanOrEqual(1, count($seaSegments));
        $this->assertGreaterThanOrEqual(5, count($seaSegments[0]));

        // OSRM live driving geometry parsing & caching via mocked HTTP
        Http::fake([
            '*' => Http::response([
                'code' => 'Ok',
                'routes' => [[
                    'geometry' => [
                        'coordinates' => [
                            [112.7521, -7.2575],
                            [110.4203, -6.9932],
                            [107.6191, -6.9175],
                            [106.8456, -6.2088],
                        ],
                    ],
                ]],
            ], 200),
        ]);
        $landGeom = RouteGeometryService::getLegGeometry(-7.2575, 112.7521, -6.2088, 106.8456, 'land', true);
        $landSegments = $landGeom['segments'];
        $this->assertEquals('osrm_driving', $landGeom['source']);
        $this->assertCount(1, $landSegments);
        $this->assertCount(4, $landSegments[0]);
        $this->assertEquals([-6.9932, 110.4203], $landSegments[0][1]);

        // Exception telemetry exposure
        $delayedShipment = Shipment::whereHas('activeExceptions')->firstOrFail();
        $telemetry = MapTelemetryService::buildShipmentDetailTelemetry($delayedShipment, false);
        $this->assertNotEmpty($telemetry['activeExceptions']);
        $firstEx = $telemetry['activeExceptions'][0];
        $this->assertArrayHasKey('category_label', $firstEx);
        $this->assertArrayHasKey('severity', $firstEx);
        $this->assertArrayHasKey('description', $firstEx);
        $this->assertArrayHasKey('impact_on_eta_hours', $firstEx);
        $this->assertArrayHasKey('detected_at_utc', $firstEx);
    }

    public function test_exception_lifecycle_syncs_status_is_resolved_and_operator_report(): void
    {
        $operator = User::where('role', 'operator')->firstOrFail();
        $shipment = Shipment::where('current_status', 'IN_TRANSIT')->doesntHave('activeExceptions')->firstOrFail();

        $this->actingAs($operator)->post(route('exceptions.store', $shipment->id), [
            'category' => 'weather_disruption',
            'severity' => 'high',
            'description' => 'Tropical cyclone advisory along corridor route.',
            'impact_on_eta_hours' => 18,
            'action_taken' => 'Re-routing vessel south of weather cell.',
        ])->assertRedirect();

        $exception = DeliveryException::where('shipment_id', $shipment->id)
            ->where('is_resolved', false)
            ->latest('id')
            ->firstOrFail();

        $this->assertEquals(DeliveryException::TYPE_WEATHER_DELAY, $exception->category);
        $this->assertEquals(DeliveryException::STATUS_OPEN, $exception->status);
        $this->assertNotNull($exception->detected_at);

        // Operator SLA report uses category column without SQL errors
        $this->actingAs($operator)->get(route('operator.reports.index'))
            ->assertStatus(200)
            ->assertSee('Adverse Weather Disruption');

        // Sequential workflow requires starting investigation (OPEN -> INVESTIGATING) before resolving
        $this->actingAs($operator)->post(route('exceptions.investigate', $exception->id))
            ->assertRedirect();
        $exception->refresh();
        $this->assertEquals(DeliveryException::STATUS_INVESTIGATING, $exception->status);

        // Resolving via Web updates both status and is_resolved
        $this->actingAs($operator)->post(route('exceptions.resolve', $exception->id), [
            'resolution_notes' => 'Storm cell cleared, corridor reopened.',
            'resume_status' => 'IN_TRANSIT',
        ])->assertRedirect();

        $exception->refresh();
        $this->assertTrue($exception->is_resolved);
        $this->assertEquals(DeliveryException::STATUS_RESOLVED, $exception->status);
        $this->assertNotNull($exception->resolved_at);
    }

    public function test_ui_cleanliness_single_language_switcher_and_bilingual_dictionary_integrity(): void
    {
        $operator = User::where('role', 'operator')->firstOrFail();
        $admin = User::where('role', 'admin')->firstOrFail();

        // Clean login screen (zero demo box or hardcoded password)
        $loginHtml = $this->get('/login')->assertStatus(200)->getContent();
        $this->assertStringNotContainsString('demo-credentials-box', $loginHtml);
        $this->assertStringNotContainsString('password123', $loginHtml);
        $this->assertStringNotContainsString('customer@globalcargo.com', $loginHtml);
        $this->assertEquals(1, substr_count($loginHtml, '/lang/id'));

        // Landing page contains strictly one language switcher link
        $homeHtml = $this->get('/')->assertStatus(200)->getContent();
        $this->assertEquals(1, substr_count($homeHtml, '/lang/id'));

        // Admin dashboard contains strictly one language switcher link & no duplicated footer switcher
        $adminHtml = $this->actingAs($admin)->get('/admin/dashboard')->assertStatus(200)->getContent();
        $this->assertEquals(1, substr_count($adminHtml, '/lang/id'));

        // Shipments create has zero demo fill artifacts
        $this->actingAs($operator)->get(route('shipments.create'))
            ->assertStatus(200)
            ->assertDontSee('fillDemoPreset')
            ->assertDontSee('Demo Quick-Fill');

        // 100% EN/ID dictionary parity
        $en = json_decode(file_get_contents(base_path('lang/en.json')), true);
        $id = json_decode(file_get_contents(base_path('lang/id.json')), true);

        $this->assertIsArray($en);
        $this->assertIsArray($id);
        $this->assertEquals(array_keys($en), array_keys($id));

        foreach ($en as $key => $val) {
            $this->assertArrayHasKey($key, $id);
            $this->assertNotSame($val, $id[$key], "Indonesian translation for '{$key}' must differ from English.");
        }
    }

    public function test_delivered_shipment_cannot_be_edited_via_direct_url_or_put_request(): void
    {
        $operator = User::where('role', 'operator')->firstOrFail();
        $serviceLevel = ServiceLevel::firstOrFail();
        $origin = Location::firstOrFail();
        $destination = Location::where('id', '!=', $origin->id)->firstOrFail();

        $shipment = Shipment::create([
            'tracking_number' => 'EHG-20261129-DELV01',
            'assigned_operator_id' => $operator->id,
            'service_level_id' => $serviceLevel->id,
            'destination_type' => 'business_warehouse',
            'origin_location_id' => $origin->id,
            'destination_location_id' => $destination->id,
            'sender_business_name' => 'PT Origin',
            'sender_contact_name' => 'Sender A',
            'sender_phone' => '+62 811 1111 2222',
            'sender_address' => 'Jakarta',
            'receiver_business_name' => 'PT Dest',
            'receiver_contact_name' => 'Receiver B',
            'receiver_phone' => '+62 811 3333 4444',
            'receiver_address' => 'Surabaya',
            'cargo_description' => 'Sealed Electronics',
            'cargo_weight_tonnes' => 2.5,
            'package_count' => 5,
            'package_type' => 'Pallets',
            'current_status' => 'DELIVERED',
        ]);

        $this->actingAs($operator)
            ->get(route('shipments.edit', $shipment->id))
            ->assertRedirect(route('shipments.show', $shipment->id))
            ->assertSessionHas('error');

        $this->actingAs($operator)
            ->put(route('shipments.update', $shipment->id), [
                'receiver_business_name' => 'Tampered Name',
                'receiver_contact_name' => 'Tampered',
                'receiver_phone' => '+62 800',
                'receiver_address' => 'Elsewhere',
                'cargo_description' => 'Tampered Cargo',
                'cargo_weight_tonnes' => 9.9,
                'package_count' => 1,
                'package_type' => 'Box',
            ])
            ->assertRedirect(route('shipments.show', $shipment->id))
            ->assertSessionHas('error');

        $this->assertEquals('Sealed Electronics', $shipment->fresh()->cargo_description);
    }

    public function test_api_exception_rejects_transport_leg_from_another_shipment_and_admin_bootstrap_works(): void
    {
        $operator = User::where('role', 'operator')->firstOrFail();
        $serviceLevel = ServiceLevel::firstOrFail();
        $locations = Location::take(2)->get();

        $shipmentA = Shipment::create([
            'tracking_number' => 'EHG-20261129-LEGAAA',
            'assigned_operator_id' => $operator->id,
            'service_level_id' => $serviceLevel->id,
            'destination_type' => 'business_warehouse',
            'origin_location_id' => $locations[0]->id,
            'destination_location_id' => $locations[1]->id,
            'sender_business_name' => 'A Shipper',
            'sender_contact_name' => 'A',
            'sender_phone' => '+62 811 0001',
            'sender_address' => 'Addr A',
            'receiver_business_name' => 'A Receiver',
            'receiver_contact_name' => 'AR',
            'receiver_phone' => '+62 811 0002',
            'receiver_address' => 'Addr B',
            'cargo_description' => 'Cargo A',
            'cargo_weight_tonnes' => 1.0,
            'package_count' => 1,
            'package_type' => 'Box',
            'current_status' => 'IN_TRANSIT',
        ]);

        $shipmentB = Shipment::create([
            'tracking_number' => 'EHG-20261129-LEGBBB',
            'assigned_operator_id' => $operator->id,
            'service_level_id' => $serviceLevel->id,
            'destination_type' => 'business_warehouse',
            'origin_location_id' => $locations[0]->id,
            'destination_location_id' => $locations[1]->id,
            'sender_business_name' => 'B Shipper',
            'sender_contact_name' => 'B',
            'sender_phone' => '+62 811 0003',
            'sender_address' => 'Addr C',
            'receiver_business_name' => 'B Receiver',
            'receiver_contact_name' => 'BR',
            'receiver_phone' => '+62 811 0004',
            'receiver_address' => 'Addr D',
            'cargo_description' => 'Cargo B',
            'cargo_weight_tonnes' => 1.0,
            'package_count' => 1,
            'package_type' => 'Box',
            'current_status' => 'IN_TRANSIT',
        ]);

        $foreignLeg = TransportLeg::create([
            'shipment_id' => $shipmentB->id,
            'sequence_number' => 1,
            'transport_mode' => 'sea',
            'origin_location_id' => $locations[0]->id,
            'destination_location_id' => $locations[1]->id,
            'carrier_name' => 'Maersk Line',
            'distance_km' => 1000,
            'status' => 'IN_TRANSIT',
        ]);

        Sanctum::actingAs($operator);
        $this->postJson("/api/v1/shipments/{$shipmentA->tracking_number}/exceptions", [
            'description' => 'Cross-shipment leg injection attempt',
            'transport_leg_id' => $foreignLeg->id,
        ])->assertStatus(422)->assertJsonValidationErrors(['transport_leg_id']);

        // Ensure vercel.json parses cleanly & admin bootstrap command creates admin safely
        $vercel = json_decode(file_get_contents(base_path('vercel.json')), true);
        $this->assertIsArray($vercel);
        $this->assertSame('vercel-php@0.9.0', $vercel['functions']['api/index.php']['runtime'] ?? null);

        // Unauthenticated CARTO basemap URLs should auto-fallback cleanly so no "API KEY REQUIRED" watermark renders
        config([
            'services.maps.vector_url' => 'https://{s}.basemaps.cartocdn.com/rastertiles/voyager/{z}/{x}/{y}{r}.png',
            'services.maps.vector_attribution' => '&copy; CARTO &copy; OpenStreetMap',
        ]);
        $mapConfig = \App\Services\MapTelemetryService::frontendMapConfig();
        $this->assertStringNotContainsString('cartocdn.com', $mapConfig['tiles']['vector']);
        $this->assertStringContainsString('tile.openstreetmap.org', $mapConfig['tiles']['vector']);

        $this->artisan('ecohorizon:ensure-admin', [
            '--name' => 'Deploy Root Admin',
            '--email' => 'deploy.admin@ecohorizon.test',
            '--password' => 'StrongPass#2026',
        ])->assertSuccessful();

        $this->assertDatabaseHas('users', [
            'email' => 'deploy.admin@ecohorizon.test',
            'role' => 'admin',
            'status' => 'active',
        ]);
    }
}
