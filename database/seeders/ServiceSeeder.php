<?php

namespace Database\Seeders;

use App\Models\Service;
use App\Models\ServiceCategory;
use Illuminate\Database\Seeder;

class ServiceSeeder extends Seeder
{
    public function run(): void
    {
        $catKiloan = ServiceCategory::where('name', 'Kiloan')->first();
        $catSatuan = ServiceCategory::where('name', 'Satuan')->first();
        $catSepatu = ServiceCategory::where('name', 'Sepatu')->first();
        $catKarpet = ServiceCategory::where('name', 'Karpet')->first();

        $services = [
            // Kiloan
            [
                'category_id' => $catKiloan->id,
                'code' => 'KLO-REG',
                'name' => 'Cuci Komplit Reguler',
                'unit' => 'kg',
                'base_price' => 7000,
                'minimum_quantity' => 2.000,
                'quantity_step' => 0.500,
                'estimated_hours' => 48,
                'is_active' => true,
            ],
            [
                'category_id' => $catKiloan->id,
                'code' => 'KLO-EXP',
                'name' => 'Cuci Komplit Express 1 Hari',
                'unit' => 'kg',
                'base_price' => 12000,
                'minimum_quantity' => 1.000,
                'quantity_step' => 0.500,
                'estimated_hours' => 24,
                'is_active' => true,
            ],
            [
                'category_id' => $catKiloan->id,
                'code' => 'KLO-STR',
                'name' => 'Setrika Saja Reguler',
                'unit' => 'kg',
                'base_price' => 5000,
                'minimum_quantity' => 2.000,
                'quantity_step' => 0.500,
                'estimated_hours' => 24,
                'is_active' => true,
            ],

            // Satuan
            [
                'category_id' => $catSatuan->id,
                'code' => 'STU-KMJ',
                'name' => 'Kemeja / Blus',
                'unit' => 'pcs',
                'base_price' => 15000,
                'minimum_quantity' => 1.000,
                'quantity_step' => 1.000,
                'estimated_hours' => 48,
                'is_active' => true,
            ],
            [
                'category_id' => $catSatuan->id,
                'code' => 'STU-JAS',
                'name' => 'Jas Lengkap (Stelan)',
                'unit' => 'pcs',
                'base_price' => 45000,
                'minimum_quantity' => 1.000,
                'quantity_step' => 1.000,
                'estimated_hours' => 72,
                'is_active' => true,
            ],
            [
                'category_id' => $catSatuan->id,
                'code' => 'STU-BED',
                'name' => 'Bed Cover Jumbo',
                'unit' => 'pcs',
                'base_price' => 35000,
                'minimum_quantity' => 1.000,
                'quantity_step' => 1.000,
                'estimated_hours' => 72,
                'is_active' => true,
            ],

            // Sepatu
            [
                'category_id' => $catSepatu->id,
                'code' => 'SPT-SNK',
                'name' => 'Sepatu Sneakers / Canvas',
                'unit' => 'pasang',
                'base_price' => 35000,
                'minimum_quantity' => 1.000,
                'quantity_step' => 1.000,
                'estimated_hours' => 72,
                'is_active' => true,
            ],
            [
                'category_id' => $catSepatu->id,
                'code' => 'SPT-LEA',
                'name' => 'Sepatu Kulit & Deep Clean',
                'unit' => 'pasang',
                'base_price' => 50000,
                'minimum_quantity' => 1.000,
                'quantity_step' => 1.000,
                'estimated_hours' => 96,
                'is_active' => true,
            ],

            // Karpet
            [
                'category_id' => $catKarpet->id,
                'code' => 'KRP-TBL',
                'name' => 'Karpet Permadani Tebal',
                'unit' => 'm2',
                'base_price' => 25000,
                'minimum_quantity' => 2.000,
                'quantity_step' => 1.000,
                'estimated_hours' => 96,
                'is_active' => true,
            ],
        ];

        foreach ($services as $srv) {
            Service::firstOrCreate(['code' => $srv['code']], $srv);
        }
    }
}
