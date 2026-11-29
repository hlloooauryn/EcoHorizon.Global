<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\DeliveryException;
use App\Models\Notification;
use App\Models\Shipment;
use App\Models\SystemSetting;
use App\Models\TrackingEvent;
use App\Models\TransportLeg;
use App\Models\User;
use App\Services\EtaService;
use App\Services\MapTelemetryService;
use App\Services\ShipmentLifecycleService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PhaseTwoComplianceAuditTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_openstreetmap_vector_tile_config_and_sustainability_chart_data(): void
    {
        $mapConfig = MapTelemetryService::frontendMapConfig();
        $this->assertEquals('esri_satellite', $mapConfig['defaultBasemap']);
        $this->assertStringContainsString('tile.openstreetmap.org', $mapConfig['tiles']['vector']);
        $this->assertStringContainsString('OpenStreetMap', $mapConfig['tiles']['vector_attribution']);

        $operator = User::where('role', 'operator')->firstOrFail();
        $response = $this->actingAs($operator)->get(route('sustainability.index'));
        $response->assertStatus(200)
            ->assertSee('sustainabilityModeChart', false)
            ->assertViewHas('modeChartData');
    }

    public function test_security_fixes_leg_ownership_role_aliases_location_search_and_header_escaping(): void
    {
        $shipments = Shipment::has('transportLegs')->take(2)->get();
        $this->assertCount(2, $shipments);
        $shipmentA = $shipments[0];
        $shipmentB = $shipments[1];
        $foreignLegId = $shipmentB->transportLegs()->firstOrFail()->id;

        $operator = User::where('role', 'operator')->firstOrFail();

        // Cross-shipment transport_leg_id must be rejected on Web tracking-events & exceptions
        $this->actingAs($operator)->post(route('tracking-events.store', $shipmentA->id), [
            'event_type' => 'WAYPOINT_CHECKPOINT',
            'new_status' => $shipmentA->current_status,
            'transport_leg_id' => $foreignLegId,
            'event_time' => now()->addMinute()->format('Y-m-d H:i:s'),
            'location_name' => 'Test Checkpoint',
            'description' => 'Cross-shipment leg injection test',
        ])->assertSessionHasErrors('transport_leg_id');

        $this->actingAs($operator)->post(route('exceptions.store', $shipmentA->id), [
            'category' => 'WEATHER_DELAY',
            'severity' => 'medium',
            'transport_leg_id' => $foreignLegId,
            'description' => 'Cross-shipment exception leg injection test',
        ])->assertSessionHasErrors('transport_leg_id');

        // API addTracking & v1 recordEvent must reject foreign transport_leg_id
        $token = $operator->createToken('sec-test')->plainTextToken;
        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson("/api/shipments/{$shipmentA->tracking_number}/tracking", [
                'location_name' => 'Foreign Port',
                'description' => 'Testing API leg binding',
                'transport_leg_id' => $foreignLegId,
            ])->assertStatus(422)->assertJsonValidationErrors('transport_leg_id');

        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson("/api/v1/shipments/{$shipmentA->tracking_number}/events", [
                'event_type' => 'WAYPOINT_CHECKPOINT',
                'new_status' => $shipmentA->current_status,
                'location_name' => 'Foreign Port',
                'description' => 'Testing API v1 event leg binding',
                'transport_leg_id' => $foreignLegId,
            ])->assertStatus(422)->assertJsonValidationErrors('transport_leg_id');

        // Customer must get 403 Forbidden on /locations/search & patchException
        $customer = User::where('role', 'customer')->firstOrFail();
        $this->actingAs($customer)->get('/locations/search?q=Jakarta')->assertStatus(403);

        $exc = DeliveryException::create([
            'shipment_id' => $shipmentA->id,
            'category' => DeliveryException::TYPE_WEATHER_DELAY,
            'status' => DeliveryException::STATUS_OPEN,
            'severity' => 'medium',
            'description' => 'Auth check exception',
            'is_resolved' => false,
        ]);
        $custToken = $customer->createToken('cust-sec')->plainTextToken;
        $this->withHeader('Authorization', 'Bearer ' . $custToken)
            ->patchJson("/api/exceptions/{$exc->id}", ['status' => 'INVESTIGATING'])
            ->assertStatus(403);

        // Policy honors 'staff' alias for operators and 'user' alias for customers
        $staffUser = User::factory()->create(['role' => 'staff', 'status' => 'active']);
        $this->assertTrue($staffUser->can('create', Shipment::class));
        $this->assertTrue($staffUser->can('manageExceptions', $shipmentA));

        $legacyCustomer = User::factory()->create(['role' => 'user', 'status' => 'active']);
        $this->assertFalse($legacyCustomer->can('view', $shipmentA));
        $ownedShipment = Shipment::where('customer_user_id', $customer->id)->firstOrFail();
        $ownedShipment->customer_user_id = $legacyCustomer->id;
        $ownedShipment->save();
        $this->assertTrue($legacyCustomer->can('view', $ownedShipment));

        // Layout app header escaping check
        $this->actingAs($operator);
        $renderedWithUser = view('layouts.app', [
            'header' => '<script>alert(1)</script>',
            'slot' => 'Body',
        ])->render();
        $this->assertStringNotContainsString('<script>alert(1)</script>', $renderedWithUser);
    }

    public function test_customer_portal_filters_visibility_timeline_map_points_and_lifecycle_notifications(): void
    {
        $customer = User::where('role', 'customer')->firstOrFail();
        $owned = Shipment::where('customer_user_id', $customer->id)->with(['originLocation', 'destinationLocation', 'transportLegs'])->firstOrFail();
        $leg = $owned->transportLegs->firstOrFail();

        // Filter on customer dashboard & shipments registry by carrier and delayed status
        $this->actingAs($customer)
            ->get(route('customer.dashboard', ['carrier' => $leg->carrier_name, 'sort' => 'eta_asc']))
            ->assertStatus(200)
            ->assertSee($owned->tracking_number);

        $this->actingAs($customer)
            ->get(route('shipments.index', ['carrier' => $leg->carrier_name, 'origin_location_id' => $owned->origin_location_id]))
            ->assertStatus(200)
            ->assertSee($owned->tracking_number);

        // Internal-only tracking event must be hidden from customer view & telemetry points
        TrackingEvent::create([
            'shipment_id' => $owned->id,
            'event_type' => 'INTERNAL_AUDIT',
            'status_after_event' => $owned->current_status,
            'event_time' => now()->addMinute(),
            'location_name' => 'Internal Compliance Office',
            'latitude' => -6.2,
            'longitude' => 106.8,
            'description' => 'SECRET_INTERNAL_CLEARANCE_NOTE',
            'is_customer_visible' => false,
        ]);

        $this->actingAs($customer)
            ->get(route('shipments.show', $owned->id))
            ->assertStatus(200)
            ->assertDontSee('SECRET_INTERNAL_CLEARANCE_NOTE');

        $telemetry = MapTelemetryService::buildShipmentDetailTelemetry($owned->fresh(['trackingEvents', 'transportLegs.originLocation', 'transportLegs.destinationLocation']), true);
        $this->assertNotEmpty($telemetry['trackingPoints']);
        $descriptions = array_column($telemetry['trackingPoints'], 'description');
        $this->assertNotContains('SECRET_INTERNAL_CLEARANCE_NOTE', $descriptions);

        // Lifecycle transition emits customer notification automatically
        $beforeCount = Notification::where('user_id', $customer->id)->where('shipment_id', $owned->id)->count();
        $owned->current_status = 'BOOKED';
        $owned->save();

        ShipmentLifecycleService::transition($owned, 'PICKED_UP', [
            'event_type' => 'PICKUP',
            'event_time' => now()->addMinutes(5),
            'location_name' => 'Origin Dock A',
            'description' => 'Collected cleanly for customer portal test.',
        ]);

        $this->assertGreaterThan(
            $beforeCount,
            Notification::where('user_id', $customer->id)->where('shipment_id', $owned->id)->count()
        );
    }

    public function test_operator_strict_sequential_lifecycle_chronological_guard_and_exception_flow(): void
    {
        $operator = User::where('role', 'operator')->firstOrFail();
        $this->actingAs($operator);

        // Operator dashboard displays Delivered KPI and status Chart.js canvas
        $this->get(route('operator.dashboard'))
            ->assertStatus(200)
            ->assertSee('operatorStatusChart', false)
            ->assertSee(__('Delivered'));

        $baseShipment = Shipment::firstOrFail();

        // Strict lifecycle blocks CREATED -> IN_TRANSIT directly
        $fresh = $baseShipment->replicate();
        $fresh->tracking_number = 'EHG-STRICT-' . random_int(10000, 99999);
        $fresh->current_status = 'CREATED';
        $fresh->save();

        $caughtSkip = false;
        try {
            ShipmentLifecycleService::transition($fresh, 'IN_TRANSIT', [
                'event_time' => now(),
                'location_name' => 'Skipping Hub',
            ]);
        } catch (ValidationException) {
            $caughtSkip = true;
        }
        $this->assertTrue($caughtSkip, 'Skipping CREATED -> IN_TRANSIT must fail.');

        // Chronological guard blocks backdated event_time
        ShipmentLifecycleService::transition($fresh, 'BOOKED', [
            'event_type' => 'BOOKED',
            'event_time' => now(),
            'location_name' => 'Booking Desk',
        ]);

        $caughtBackdate = false;
        try {
            ShipmentLifecycleService::transition($fresh, 'PICKED_UP', [
                'event_type' => 'PICKUP',
                'event_time' => now()->subHour(),
                'location_name' => 'Backdated Pickup',
            ]);
        } catch (ValidationException) {
            $caughtBackdate = true;
        }
        $this->assertTrue($caughtBackdate, 'Backdated tracking event_time must be rejected.');

        // Web TrackingEvent auto-fills coordinates from origin/leg when left empty
        $this->post(route('tracking-events.store', $fresh->id), [
            'event_type' => 'PICKUP',
            'new_status' => 'PICKED_UP',
            'event_time' => now()->addMinutes(5)->format('Y-m-d H:i:s'),
            'location_name' => 'Jakarta Origin Port',
            'description' => 'Coordinates should auto-populate cleanly.',
        ])->assertRedirect();

        $pickedUpEvent = $fresh->trackingEvents()->where('event_type', 'PICKUP')->reorder('id', 'desc')->firstOrFail();
        $this->assertNotNull($pickedUpEvent->latitude);
        $this->assertNotNull($pickedUpEvent->longitude);

        // Sequential Exception workflow rejects direct OPEN -> RESOLVED, enforces OPEN -> INVESTIGATING -> RESOLVED
        $shipmentForExc = Shipment::where('current_status', 'IN_TRANSIT')->firstOrFail();
        $this->post(route('exceptions.store', $shipmentForExc->id), [
            'category' => 'MISROUTED',
            'severity' => 'high',
            'description' => 'Feeder diverted to wrong berth.',
            'impact_on_eta_hours' => 12,
        ])->assertRedirect();

        $exception = DeliveryException::where('shipment_id', $shipmentForExc->id)->latest('id')->firstOrFail();
        $this->assertEquals('MISROUTED', $exception->category);
        $this->assertEquals(DeliveryException::STATUS_OPEN, $exception->status);

        $this->post(route('exceptions.resolve', $exception->id), [
            'resolution_notes' => 'Trying to bypass investigation',
            'resume_status' => 'IN_TRANSIT',
        ])->assertSessionHas('error');

        $exception->refresh();
        $this->assertFalse($exception->is_resolved);

        $this->post(route('exceptions.investigate', $exception->id))->assertRedirect();
        $exception->refresh();
        $this->assertEquals(DeliveryException::STATUS_INVESTIGATING, $exception->status);

        $this->post(route('exceptions.resolve', $exception->id), [
            'resolution_notes' => 'Reroute corrected after investigation.',
            'resume_status' => 'IN_TRANSIT',
        ])->assertRedirect();

        $exception->refresh();
        $this->assertTrue($exception->is_resolved);
        $this->assertEquals(DeliveryException::STATUS_RESOLVED, $exception->status);
    }

    public function test_admin_delay_threshold_config_and_audit_log_diff_inspection(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();

        $this->actingAs($admin)->put(route('admin.delay-thresholds.update'), [
            'delay_grace_hours' => 5,
            'delay_low_max_hours' => 4,
            'delay_medium_max_hours' => 12,
            'delay_high_max_hours' => 36,
        ])->assertRedirect(route('admin.delay-thresholds.edit'));

        $thresholds = SystemSetting::delayThresholds();
        $this->assertEquals(5, $thresholds['delay_grace_hours']);
        $this->assertEquals(4, $thresholds['delay_low_max_hours']);

        $etaService = new EtaService();
        $this->assertEquals('LOW', $etaService->classifySeverity(4));
        $this->assertEquals('MEDIUM', $etaService->classifySeverity(5));
        $this->assertEquals('HIGH', $etaService->classifySeverity(24));
        $this->assertEquals('CRITICAL', $etaService->classifySeverity(48));

        // 3 hours overdue stays within 5h grace window
        $template = Shipment::firstOrFail();
        $withinGrace = $template->replicate();
        $withinGrace->tracking_number = 'EHG-GRACE-' . random_int(1000, 9999);
        $withinGrace->current_status = 'IN_TRANSIT';
        $withinGrace->original_eta = now()->subHours(3);
        $withinGrace->eta = now()->subHours(3);
        $this->assertFalse($withinGrace->isDelayed());

        // 7 hours overdue exceeds 5h grace window
        $pastGrace = $template->replicate();
        $pastGrace->tracking_number = 'EHG-LATE-' . random_int(1000, 9999);
        $pastGrace->current_status = 'IN_TRANSIT';
        $pastGrace->original_eta = now()->subHours(7);
        $pastGrace->eta = now()->subHours(7);
        $this->assertTrue($pastGrace->isDelayed());

        // Verify Audit Logs page renders Target Entity and changed fields diff
        $auditLog = AuditLog::where('action', 'UPDATE_DELAY_THRESHOLD')->latest('id')->firstOrFail();
        $this->actingAs($admin)
            ->get(route('admin.audit-logs.index', ['action' => 'UPDATE_DELAY_THRESHOLD']))
            ->assertStatus(200)
            ->assertSee($auditLog->shortAuditableLabel())
            ->assertSee('delay_grace_hours')
            ->assertSee('Inspect Changed Data');
    }
}
