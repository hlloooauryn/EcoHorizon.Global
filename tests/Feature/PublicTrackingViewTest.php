<?php

namespace Tests\Feature;

use App\Models\Shipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicTrackingViewTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_public_tracking_page_renders_with_multimodal_journey_and_map_data(): void
    {
        $response = $this->get('/track/EHG-20261110-JKTRTM');

        $response->assertStatus(200);
        $response->assertSee('EHG-20261110-JKTRTM');
        $response->assertSee('Door-to-Port');
        $response->assertSee('Tanjung Priok');
        $response->assertSee('Singapore');
        $response->assertSee('Rotterdam');
        $response->assertSee('Carbon Accounting Methodology');
    }

    public function test_public_tracking_page_renders_exception_details(): void
    {
        $response = $this->get('/track/EHG-20261116-SINHAM');

        $response->assertStatus(200);
        $response->assertSee('EHG-20261116-SINHAM');
        $response->assertSee('Adverse Weather Disruption');
    }

    public function test_public_tracking_search_redirects_to_shipment(): void
    {
        $response = $this->get('/track-search?tracking_number=EHG-20261119-PUSSYD');

        $response->assertRedirect('/track/EHG-20261119-PUSSYD');
    }

    public function test_sustainability_dashboard_renders_for_authenticated_users(): void
    {
        $customer = User::where('email', 'customer@globalcargo.com')->first();

        $response = $this->actingAs($customer)->get('/sustainability');

        $response->assertStatus(200);
        $response->assertSee('Sustainability');
        $response->assertSee('GLEC Framework v3.0');
    }
}
