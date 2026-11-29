<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DemoSampleSeeder extends Seeder
{
    /**
     * Seed optional development/testing sample accounts, consignments, and notifications.
     */
    public function run(): void
    {
        $this->call([
            UserSeeder::class,
            ShipmentSeeder::class,
            NotificationSeeder::class,
        ]);
    }
}
