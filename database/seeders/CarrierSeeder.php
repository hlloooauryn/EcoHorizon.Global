<?php

namespace Database\Seeders;

use App\Models\Carrier;
use Illuminate\Database\Seeder;

class CarrierSeeder extends Seeder
{
    public function run(): void
    {
        $carriers = [
            [
                'name' => 'Ocean Network Express (ONE)',
                'code' => 'ONE',
                'transport_mode' => 'sea',
                'contact_email' => 'operations@one-line.com',
                'contact_phone' => '+65 6899 1000',
                'website' => 'https://www.one-line.com',
                'is_active' => true,
            ],
            [
                'name' => 'Maersk Line Global',
                'code' => 'MAEU',
                'transport_mode' => 'sea',
                'contact_email' => 'liner@maersk.com',
                'contact_phone' => '+45 3363 3363',
                'website' => 'https://www.maersk.com',
                'is_active' => true,
            ],
            [
                'name' => 'COSCO Shipping Lines',
                'code' => 'COSU',
                'transport_mode' => 'sea',
                'contact_email' => 'cs@coscoshipping.com',
                'contact_phone' => '+86 21 6596 6666',
                'website' => 'https://lines.coscoshipping.com',
                'is_active' => true,
            ],
            [
                'name' => 'Garuda Indonesia Cargo',
                'code' => 'GIA',
                'transport_mode' => 'air',
                'contact_email' => 'cargo@garuda-indonesia.com',
                'contact_phone' => '+62 21 2351 9999',
                'website' => 'https://cargo.garuda-indonesia.com',
                'is_active' => true,
            ],
            [
                'name' => 'Lufthansa Cargo AG',
                'code' => 'LH',
                'transport_mode' => 'air',
                'contact_email' => 'booking@lufthansa-cargo.com',
                'contact_phone' => '+49 69 6960',
                'website' => 'https://lufthansa-cargo.com',
                'is_active' => true,
            ],
            [
                'name' => 'Emirates SkyCargo',
                'code' => 'EK',
                'transport_mode' => 'air',
                'contact_email' => 'skycargo@emirates.com',
                'contact_phone' => '+971 600 555555',
                'website' => 'https://www.skycargo.com',
                'is_active' => true,
            ],
            [
                'name' => 'DB Schenker EuroConnect',
                'code' => 'SCHENKER',
                'transport_mode' => 'land',
                'contact_email' => 'europe.road@dbschenker.com',
                'contact_phone' => '+49 201 8781 0',
                'website' => 'https://www.dbschenker.com',
                'is_active' => true,
            ],
            [
                'name' => 'Aramex Freight Heavy Fleet',
                'code' => 'ARMX',
                'transport_mode' => 'land',
                'contact_email' => 'support@aramex.com',
                'contact_phone' => '+971 4 503 1111',
                'website' => 'https://www.aramex.com',
                'is_active' => true,
            ],
            [
                'name' => 'Swift Transportation Intermodal',
                'code' => 'SWFT',
                'transport_mode' => 'land',
                'contact_email' => 'dispatch@swifttrans.com',
                'contact_phone' => '+1 800 800 2200',
                'website' => 'https://www.swifttrans.com',
                'is_active' => true,
            ],
        ];

        foreach ($carriers as $carrier) {
            Carrier::updateOrCreate(['code' => $carrier['code']], $carrier);
        }
    }
}
