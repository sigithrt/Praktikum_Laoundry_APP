<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $roleOwner = Role::where('name', 'owner')->first();
        $roleAdmin = Role::where('name', 'admin_cabang')->first();
        $roleKasir = Role::where('name', 'kasir')->first();
        $roleOperator = Role::where('name', 'operator')->first();

        $branchBpn = Branch::where('code', 'BPN')->first();
        $branchSmd = Branch::where('code', 'SMD')->first();
        $branchBjm = Branch::where('code', 'BJM')->first();

        // 1. Owner (Akses semua cabang, default BPN)
        $owner = User::firstOrCreate(
            ['email' => 'owner@laundry.test'],
            [
                'name' => 'Owner Laundry',
                'password' => Hash::make('password'),
                'role_id' => $roleOwner->id,
                'is_active' => true,
            ]
        );
        $owner->branches()->syncWithoutDetaching([
            $branchBpn->id => ['is_default' => true],
            $branchSmd->id => ['is_default' => false],
            $branchBjm->id => ['is_default' => false],
        ]);

        // 2. Admin Cabang BPN
        $adminBpn = User::firstOrCreate(
            ['email' => 'admin.bpn@laundry.test'],
            [
                'name' => 'Admin Balikpapan',
                'password' => Hash::make('password'),
                'role_id' => $roleAdmin->id,
                'is_active' => true,
            ]
        );
        $adminBpn->branches()->syncWithoutDetaching([
            $branchBpn->id => ['is_default' => true],
        ]);

        // 3. Kasir BPN
        $kasirBpn = User::firstOrCreate(
            ['email' => 'kasir.bpn@laundry.test'],
            [
                'name' => 'Kasir Balikpapan',
                'password' => Hash::make('password'),
                'role_id' => $roleKasir->id,
                'is_active' => true,
            ]
        );
        $kasirBpn->branches()->syncWithoutDetaching([
            $branchBpn->id => ['is_default' => true],
        ]);

        // 4. Kasir SMD
        $kasirSmd = User::firstOrCreate(
            ['email' => 'kasir.smd@laundry.test'],
            [
                'name' => 'Kasir Samarinda',
                'password' => Hash::make('password'),
                'role_id' => $roleKasir->id,
                'is_active' => true,
            ]
        );
        $kasirSmd->branches()->syncWithoutDetaching([
            $branchSmd->id => ['is_default' => true],
        ]);

        // 5. Operator BPN
        $operatorBpn = User::firstOrCreate(
            ['email' => 'operator.bpn@laundry.test'],
            [
                'name' => 'Operator Balikpapan',
                'password' => Hash::make('password'),
                'role_id' => $roleOperator->id,
                'is_active' => true,
            ]
        );
        $operatorBpn->branches()->syncWithoutDetaching([
            $branchBpn->id => ['is_default' => true],
        ]);

        // 6. Admin Cabang BJM
        $adminBjm = User::firstOrCreate(
            ['email' => 'admin.bjm@laundry.test'],
            [
                'name' => 'Admin Banjarmasin',
                'password' => Hash::make('password'),
                'role_id' => $roleAdmin->id,
                'is_active' => true,
            ]
        );
        $adminBjm->branches()->syncWithoutDetaching([
            $branchBjm->id => ['is_default' => true],
        ]);

        // 7. User Nonaktif (untuk uji login ditolak)
        $inactive = User::firstOrCreate(
            ['email' => 'inactive@laundry.test'],
            [
                'name' => 'Kasir Nonaktif',
                'password' => Hash::make('password'),
                'role_id' => $roleKasir->id,
                'is_active' => false,
            ]
        );
        $inactive->branches()->syncWithoutDetaching([
            $branchBpn->id => ['is_default' => true],
        ]);
    }
}
