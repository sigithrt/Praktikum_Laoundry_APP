<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\BranchServicePrice;
use App\Models\Service;
use Illuminate\Database\Seeder;

class BranchServicePriceSeeder extends Seeder
{
    public function run(): void
    {
        $branchBpn = Branch::where('code', 'BPN')->first();
        $branchSmd = Branch::where('code', 'SMD')->first();

        $kloExp = Service::where('code', 'KLO-EXP')->first();
        $krpTbl = Service::where('code', 'KRP-TBL')->first();

        if ($branchBpn && $kloExp) {
            BranchServicePrice::firstOrCreate(
                [
                    'branch_id' => $branchBpn->id,
                    'service_id' => $kloExp->id,
                    'effective_from' => '2026-01-01',
                ],
                [
                    'price' => 14000, // Menimpa harga pusat 12000
                    'effective_until' => null,
                    'is_active' => true,
                ]
            );
        }

        if ($branchSmd && $krpTbl) {
            BranchServicePrice::firstOrCreate(
                [
                    'branch_id' => $branchSmd->id,
                    'service_id' => $krpTbl->id,
                    'effective_from' => '2026-01-01',
                ],
                [
                    'price' => 28000, // Menimpa harga pusat 25000
                    'effective_until' => null,
                    'is_active' => true,
                ]
            );
        }
    }
}
