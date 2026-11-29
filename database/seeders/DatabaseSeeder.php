<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     * Production environments seed MasterReferenceSeeder plus an env-configured
     * initial Admin account unless SEED_DEMO_ON_EMPTY=true is explicitly set.
     */
    public function run(): void
    {
        $this->call(MasterReferenceSeeder::class);

        $seedDemo = app()->environment(['local', 'testing'])
            || filter_var(env('SEED_DEMO_ON_EMPTY', false), FILTER_VALIDATE_BOOLEAN);

        if ($seedDemo) {
            $this->call(DemoSampleSeeder::class);
            return;
        }

        if (User::where('role', 'admin')->doesntExist()) {
            Artisan::call('ecohorizon:ensure-admin');
        }
    }
}
