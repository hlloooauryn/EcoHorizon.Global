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

class OperatorCustomerDashboardAlignmentTest extends TestCase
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

    public function test_operator_dashboard_renders_with_real_metrics_and_map_routes()
    {
        $operator = User::where('role', 'operator')->first();
        $customer = User::where('role', 'customer')->first();
        $origin = Location::first();
        $dest = Location::skip(1)->first();
        $serviceLevel = ServiceLevel::first();

        // Create a test shipment
        Shipment::create([
            'tracking_number' => 'EHG-TEST-OP-001',
            'customer_user_id' => $customer->id,
            'sender_business_name' => 'PT Bio Farma Global',
            'sender_contact_name' => 'Dr. Haryanto',
            'sender_phone' => '+628123456789',
            'sender_address' => 'Jl. Pasteur No. 28, Bandung',
            'receiver_business_name' => 'Bavaria Health Logistics',
            'receiver_contact_name' => 'Klaus Schmidt',
            'receiver_phone' => '+4989123456',
            'receiver_address' => 'Industriestrasse 10, Munich',
            'origin_location_id' => $origin->id,
            'destination_location_id' => $dest->id,
            'service_level_id' => $serviceLevel->id,
            'current_status' => 'IN_TRANSIT',
            'cargo_description' => 'Precision Medical Instruments',
            'cargo_weight_tonnes' => 2.5,
            'cargo_volume_cbm' => 6.0,
            'special_instructions' => 'FRAGILE',
            'total_distance_km' => 1200.0,
            'total_estimated_co2e_kg' => 45.2,
            'destination_type' => 'warehouse',
        ]);

        $response = $this->actingAs($operator)->get('/operator/dashboard');
        $response->assertStatus(200);
        $response->assertSee('Logistics Operations & Dispatch Cockpit');
        $response->assertSee('Actionable Queues');
        $response->assertSee('operatorDashboardMap');
    }

    public function test_customer_dashboard_renders_with_customer_specific_map_and_handling_badges()
    {
        $customer = User::where('role', 'customer')->first();
        $origin = Location::first();
        $dest = Location::skip(1)->first();
        $serviceLevel = ServiceLevel::first();

        Shipment::create([
            'tracking_number' => 'EHG-TEST-CUST-001',
            'customer_user_id' => $customer->id,
            'sender_business_name' => 'Tokyo Precision Tech',
            'sender_contact_name' => 'Kenji Tanaka',
            'sender_phone' => '+81312345678',
            'sender_address' => 'Chiyoda-ku, Tokyo',
            'receiver_business_name' => 'Munich Distribution AG',
            'receiver_contact_name' => 'Hans Gruber',
            'receiver_phone' => '+4989654321',
            'receiver_address' => 'Sendlinger Str. 12, Munich',
            'origin_location_id' => $origin->id,
            'destination_location_id' => $dest->id,
            'service_level_id' => $serviceLevel->id,
            'current_status' => 'IN_TRANSIT',
            'cargo_description' => 'Delicate Electronic Components',
            'cargo_weight_tonnes' => 1.2,
            'cargo_volume_cbm' => 3.0,
            'special_instructions' => 'FRAGILE | KEEP_DRY',
            'total_distance_km' => 850.0,
            'total_estimated_co2e_kg' => 32.1,
            'destination_type' => 'warehouse',
        ]);

        $response = $this->actingAs($customer)->get('/customer/dashboard');
        $response->assertStatus(200);
        $response->assertSee('My Freight Radar');
        $response->assertSee('customerDashboardMap');
        $response->assertSee('Fragile');
        $response->assertSee('Keep Dry');
    }

    public function test_operator_reports_page_and_csv_export()
    {
        $operator = User::where('role', 'operator')->first();

        $response = $this->actingAs($operator)->get('/operator/reports');
        $response->assertStatus(200);
        $response->assertSee('Operational Dispatch & SLA Performance Report');
        $response->assertSee('EcoHorizon Global');

        $csvResponse = $this->actingAs($operator)->get('/operator/reports/export-csv');
        $csvResponse->assertStatus(200);
        $this->assertStringContainsString('text/csv', $csvResponse->headers->get('Content-Type'));
        $this->assertStringContainsString('attachment;', $csvResponse->headers->get('Content-Disposition'));
    }

    public function test_customer_reports_page_and_csv_export()
    {
        $customer = User::where('role', 'customer')->first();

        $response = $this->actingAs($customer)->get('/customer/reports');
        $response->assertStatus(200);
        $response->assertSee('Freight & ESG Carbon Statement');
        $response->assertSee('Enterprise Carbon Stewardship Certificate');

        $csvResponse = $this->actingAs($customer)->get('/customer/reports/export-csv');
        $csvResponse->assertStatus(200);
        $this->assertStringContainsString('text/csv', $csvResponse->headers->get('Content-Type'));
    }

    public function test_customer_cannot_access_operator_reports()
    {
        $customer = User::where('role', 'customer')->first();

        $response = $this->actingAs($customer)->get('/operator/reports');
        $response->assertStatus(403);
    }

    public function test_sidebar_reports_link_routes_correctly_per_role()
    {
        $admin = User::where('role', 'admin')->first();
        $operator = User::where('role', 'operator')->first();
        $customer = User::where('role', 'customer')->first();

        // Admin sidebar should link to admin audit-logs
        $adminResp = $this->actingAs($admin)->get('/admin/dashboard');
        $adminResp->assertSee(route('admin.audit-logs.index'));

        // Operator sidebar should link to operator reports
        $opResp = $this->actingAs($operator)->get('/operator/dashboard');
        $opResp->assertSee(route('operator.reports.index'));

        // Customer sidebar should link to customer reports
        $custResp = $this->actingAs($customer)->get('/customer/dashboard');
        $custResp->assertSee(route('customer.reports.index'));
    }
}
