<?php

namespace Tests\Feature;

use App\Models\Carrier;
use App\Models\DeliveryException;
use App\Models\Location;
use App\Models\ServiceLevel;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MandatoryApiEndpointsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_api_user_registration_and_authentication_lifecycle(): void
    {
        // 1. POST /api/register
        $registerResponse = $this->postJson('/api/register', [
            'name' => 'API Test Customer',
            'email' => 'api_new_customer@ecohorizon.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'company_name' => 'Eco Trans Global Co',
            'phone' => '+6281234567890',
        ]);

        $registerResponse->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonStructure(['data' => ['user', 'token']]);

        $token = $registerResponse->json('data.token');

        // 2. GET /api/user with Sanctum Bearer Token
        $userResponse = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/user');

        $userResponse->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.email', 'api_new_customer@ecohorizon.com');

        // 3. POST /api/logout
        $logoutResponse = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/logout');

        $logoutResponse->assertStatus(200)
            ->assertJsonPath('success', true);
    }

    public function test_api_carriers_and_locations_endpoints(): void
    {
        $admin = User::where('role', 'admin')->first();
        $token = $admin->createToken('admin-test')->plainTextToken;

        // GET /api/carriers (Public)
        $carriersResponse = $this->getJson('/api/carriers');
        $carriersResponse->assertStatus(200)
            ->assertJsonPath('success', true);

        // POST /api/carriers (Admin Only)
        $newCarrierResponse = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/carriers', [
                'name' => 'Nordic Arctic Express',
                'code' => 'NAX-GLOBAL',
                'transport_mode' => 'sea',
                'contact_email' => 'operations@nordic-arctic.com',
            ]);

        $newCarrierResponse->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.code', 'NAX-GLOBAL');

        // GET /api/locations (Public)
        $locationsResponse = $this->getJson('/api/locations');
        $locationsResponse->assertStatus(200)
            ->assertJsonPath('success', true);

        // POST /api/locations (Admin Only)
        $newLocationResponse = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/locations', [
                'name' => 'Helsinki Vuosaari Seaport',
                'code' => 'FI-HEL-VUO',
                'type' => 'seaport',
                'city' => 'Helsinki',
                'country' => 'Finland',
                'country_code' => 'FIN',
                'latitude' => 60.213,
                'longitude' => 25.188,
                'address' => 'Kompassikuja 1, 00980 Helsinki, Finland',
            ]);

        $newLocationResponse->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.code', 'FI-HEL-VUO');
    }

    public function test_api_shipments_crud_and_tracking_and_exceptions(): void
    {
        $operator = User::where('role', 'operator')->first();
        $token = $operator->createToken('operator-test')->plainTextToken;

        $shipment = Shipment::first();
        $this->assertNotNull($shipment);

        // GET /api/shipments
        $listResponse = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/shipments');
        $listResponse->assertStatus(200)->assertJsonPath('success', true);

        // GET /api/shipments/{id} by ID and by Tracking Number
        $byIdResponse = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/shipments/' . $shipment->id);
        $byIdResponse->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.tracking_number', $shipment->tracking_number);

        $byTrackingResponse = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/shipments/' . $shipment->tracking_number);
        $byTrackingResponse->assertStatus(200)
            ->assertJsonPath('success', true);

        // PUT /api/shipments/{id}
        $updateResponse = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->putJson('/api/shipments/' . $shipment->id, [
                'cargo_description' => 'Updated Electronics Consignment',
                'cargo_weight_tonnes' => 12.5,
            ]);
        $updateResponse->assertStatus(200)->assertJsonPath('success', true);

        // GET /api/shipments/{id}/tracking
        $trackingTimelineResponse = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/shipments/' . $shipment->id . '/tracking');
        $trackingTimelineResponse->assertStatus(200)->assertJsonPath('success', true);

        // POST /api/shipments/{id}/tracking
        $addTrackingResponse = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/shipments/' . $shipment->id . '/tracking', [
                'location_name' => 'Transit Hub Dock 4',
                'description' => 'Container inspected and loaded on rail feeder.',
                'status' => 'IN_TRANSIT',
            ]);
        $addTrackingResponse->assertStatus(201)->assertJsonPath('success', true);

        // POST /api/shipments/{id}/exceptions (Slide 08 & 12)
        $addExceptionResponse = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/shipments/' . $shipment->id . '/exceptions', [
                'category' => 'CUSTOMS_HOLD',
                'description' => 'Physical inspection requested by local customs authorities.',
                'impact_on_eta_hours' => 12,
            ]);
        $addExceptionResponse->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.status', 'OPEN');

        $this->assertEquals('medium', strtolower($addExceptionResponse->json('data.severity')));

        $exceptionId = $addExceptionResponse->json('data.id');

        // GET /api/shipments/{id}/exceptions
        $getExceptionsResponse = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/shipments/' . $shipment->id . '/exceptions');
        $getExceptionsResponse->assertStatus(200)->assertJsonPath('success', true);

        // PATCH /api/exceptions/{id} — Sequential transition OPEN -> INVESTIGATING -> RESOLVED
        $investigateResponse = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->patchJson('/api/exceptions/' . $exceptionId, [
                'status' => 'INVESTIGATING',
            ]);
        $investigateResponse->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.status', 'INVESTIGATING');

        $patchExceptionResponse = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->patchJson('/api/exceptions/' . $exceptionId, [
                'status' => 'RESOLVED',
                'resolution_notes' => 'Documentation cleared, container released for final leg.',
            ]);
        $patchExceptionResponse->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.status', 'RESOLVED');
    }
}
