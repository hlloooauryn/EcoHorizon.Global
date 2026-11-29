<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\CarbonEmissionFactorSeeder;
use Database\Seeders\LocationSeeder;
use Database\Seeders\ServiceLevelSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class PortalSubdomainIsolationTest extends TestCase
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

    public function test_subdomains_use_distinct_host_only_session_cookies(): void
    {
        $adminHome = $this->get('http://admin.localhost/');
        $adminHome->assertRedirect('/login');
        $this->assertSame('ecohorizon_admin_session', config('session.cookie'));
        $this->assertNull(config('session.domain'));

        $operatorHome = $this->get('http://operator.localhost/');
        $operatorHome->assertRedirect('/login');
        $this->assertSame('ecohorizon_operator_session', config('session.cookie'));
        $this->assertNull(config('session.domain'));

        $rootHome = $this->get('http://localhost/');
        $rootHome->assertStatus(200)
            ->assertSee('Open Customer Portal')
            ->assertDontSee('Open Operations Desk');
        $this->assertSame('ecohorizon_customer_session', config('session.cookie'));
        $this->assertNull(config('session.domain'));

        $vercelAdminLogin = $this->get('https://eco-horizon-admin.vercel.app/login');
        $vercelAdminLogin->assertStatus(200)
            ->assertSee('https://eco-horizon-global.vercel.app/')
            ->assertDontSee('https://eco-horizon-.vercel.app');
        $this->assertSame('ecohorizon_admin_session', config('session.cookie'));

        $vercelOperatorLogin = $this->get('https://eco-horizon-operator.vercel.app/login');
        $vercelOperatorLogin->assertStatus(200)
            ->assertSee('https://eco-horizon-global.vercel.app/');
        $this->assertSame('ecohorizon_operator_session', config('session.cookie'));

        $vercelCustomerHome = $this->get('https://eco-horizon-global.vercel.app/');
        $vercelCustomerHome->assertStatus(200);
        $this->assertSame('ecohorizon_customer_session', config('session.cookie'));
    }

    public function test_subdomain_rejects_other_role_credentials_with_neutral_error(): void
    {
        $responseOpOnAdmin = $this->from('http://admin.localhost/login')->post('http://admin.localhost/login', [
            'email' => 'operator@ecohorizon.com',
            'password' => 'password123',
        ]);
        $responseOpOnAdmin->assertSessionHasErrors('email');
        $this->assertGuest();

        $responseAdminOnLanding = $this->from('http://localhost/login')->post('http://localhost/login', [
            'email' => 'admin@ecohorizon.com',
            'password' => 'password123',
        ]);
        $responseAdminOnLanding->assertSessionHasErrors('email');
        $this->assertGuest();

        $responseOpOnVercelLanding = $this->from('https://eco-horizon-global.vercel.app/login')->post('https://eco-horizon-global.vercel.app/login', [
            'email' => 'operator@ecohorizon.com',
            'password' => 'password123',
        ]);
        $responseOpOnVercelLanding->assertSessionHasErrors('email');
        $this->assertGuest();

        $responseCustOnOperator = $this->from('https://eco-horizon-operator.vercel.app/login')->post('https://eco-horizon-operator.vercel.app/login', [
            'email' => 'customer@globalcargo.com',
            'password' => 'password123',
        ]);
        $responseCustOnOperator->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_matching_role_can_authenticate_on_its_own_subdomain(): void
    {
        $adminLogin = $this->post('http://admin.localhost/login', [
            'email' => 'admin@ecohorizon.com',
            'password' => 'password123',
        ]);
        $adminLogin->assertRedirect('http://admin.localhost/admin/dashboard');
        $this->assertAuthenticated();
        auth()->logout();
        $this->flushSession();

        $vercelAdminLogin = $this->post('https://eco-horizon-admin.vercel.app/login', [
            'email' => 'admin@ecohorizon.com',
            'password' => 'password123',
        ]);
        $vercelAdminLogin->assertRedirect('https://eco-horizon-admin.vercel.app/admin/dashboard');
        $this->assertAuthenticated();
        auth()->logout();
        $this->flushSession();

        $operatorLogin = $this->post('https://eco-horizon-operator.vercel.app/login', [
            'email' => 'operator@ecohorizon.com',
            'password' => 'password123',
        ]);
        $operatorLogin->assertRedirect('https://eco-horizon-operator.vercel.app/operator/dashboard');
        $this->assertAuthenticated();
        auth()->logout();
        $this->flushSession();

        $customerLogin = $this->post('https://eco-horizon-global.vercel.app/login', [
            'email' => 'customer@globalcargo.com',
            'password' => 'password123',
        ]);
        $customerLogin->assertRedirect('https://eco-horizon-global.vercel.app/customer/dashboard');
        $this->assertAuthenticated();
    }

    public function test_admin_root_redirects_logged_in_admin_to_control_tower(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();
        $operator = User::where('role', 'operator')->firstOrFail();

        $this->actingAs($admin)->get('http://admin.localhost/')->assertRedirect('/admin/dashboard');
        $this->actingAs($operator)->get('https://eco-horizon-operator.vercel.app/')->assertRedirect('/operator/dashboard');

        // Guest visiting /register or /track* on Admin/Operator host goes to public Customer landing domain
        auth()->logout();
        $this->flushSession();

        $this->get('https://eco-horizon-admin.vercel.app/register')
            ->assertRedirect('https://eco-horizon-global.vercel.app/register');
        $this->get('https://eco-horizon-operator.vercel.app/track/EHG-20261127-JKTSIN')
            ->assertRedirect('https://eco-horizon-global.vercel.app/track/EHG-20261127-JKTSIN');

        // Authenticated Operator using /track stays inside Operator's internal /tracking console
        $this->actingAs($operator)
            ->get('https://eco-horizon-operator.vercel.app/track/EHG-20261127-JKTSIN')
            ->assertRedirect('https://eco-horizon-operator.vercel.app/tracking/EHG-20261127-JKTSIN');
    }

    public function test_csrf_refresh_endpoint_and_graceful_token_mismatch_handling(): void
    {
        $refresh = $this->getJson('http://operator.localhost/csrf-refresh');
        $refresh->assertStatus(200)->assertJsonStructure(['token']);

        Route::post('/_test-419-probe', function () {
            throw new TokenMismatchException('CSRF token mismatch.');
        })->middleware('web');

        $staleSubmit = $this->from('http://operator.localhost/login')
            ->post('http://operator.localhost/_test-419-probe', [
                'email' => 'operator@ecohorizon.com',
            ]);

        $staleSubmit->assertRedirect('http://operator.localhost/login');
        $staleSubmit->assertSessionHas('error');

        $staleJson = $this->postJson('http://operator.localhost/_test-419-probe', []);
        $staleJson->assertStatus(419)->assertJsonStructure(['message', 'csrf_token']);
    }

    public function test_single_domain_production_host_stays_on_same_host_without_localhost_redirect(): void
    {
        config(['services.portal.subdomain_isolation' => 'auto']);
        config(['services.portal.root_domain' => null]);

        $login = $this->post('https://ecohorizon.up.railway.app/login', [
            'email' => 'operator@ecohorizon.com',
            'password' => 'password123',
        ]);

        $login->assertRedirect('https://ecohorizon.up.railway.app/operator/dashboard');
        $this->assertAuthenticated();
    }
}
