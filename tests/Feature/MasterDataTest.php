<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Customer;
use App\Models\Role;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class MasterDataTest extends TestCase
{
    use RefreshDatabase;

    protected Branch $branchBpn;
    protected Role $roleOwner;
    protected Role $roleAdmin;
    protected Role $roleKasir;
    protected User $owner;
    protected User $kasirBpn;
    protected ServiceCategory $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->roleOwner = Role::create(['name' => 'owner', 'description' => 'Owner']);
        $this->roleAdmin = Role::create(['name' => 'admin_cabang', 'description' => 'Admin']);
        $this->roleKasir = Role::create(['name' => 'kasir', 'description' => 'Kasir']);

        $this->branchBpn = Branch::create([
            'code' => 'BPN',
            'name' => 'Cabang Balikpapan',
            'is_active' => true,
        ]);

        $this->owner = User::create([
            'name' => 'Owner',
            'email' => 'owner@laundry.test',
            'password' => Hash::make('password'),
            'role_id' => $this->roleOwner->id,
            'is_active' => true,
        ]);
        $this->owner->branches()->attach($this->branchBpn->id, ['is_default' => true]);

        $this->kasirBpn = User::create([
            'name' => 'Kasir BPN',
            'email' => 'kasir@laundry.test',
            'password' => Hash::make('password'),
            'role_id' => $this->roleKasir->id,
            'is_active' => true,
        ]);
        $this->kasirBpn->branches()->attach($this->branchBpn->id, ['is_default' => true]);

        $this->category = ServiceCategory::create([
            'name' => 'Kiloan',
            'is_active' => true,
        ]);
    }

    public function test_customer_can_be_created_and_searched_by_phone(): void
    {
        $response = $this->actingAs($this->kasirBpn)->post('/customers', [
            'name' => 'Budi Santoso',
            'phone' => '081234567890',
            'type' => 'umum',
            'address' => 'Jl. Sudirman',
            'notes' => 'Pewangi mawar',
        ]);

        $response->assertRedirect('/customers');
        $this->assertDatabaseHas('customers', [
            'name' => 'Budi Santoso',
            'phone' => '081234567890',
        ]);

        // Uji pencarian nomor HP
        $searchResponse = $this->actingAs($this->kasirBpn)->get('/customers?q=08123456');
        $searchResponse->assertOk();
        $searchResponse->assertSee('Budi Santoso');
    }

    public function test_owner_can_create_new_service(): void
    {
        $response = $this->actingAs($this->owner)->post('/services', [
            'category_id' => $this->category->id,
            'code' => 'KLO-TEST',
            'name' => 'Cuci Kiloan Uji',
            'unit' => 'kg',
            'base_price' => 8000,
            'minimum_quantity' => 2.0,
            'quantity_step' => 0.5,
            'estimated_hours' => 24,
            'is_active' => 1,
        ]);

        $response->assertRedirect('/services');
        $this->assertDatabaseHas('services', [
            'code' => 'KLO-TEST',
            'base_price' => 8000,
        ]);
    }

    public function test_kasir_cannot_create_or_modify_service(): void
    {
        $response = $this->actingAs($this->kasirBpn)->post('/services', [
            'category_id' => $this->category->id,
            'code' => 'KLO-ILLEGAL',
            'name' => 'Layanan Ilegal',
            'unit' => 'kg',
            'base_price' => 5000,
            'minimum_quantity' => 1.0,
            'quantity_step' => 1.0,
            'estimated_hours' => 24,
        ]);

        $response->assertForbidden();
    }

    public function test_kasir_cannot_modify_branch_prices(): void
    {
        $service = Service::create([
            'category_id' => $this->category->id,
            'code' => 'KLO-SAMPLE',
            'name' => 'Sample',
            'unit' => 'kg',
            'base_price' => 10000,
            'minimum_quantity' => 1.0,
            'quantity_step' => 1.0,
            'estimated_hours' => 24,
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->kasirBpn)->post('/branch-prices', [
            'branch_id' => $this->branchBpn->id,
            'service_id' => $service->id,
            'price' => 15000,
            'effective_from' => '2026-01-01',
        ]);

        $response->assertForbidden();
    }
}
