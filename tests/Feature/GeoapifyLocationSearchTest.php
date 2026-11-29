<?php

namespace Tests\Feature;

use App\Models\Location;
use App\Models\User;
use Database\Seeders\CarbonEmissionFactorSeeder;
use Database\Seeders\LocationSeeder;
use Database\Seeders\ServiceLevelSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GeoapifyLocationSearchTest extends TestCase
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

    public function test_locations_search_merges_local_db_and_geoapify_without_rail_types(): void
    {
        config([
            'services.geocoding.provider' => 'geoapify',
            'services.geocoding.geoapify_key' => 'test_geoapify_key',
        ]);

        Http::fake([
            'api.geoapify.com/*' => Http::response([
                'results' => [
                    [
                        'place_id' => 'geo_malahayati_1',
                        'name' => 'Pelabuhan Malahayati',
                        'formatted' => 'Pelabuhan Malahayati, Aceh Besar, Aceh, Indonesia',
                        'city' => 'Aceh Besar',
                        'state' => 'Aceh',
                        'country' => 'Indonesia',
                        'country_code' => 'id',
                        'lat' => 5.5955,
                        'lon' => 95.5122,
                        'result_type' => 'amenity',
                        'category' => 'transport.port',
                    ],
                    [
                        'place_id' => 'geo_makassar_1',
                        'name' => 'Makassar',
                        'formatted' => 'Makassar, South Sulawesi, Indonesia',
                        'city' => 'Makassar',
                        'state' => 'South Sulawesi',
                        'country' => 'Indonesia',
                        'country_code' => 'id',
                        'lat' => -5.1477,
                        'lon' => 119.4327,
                        'result_type' => 'city',
                        'category' => 'populated_place.city',
                    ],
                ],
            ], 200),
        ]);

        $operator = User::where('role', 'operator')->firstOrFail();

        $res = $this->actingAs($operator)->getJson('/locations/search?q=Malahayati');
        $res->assertStatus(200)
            ->assertJsonStructure(['local', 'external', 'provider'])
            ->assertJsonPath('external.0.name', 'Pelabuhan Malahayati')
            ->assertJsonPath('external.0.country_code', 'IDN')
            ->assertJsonPath('external.1.type', 'inland_hub');
    }

    public function test_operator_can_resolve_external_map_place_into_locations_table_and_customer_is_forbidden(): void
    {
        $customer = User::where('role', 'customer')->firstOrFail();
        $operator = User::where('role', 'operator')->firstOrFail();

        $payload = [
            'name' => 'Pelabuhan Soekarno-Hatta Makassar',
            'type' => 'seaport',
            'address' => 'Jl. Nusantara No. 1, Makassar, Indonesia',
            'city' => 'Makassar',
            'state' => 'South Sulawesi',
            'country' => 'Indonesia',
            'country_code' => 'IDN',
            'latitude' => -5.1155,
            'longitude' => 119.4188,
        ];

        $this->actingAs($customer)->postJson('/locations/resolve', $payload)->assertStatus(403);

        $created = $this->actingAs($operator)->postJson('/locations/resolve', $payload);
        $created->assertStatus(201)->assertJsonPath('location.name', 'Pelabuhan Soekarno-Hatta Makassar');
        $createdId = $created->json('location.id');

        // Resolving again returns the same persisted location record without duplicating
        $reused = $this->actingAs($operator)->postJson('/locations/resolve', $payload);
        $reused->assertStatus(200)->assertJsonPath('location.id', $createdId);

        $this->assertDatabaseHas('locations', [
            'id' => $createdId,
            'city' => 'Makassar',
            'type' => 'seaport',
        ]);
    }
}
