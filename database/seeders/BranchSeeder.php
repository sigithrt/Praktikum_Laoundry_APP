<?php

namespace Database\Seeders;

use App\Models\Branch;
use Illuminate\Database\Seeder;

class BranchSeeder extends Seeder
{
    public function run(): void
    {
        $branches = [
            [
                'code' => 'BPN',
                'name' => 'Cabang Balikpapan',
                'phone' => '0811540001',
                'email' => 'bpn@laundry.test',
                'address' => 'Jl. Jenderal Sudirman No. 12, Balikpapan',
                'timezone' => 'Asia/Makassar',
                'is_active' => true,
            ],
            [
                'code' => 'SMD',
                'name' => 'Cabang Samarinda',
                'phone' => '0811540002',
                'email' => 'smd@laundry.test',
                'address' => 'Jl. Pahlawan No. 45, Samarinda',
                'timezone' => 'Asia/Makassar',
                'is_active' => true,
            ],
            [
                'code' => 'BJM',
                'name' => 'Cabang Banjarmasin',
                'phone' => '0811540003',
                'email' => 'bjm@laundry.test',
                'address' => 'Jl. Ahmad Yani Km 3.5, Banjarmasin',
                'timezone' => 'Asia/Makassar',
                'is_active' => true,
            ],
        ];

        foreach ($branches as $branch) {
            Branch::firstOrCreate(['code' => $branch['code']], $branch);
        }
    }
}
