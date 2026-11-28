<?php

namespace Database\Seeders;

use App\Models\PaymentMethod;
use Illuminate\Database\Seeder;

class PaymentMethodSeeder extends Seeder
{
    public function run(): void
    {
        $methods = [
            ['code' => 'CASH', 'name' => 'Tunai / Cash', 'type' => 'cash', 'is_active' => true],
            ['code' => 'TF-BCA', 'name' => 'Transfer Bank BCA', 'type' => 'transfer', 'is_active' => true],
            ['code' => 'QRIS', 'name' => 'QRIS', 'type' => 'qris', 'is_active' => true],
        ];

        foreach ($methods as $m) {
            PaymentMethod::firstOrCreate(['code' => $m['code']], $m);
        }
    }
}
