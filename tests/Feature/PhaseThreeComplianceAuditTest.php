<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\CarbonEmissionFactor;
use App\Models\DeliveryException;
use App\Models\Location;
use App\Models\Notification;
use App\Models\ServiceLevel;
use App\Models\Shipment;
use App\Models\TrackingEvent;
use App\Models\User;
use App\Services\GeocodingService;
use App\Services\MultimodalRoutingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PhaseThreeComplianceAuditTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_landing_page_has_no_map_and_keeps_login_only_while_login_has_register_link(): void
    {
        $home = $this->get('/');
        $home->assertStatus(200);
        $home->assertDontSee('id="corridorMap"', false);
        $home->assertDontSee('L.map(');
        $home->assertSee('Portal Sign In');
        $home->assertSee('Cargo Weight (kg)');
        $home->assertSee('15,000 kg');
        $home->assertDontSee(route('register'), false);

        $login = $this->get('/login');
        $login->assertStatus(200);
        $login->assertSee('Create an Account');
    }

    public function test_public_tracking_privacy_masking_invalid_redirect_and_attribution_layout(): void
    {
        // Invalid tracking number redirects warmly back to landing tracking bar
        $invalid = $this->get('/track/DOES-NOT-EXIST-999');
        $invalid->assertRedirect(route('home') . '#track-bar');
        $invalid->assertSessionHas('error');

        $shipment = Shipment::where('tracking_number', 'EHG-20261110-JKTRTM')->firstOrFail();

        // Log an internal-only exception (must stay invisible publicly and to customers)
        $shipment->deliveryExceptions()->create([
            'category' => 'OPERATIONAL_ISSUE',
            'status' => 'OPEN',
            'detected_at' => now(),
            'severity' => 'high',
            'description' => 'INTERNAL-ONLY-CREW-SECRET-NOTE',
            'is_resolved' => false,
            'is_customer_visible' => false,
        ]);

        $publicHtml = $this->get('/track/' . $shipment->tracking_number);
        $publicHtml->assertStatus(200);
        $publicHtml->assertDontSee('INTERNAL-ONLY-CREW-SECRET-NOTE');
        $publicHtml->assertDontSee($shipment->sender_business_name);
        $publicHtml->assertDontSee($shipment->receiver_business_name);
        $publicHtml->assertSee(\App\Models\Shipment::maskPartyLabel($shipment->sender_business_name));
        // Gesture hint moved to top-14 right-3 so bottom-right attribution stays clickable
        $publicHtml->assertSee('top-14 right-3');
        $publicHtml->assertDontSee('bottom-3 right-3');

        // Public API track masks parties and omits staff user IDs / internal proof_notes
        $publicJson = $this->getJson('/api/v1/track/' . $shipment->tracking_number);
        $publicJson->assertStatus(200)
            ->assertJsonMissing(['description' => 'INTERNAL-ONLY-CREW-SECRET-NOTE']);

        $data = $publicJson->json('data');
        $this->assertArrayHasKey('sender_label', $data);
        $this->assertArrayHasKey('receiver_label', $data);
        $this->assertArrayHasKey('delay_threshold_rule', $data);
        $this->assertArrayNotHasKey('sender_business_name', $data);
        if (!empty($data['timeline'])) {
            $this->assertArrayNotHasKey('recorded_by_user_id', $data['timeline'][0]);
            $this->assertArrayNotHasKey('proof_notes', $data['timeline'][0]);
        }
    }

    public function test_user_fillable_blocks_role_escalation_and_admin_cannot_self_lock_or_demote_last_admin(): void
    {
        $this->assertFalse(in_array('role', (new User())->getFillable(), true));

        // Simulate accidental mass assignment
        $attempted = User::create([
            'name' => 'Mass Assign Attacker',
            'email' => 'massassign@example.com',
            'password' => 'secretpass123',
            'role' => 'admin',
            'status' => 'active',
        ]);
        $this->assertEquals('customer', $attempted->fresh()->role);

        $admin = User::where('role', 'admin')->firstOrFail();

        // Admin cannot demote or suspend self
        $selfDemote = $this->actingAs($admin)->put(route('admin.users.update', $admin->id), [
            'name' => $admin->name,
            'email' => $admin->email,
            'role' => 'customer',
            'status' => 'active',
        ]);
        $selfDemote->assertSessionHas('error');
        $this->assertEquals('admin', $admin->fresh()->role);

        // Toggle other user's status records old/new AuditLog diff
        $otherCustomer = User::where('role', 'customer')->firstOrFail();
        $this->actingAs($admin)->patch(route('admin.users.toggle-status', $otherCustomer->id))
            ->assertSessionHas('success');

        $audit = AuditLog::where('auditable_type', User::class)
            ->where('auditable_id', $otherCustomer->id)
            ->latest('id')
            ->first();
        $this->assertNotNull($audit);
        $this->assertEquals(['status' => 'active'], $audit->old_values);
        $this->assertEquals(['status' => 'suspended'], $audit->new_values);
    }

    public function test_customer_portal_and_api_filter_out_internal_exceptions_and_show_clickable_notifications(): void
    {
        $customer = User::where('email', 'customer@globalcargo.com')->firstOrFail();
        $shipment = Shipment::where('customer_user_id', $customer->id)->firstOrFail();

        $shipment->deliveryExceptions()->create([
            'category' => 'OPERATIONAL_ISSUE',
            'status' => 'OPEN',
            'detected_at' => now(),
            'severity' => 'high',
            'description' => 'CONFIDENTIAL-CUSTOMER-HIDDEN-NOTE',
            'is_resolved' => false,
            'is_customer_visible' => false,
        ]);

        Notification::create([
            'user_id' => $customer->id,
            'shipment_id' => $shipment->id,
            'type' => 'STATUS_UPDATE',
            'title' => 'Clickable Alert Ready',
            'message' => 'Your shipment progressed to next leg.',
            'is_read' => false,
        ]);

        $dashboard = $this->actingAs($customer)->get(route('customer.dashboard'));
        $dashboard->assertStatus(200);
        $dashboard->assertDontSee('CONFIDENTIAL-CUSTOMER-HIDDEN-NOTE');
        $dashboard->assertSee('Clickable Alert Ready');
        $dashboard->assertSee('/notifications/', false);

        $token = $customer->createToken('cust-api')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/shipments/' . $shipment->id . '/exceptions')
            ->assertStatus(200)
            ->assertJsonMissing(['description' => 'CONFIDENTIAL-CUSTOMER-HIDDEN-NOTE']);

        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/shipments/' . $shipment->id)
            ->assertStatus(200)
            ->assertJsonMissing(['description' => 'CONFIDENTIAL-CUSTOMER-HIDDEN-NOTE']);
    }

    public function test_operator_sees_timeline_actor_delay_rate_and_visibility_controls(): void
    {
        $operator = User::where('role', 'operator')->firstOrFail();
        $customer = User::where('email', 'customer@globalcargo.com')->firstOrFail();
        $shipment = Shipment::where('customer_user_id', $customer->id)->firstOrFail();

        TrackingEvent::create([
            'shipment_id' => $shipment->id,
            'event_type' => 'WAYPOINT_CHECKPOINT',
            'status_after_event' => $shipment->current_status,
            'event_time' => now()->addMinute(),
            'location_name' => 'Port Inspection Gate',
            'description' => 'Routine seal audit.',
            'recorded_by_user_id' => $operator->id,
            'is_customer_visible' => true,
        ]);

        $opShow = $this->actingAs($operator)->get(route('shipments.show', $shipment->id));
        $opShow->assertStatus(200);
        $opShow->assertSee('Recorded by:');
        $opShow->assertSee($operator->name);
        $opShow->assertSee('Visible to Customer portal');

        $custShow = $this->actingAs($customer)->get(route('shipments.show', $shipment->id));
        $custShow->assertStatus(200);
        $custShow->assertDontSee('Recorded by:');

        $opDash = $this->actingAs($operator)->get(route('operator.dashboard'));
        $opDash->assertStatus(200);
        $opDash->assertSee('Delay Rate');
    }

    public function test_delay_metadata_severity_thresholds_and_delayed_status_filter_parity(): void
    {
        $operator = User::where('role', 'operator')->firstOrFail();
        $b2b = ServiceLevel::where('code', 'B2B')->firstOrFail();
        $loc1 = Location::firstOrFail();
        $loc2 = Location::skip(1)->firstOrFail();

        // ETA passed 12h ago (current_status still IN_TRANSIT -> should classify MEDIUM and match status=DELAYED filter)
        $lateShipment = Shipment::create([
            'tracking_number' => 'EHG-PHASE3-DELAY-12H',
            'service_level_id' => $b2b->id,
            'destination_type' => 'business_warehouse',
            'origin_location_id' => $loc1->id,
            'destination_location_id' => $loc2->id,
            'sender_business_name' => 'Origin Factory',
            'sender_contact_name' => 'Sender',
            'sender_phone' => '111',
            'sender_address' => 'Street 1',
            'receiver_business_name' => 'Dest Hub',
            'receiver_contact_name' => 'Receiver',
            'receiver_phone' => '222',
            'receiver_address' => 'Street 2',
            'cargo_description' => 'Urgent Components',
            'cargo_weight_tonnes' => 2.0,
            'package_count' => 2,
            'package_type' => 'Pallets',
            'current_status' => 'IN_TRANSIT',
            'original_eta' => now()->subHours(12),
            'eta' => now()->subHours(12),
        ]);

        $meta = $lateShipment->delayMeta();
        $this->assertTrue($meta['is_delayed']);
        $this->assertGreaterThanOrEqual(12, $meta['delay_hours']);
        $this->assertEquals('MEDIUM', $meta['severity']);
        $this->assertStringContainsString('LOW', $meta['threshold_rule']);

        $filteredWeb = $this->actingAs($operator)->get(route('shipments.index', ['status' => 'DELAYED']));
        $filteredWeb->assertStatus(200);
        $filteredWeb->assertSee('EHG-PHASE3-DELAY-12H');

        $token = $operator->createToken('op-api')->plainTextToken;
        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/shipments?status=DELAYED')
            ->assertStatus(200)
            ->assertSee('EHG-PHASE3-DELAY-12H');
    }

    public function test_api_always_returns_clean_json_without_traces_enforces_lifecycle_and_preserves_resolution_notes(): void
    {
        // Calling unknown API route without Accept: application/json must still return JSON (not HTML)
        $unknown = $this->get('/api/nonexistent-endpoint-check');
        $unknown->assertStatus(404)
            ->assertJson(['success' => false]);
        $this->assertStringNotContainsString('"trace"', $unknown->getContent());

        $operator = User::where('role', 'operator')->firstOrFail();
        $token = $operator->createToken('api-hardening')->plainTextToken;

        // emissions endpoint with bad tracking returns clean 404 JSON even without JSON header
        $badEmissions = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->get('/api/v1/shipments/INVALID-TRACK-999/emissions');
        $badEmissions->assertStatus(404)
            ->assertJson(['success' => false, 'message' => 'Shipment not found.']);

        $delivered = Shipment::where('current_status', 'DELIVERED')->first();
        if ($delivered) {
            // Attempting illegal reversal via PUT /api/shipments/{id} fails validation
            $this->withHeader('Authorization', 'Bearer ' . $token)
                ->putJson('/api/shipments/' . $delivered->id, ['current_status' => 'BOOKED'])
                ->assertStatus(422);
        }

        $activeShipment = Shipment::where('current_status', 'IN_TRANSIT')->firstOrFail();
        $excResp = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/shipments/' . $activeShipment->id . '/exceptions', [
                'category' => 'PORT_CONGESTION',
                'description' => 'Crane maintenance wait.',
                'impact_on_eta_hours' => 5,
            ])->assertStatus(201);

        $excId = $excResp->json('data.id');
        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->patchJson('/api/exceptions/' . $excId, ['status' => 'INVESTIGATING'])
            ->assertStatus(200);

        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->patchJson('/api/exceptions/' . $excId, [
                'status' => 'RESOLVED',
                'resolution_notes' => 'Berth cleared by port master after 3h.',
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.status', 'RESOLVED')
            ->assertJsonPath('data.resolution_notes', 'Berth cleared by port master after 3h.');

        $this->assertDatabaseHas('tracking_events', [
            'shipment_id' => $activeShipment->id,
            'event_type' => 'EXCEPTION_RESOLVED',
            'description' => 'Exception resolved: Berth cleared by port master after 3h.. Operations resumed.',
        ]);
    }

    public function test_geocoding_service_does_not_cache_empty_failure_responses(): void
    {
        config([
            'services.geocoding.provider' => 'geoapify',
            'services.geocoding.geoapify_key' => 'test-key',
        ]);

        Http::fakeSequence()
            ->push([], 500)
            ->push([], 500)
            ->push(['results' => [[
                'place_id' => 'geo-1',
                'name' => 'Port of Surabaya',
                'city' => 'Surabaya',
                'country' => 'Indonesia',
                'country_code' => 'id',
                'lat' => -7.21,
                'lon' => 112.73,
            ]]], 200);

        $service = new GeocodingService();
        $first = $service->searchPlaces('Surabaya');
        $this->assertEmpty($first);

        // Second call recovers instead of reading a poisoned empty cache entry
        $second = $service->searchPlaces('Surabaya');
        $this->assertNotEmpty($second);
        $this->assertEquals('Port of Surabaya', $second[0]['name']);
    }

    public function test_create_form_uses_db_emission_factors_and_port_to_port_balanced_routing_omits_final_delivery(): void
    {
        $seaDefault = CarbonEmissionFactor::where('transport_mode', 'sea')->where('is_default', true)->firstOrFail();
        $seaDefault->update(['factor_g_per_tonne_km' => 19.75]);

        $operator = User::where('role', 'operator')->firstOrFail();
        $createResp = $this->actingAs($operator)->get(route('shipments.create'));
        $createResp->assertStatus(200);
        $createResp->assertSee('19.75');

        $portToPort = ServiceLevel::where('code', 'PORT_TO_PORT')->firstOrFail();
        $airports = Location::where('type', 'airport')->take(2)->get();
        if ($airports->count() === 2) {
            $plan = MultimodalRoutingService::planRoute($airports[0], $airports[1], 'balanced', $portToPort, 5.0);
            $this->assertNotEmpty($plan['legs']);
            $lastLeg = end($plan['legs']);
            $this->assertNotEquals('Multimodal Overland Feeder to Destination Terminal', $lastLeg['label']);
        }
    }

    public function test_ensure_admin_command_works_with_excluded_role_fillable(): void
    {
        Artisan::call('ecohorizon:ensure-admin', [
            '--email' => 'bootstrap-admin@ecohorizon.com',
            '--password' => 'StrongPass123!',
            '--name' => 'Bootstrap Admin',
        ]);

        $created = User::where('email', 'bootstrap-admin@ecohorizon.com')->first();
        $this->assertNotNull($created);
        $this->assertEquals('admin', $created->role);
        $this->assertEquals('active', $created->status);
    }
}
