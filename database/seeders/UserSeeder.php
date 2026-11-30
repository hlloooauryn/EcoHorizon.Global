<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $defaultPassword = Hash::make(config('auth.sample_passwords.default', 'password123'));

        $accounts = [
            ['email' => 'admin@ecohorizon.com', 'name' => 'Alexander Vance', 'role' => 'admin', 'company_name' => 'EcoHorizon Global HQ', 'phone' => '+62 21 5550 1201'],
            ['email' => 'operator@ecohorizon.com', 'name' => 'Sarah Jenkins', 'role' => 'operator', 'company_name' => 'EcoHorizon Operations Hub', 'phone' => '+62 21 5550 1202'],
            ['email' => 'customer@globalcargo.com', 'name' => 'Budi Pratama', 'role' => 'customer', 'company_name' => 'PT Nusantara Global Export', 'phone' => '+62 812 3456 7890'],
            ['email' => 'buyer@bavariaindustries.de', 'name' => 'Klaus Schneider', 'role' => 'customer', 'company_name' => 'Bavaria Automotive GmbH', 'phone' => '+49 89 2345 6789'],
            ['email' => 'apac.logistics@samsung-logistics.com', 'name' => 'Min-jun Kim', 'role' => 'customer', 'company_name' => 'Samsung High-Tech Logistics', 'phone' => '+82 2 2255 0114'],
            ['email' => 'freight@tesla-europe.com', 'name' => 'Elena Richter', 'role' => 'customer', 'company_name' => 'Tesla Motors Gigafactory Berlin', 'phone' => '+49 30 5566 7788'],
            ['email' => 'supply-chain@apple-ops.com', 'name' => 'Marcus Sterling', 'role' => 'customer', 'company_name' => 'Apple Supply Chain Operations', 'phone' => '+1 408 996 1010'],
            ['email' => 'distribution@ukbiopharma.com', 'name' => 'Arthur Pendelton', 'role' => 'customer', 'company_name' => 'UK BioPharma Global Distribution', 'phone' => '+44 20 7946 0912'],
            ['email' => 'procurement@emiratesluxury.com', 'name' => 'Rashid Al-Maktoum', 'role' => 'customer', 'company_name' => 'Emirates Luxury Goods Ltd', 'phone' => '+971 4 362 7700'],
            ['email' => 'logistica@latam-commodities.com', 'name' => 'Rodrigo Silva', 'role' => 'customer', 'company_name' => 'LatAm Agro-Industrial S.A.', 'phone' => '+55 11 3844 5500'],
        ];

        foreach ($accounts as $account) {
            $user = User::firstOrNew(['email' => $account['email']]);
            if (!$user->exists) {
                $user->forceFill([
                    'name' => $account['name'],
                    'password' => $defaultPassword,
                    'role' => $account['role'],
                    'company_name' => $account['company_name'],
                    'phone' => $account['phone'],
                    'status' => 'active',
                ])->save();
            }
        }
    }
}
