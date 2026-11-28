<?php

namespace Database\Seeders;

use App\Models\ServiceCategory;
use Illuminate\Database\Seeder;

class ServiceCategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['name' => 'Kiloan', 'description' => 'Layanan cuci dan setrika pakaian harian dihitung per kilogram (kg)'],
            ['name' => 'Satuan', 'description' => 'Layanan cuci premium pakaian formal, jas, kemeja, kebaya per potong (pcs)'],
            ['name' => 'Sepatu', 'description' => 'Layanan perawatan dan pencucian sepatu sneakers, kulit, suede per pasang'],
            ['name' => 'Karpet', 'description' => 'Layanan cuci karpet permadani, kantor, dan masjid dihitung per meter persegi (m2)'],
        ];

        foreach ($categories as $cat) {
            ServiceCategory::firstOrCreate(['name' => $cat['name']], $cat);
        }
    }
}
