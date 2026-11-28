<?php

namespace Database\Seeders;

use App\Models\Customer;
use Illuminate\Database\Seeder;

class CustomerSeeder extends Seeder
{
    public function run(): void
    {
        $customers = [
            [
                'name' => 'Budi Santoso',
                'phone' => '081234567890',
                'address' => 'Jl. MT Haryono No. 15, Balikpapan',
                'type' => 'umum',
                'notes' => 'Pewangi lavender, pakaian dipisah warna gelap',
            ],
            [
                'name' => 'Siti Nurhaliza',
                'phone' => '082155667788',
                'address' => 'Perum Wika Blok A2, Balikpapan',
                'type' => 'member',
                'notes' => 'Member loyal sejak 2025, minta gantungan kemeja',
            ],
            [
                'name' => 'Hotel Grand Senyiur',
                'phone' => '081199887766',
                'address' => 'Jl. ARS Muhammad No. 7, Balikpapan',
                'type' => 'korporat',
                'notes' => 'Linen dan sprei kamar hotel, faktur bulanan',
            ],
            [
                'name' => 'Ahmad Fauzi',
                'phone' => '085244332211',
                'address' => 'Jl. Dr. Soetomo No. 8, Samarinda',
                'type' => 'umum',
                'notes' => 'Cuci sepatu sneakers',
            ],
        ];

        foreach ($customers as $c) {
            Customer::firstOrCreate(['phone' => $c['phone']], $c);
        }
    }
}
