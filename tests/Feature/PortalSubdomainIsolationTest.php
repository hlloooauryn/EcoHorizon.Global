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
        $operatorHome->assertStatus(200);
        $this->assertSame('ecohorizon_operator_session', config('session.cookie'));
        $this->assertNull(config('session.domain'));

        $customerHome = $this->get('http://customer.localhost/');
        $customerHome->assertStatus(200);
        $this->assertSame('ecohorizon_customer_session', config('session.cookie'));
        $this->assertNull(config('session.domain'));

        $rootHome = $this->get('http://localhost/');
        $rootHome->assertStatus(200);
        $this->assertNotSame('ecohorizon_admin_session', config('session.cookie'));
        $this->assertNotSame('ecohorizon_operator_session', config('session.cookie'));
        $this->assertNotSame('ecohorizon_customer_session', config('session.cookie'));
        $this->assertNull(config('session.domain'));
    }

    public function test_subdomain_rejects_other_role_credentials_with_neutral_error(): void
    {
        $responseOpOnAdmin = $this->from('http://admin.localhost/login')->post('http://admin.localhost/login', [
            'email' => 'operator@ecohorizon.com',
            'password' => 'password123',
        ]);
        $responseOpOnAdmin->assertSessionHasErrors('email');
        $this->assertGuest();

        $responseAdminOnCustomer = $this->from('http://customer.localhost/login')->post('http://customer.localhost/login', [
            'email' => 'admin@ecohorizon.com',
            'password' => 'password123',
        ]);
        $responseAdminOnCustomer->assertSessionHasErrors('email');
        $this->assertGuest();

        $responseCustOnOperator = $this->from('http://operator.localhost/login')->post('http://operator.localhost/login', [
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

        $operatorLogin = $this->post('http://operator.localhost/login', [
            'email' => 'operator@ecohorizon.com',
            'password' => 'password123',
        ]);
        $operatorLogin->assertRedirect('http://operator.localhost/operator/dashboard');
        $this->assertAuthenticated();
        auth()->logout();
        $this->flushSession();

        $customerLogin = $this->post('http://customer.localhost/login', [
            'email' => 'customer@globalcargo.com',
            'password' => 'password123',
        ]);
        $customerLogin->assertRedirect('http://customer.localhost/customer/dashboard');
        $this->assertAuthenticated();
    }

    public function test_admin_root_redirects_logged_in_admin_to_control_tower(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();

        $response = $this->actingAs($admin)->get('http://admin.localhost/');
        $response->assertRedirect('/admin/dashboard');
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
