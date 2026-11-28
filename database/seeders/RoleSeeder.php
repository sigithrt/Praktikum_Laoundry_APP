<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            ['name' => 'owner', 'description' => 'Pemilik bisnis dengan akses seluruh cabang dan laporan'],
            ['name' => 'admin_cabang', 'description' => 'Administrator cabang yang mengelola operasional dan master data cabang'],
            ['name' => 'kasir', 'description' => 'Petugas kasir untuk input order dan penerimaan pembayaran'],
            ['name' => 'operator', 'description' => 'Petugas produksi pencucian, pengeringan, dan setrika'],
        ];

        foreach ($roles as $role) {
            Role::firstOrCreate(['name' => $role['name']], $role);
        }
    }
}
