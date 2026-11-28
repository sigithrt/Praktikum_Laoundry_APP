<?php

namespace Tests\Unit;

use App\Models\Branch;
use App\Models\BranchServicePrice;
use App\Models\Role;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Services\PricingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PricingServiceTest extends TestCase
{
    use RefreshDatabase;

    protected PricingService $pricingService;
    protected Branch $branchBpn;
    protected Branch $branchSmd;
    protected Service $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->pricingService = new PricingService();

        $this->branchBpn = Branch::create([
            'code' => 'BPN',
            'name' => 'Cabang Balikpapan',
            'is_active' => true,
        ]);

        $this->branchSmd = Branch::create([
            'code' => 'SMD',
            'name' => 'Cabang Samarinda',
            'is_active' => true,
        ]);

        $category = ServiceCategory::create([
            'name' => 'Kiloan',
            'is_active' => true,
        ]);

        $this->service = Service::create([
            'category_id' => $category->id,
            'code' => 'KLO-EXP',
            'name' => 'Cuci Komplit Express',
            'unit' => 'kg',
            'base_price' => 12000,
            'minimum_quantity' => 1.000,
            'quantity_step' => 0.500,
            'estimated_hours' => 24,
            'is_active' => true,
        ]);
    }

    public function test_branch_price_overrides_base_price_when_effective(): void
    {
        BranchServicePrice::create([
            'branch_id' => $this->branchBpn->id,
            'service_id' => $this->service->id,
            'price' => 15000,
            'effective_from' => now()->subDays(5)->toDateString(),
            'effective_until' => now()->addDays(10)->toDateString(),
            'is_active' => true,
        ]);

        $price = $this->pricingService->priceFor($this->branchBpn->id, $this->service->id);

        $this->assertEquals(15000, $price);
    }

    public function test_service_falls_back_to_base_price_when_no_branch_price_exists(): void
    {
        // Cabang SMD tidak memiliki harga khusus
        $price = $this->pricingService->priceFor($this->branchSmd->id, $this->service->id);

        $this->assertEquals(12000, $price);
    }

    public function test_expired_branch_price_falls_back_to_base_price(): void
    {
        BranchServicePrice::create([
            'branch_id' => $this->branchBpn->id,
            'service_id' => $this->service->id,
            'price' => 15000,
            'effective_from' => now()->subDays(10)->toDateString(),
            'effective_until' => now()->subDays(1)->toDateString(), // Sudah kedaluwarsa kemarin
            'is_active' => true,
        ]);

        $price = $this->pricingService->priceFor($this->branchBpn->id, $this->service->id);

        $this->assertEquals(12000, $price);
    }

    public function test_future_branch_price_is_not_used_before_effective_from(): void
    {
        BranchServicePrice::create([
            'branch_id' => $this->branchBpn->id,
            'service_id' => $this->service->id,
            'price' => 18000,
            'effective_from' => now()->addDays(5)->toDateString(), // Baru berlaku 5 hari lagi
            'effective_until' => null,
            'is_active' => true,
        ]);

        $price = $this->pricingService->priceFor($this->branchBpn->id, $this->service->id);

        $this->assertEquals(12000, $price);
    }

    public function test_inactive_branch_price_is_ignored(): void
    {
        BranchServicePrice::create([
            'branch_id' => $this->branchBpn->id,
            'service_id' => $this->service->id,
            'price' => 17000,
            'effective_from' => now()->subDays(2)->toDateString(),
            'effective_until' => null,
            'is_active' => false, // Dinonaktifkan manual
        ]);

        $price = $this->pricingService->priceFor($this->branchBpn->id, $this->service->id);

        $this->assertEquals(12000, $price);
    }

    public function test_specific_date_parameter_evaluates_correct_historical_price(): void
    {
        BranchServicePrice::create([
            'branch_id' => $this->branchBpn->id,
            'service_id' => $this->service->id,
            'price' => 14000,
            'effective_from' => '2026-01-01',
            'effective_until' => '2026-06-30',
            'is_active' => true,
        ]);

        // Cek pada tanggal di dalam periode promosi
        $priceInPromo = $this->pricingService->priceFor($this->branchBpn->id, $this->service->id, '2026-03-15');
        $this->assertEquals(14000, $priceInPromo);

        // Cek pada tanggal setelah periode promosi berakhir
        $priceAfterPromo = $this->pricingService->priceFor($this->branchBpn->id, $this->service->id, '2026-07-01');
        $this->assertEquals(12000, $priceAfterPromo);
    }
}
