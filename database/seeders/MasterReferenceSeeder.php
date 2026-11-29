<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class MasterReferenceSeeder extends Seeder
{
    /**
     * Seed production-safe reference master data (carriers, service levels, locations, emission factors).
     */
    public function run(): void
    {
        $this->call([
            CarrierSeeder::class,
            ServiceLevelSeeder::class,
            LocationSeeder::class,
            CarbonEmissionFactorSeeder::class,
        ]);
    }
}
