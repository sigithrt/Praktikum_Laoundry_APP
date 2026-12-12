<?php

namespace Tests\Feature;

use App\Actions\CreateOrder;
use App\Actions\RecordPayment;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\PaymentMethod;
use App\Models\Role;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\User;
use App\Services\BranchContext;
use App\Services\ReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ReportAndDashboardTest extends TestCase
{
    use RefreshDatabase;

    protected Branch $branchBpn;
    protected Branch $branchSmd;
    protected User $owner;
    protected User $adminBpn;
    protected User $kasirBpn;
    protected User $kasirSmd;
    protected Customer $customer;
    protected Service $service;
    protected PaymentMethod $methodCash;

    protected function setUp(): void
    {
        parent::setUp();

        $roleOwner = Role::create(['name' => 'owner', 'description' => 'Owner']);
        $roleAdmin = Role::create(['name' => 'admin_cabang', 'description' => 'Admin Cabang']);
        $roleKasir = Role::create(['name' => 'kasir', 'description' => 'Kasir']);

        $this->branchBpn = Branch::create([
            'code' => 'BPN',
            'name' => 'Cabang Balikpapan',
            'timezone' => 'Asia/Makassar',
            'is_active' => true,
        ]);

        $this->branchSmd = Branch::create([
            'code' => 'SMD',
            'name' => 'Cabang Samarinda',
            'timezone' => 'Asia/Makassar',
            'is_active' => true,
        ]);

        $this->owner = User::create([
            'name' => 'Owner Laundry',
            'email' => 'owner@laundry.test',
            'password' => Hash::make('password'),
            'role_id' => $roleOwner->id,
            'is_active' => true,
        ]);
        $this->owner->branches()->attach([
            $this->branchBpn->id => ['is_default' => true],
            $this->branchSmd->id => ['is_default' => false],
        ]);

        $this->adminBpn = User::create([
            'name' => 'Admin BPN',
            'email' => 'admin.bpn@laundry.test',
            'password' => Hash::make('password'),
            'role_id' => $roleAdmin->id,
            'is_active' => true,
        ]);
        $this->adminBpn->branches()->attach($this->branchBpn->id, ['is_default' => true]);

        $this->kasirBpn = User::create([
            'name' => 'Kasir BPN',
            'email' => 'kasir.bpn@laundry.test',
            'password' => Hash::make('password'),
            'role_id' => $roleKasir->id,
            'is_active' => true,
        ]);
        $this->kasirBpn->branches()->attach($this->branchBpn->id, ['is_default' => true]);

        $this->kasirSmd = User::create([
            'name' => 'Kasir SMD',
            'email' => 'kasir.smd@laundry.test',
            'password' => Hash::make('password'),
            'role_id' => $roleKasir->id,
            'is_active' => true,
        ]);
        $this->kasirSmd->branches()->attach($this->branchSmd->id, ['is_default' => true]);

        $this->customer = Customer::create([
            'name' => 'Hendra Wijaya',
            'phone' => '081122334455',
            'type' => 'umum',
        ]);

        $cat = ServiceCategory::create(['name' => 'Kiloan', 'is_active' => true]);
        $this->service = Service::create([
            'category_id' => $cat->id,
            'code' => 'KLO-EXP',
            'name' => 'Cuci Express',
            'unit' => 'kg',
            'base_price' => 15000,
            'minimum_quantity' => 1.000,
            'quantity_step' => 1.000,
            'estimated_hours' => 6,
            'is_active' => true,
        ]);

        $this->methodCash = PaymentMethod::create([
            'code' => 'CASH',
            'name' => 'Tunai',
            'type' => 'cash',
            'is_active' => true,
        ]);
    }

    public function test_admin_cabang_cannot_view_other_branch_report_and_kasir_is_forbidden(): void
    {
        // Kasir tidak boleh akses laporan
        $this->actingAs($this->kasirBpn)->get('/reports')->assertForbidden();

        app(BranchContext::class)->clearActiveBranch();

        // Admin BPN boleh melihat laporan BPN
        $this->actingAs($this->adminBpn)->get('/reports')->assertOk();

        // Admin BPN mencoba melihat laporan semua cabang atau SMD -> 403 Forbidden
        $this->actingAs($this->adminBpn)->get('/reports?branch_id=all')->assertForbidden();
        $this->actingAs($this->adminBpn)->get("/reports?branch_id={$this->branchSmd->id}")->assertForbidden();
        $this->actingAs($this->adminBpn)->get("/reports/export?branch_id={$this->branchSmd->id}")->assertForbidden();
    }

    public function test_owner_consolidation_equals_sum_of_each_branch_and_distinguishes_omzet_vs_cash(): void
    {
        $createOrder = app(CreateOrder::class);
        $recordPayment = app(RecordPayment::class);

        // BPN: Order Rp 60.000, dibayar DP Rp 25.000 (sisa piutang Rp 35.000)
        $orderBpn = $createOrder->execute($this->branchBpn, $this->kasirBpn, [
            'customer_id' => $this->customer->id,
            'items' => [['service_id' => $this->service->id, 'quantity' => 4]],
        ]);
        $recordPayment->execute($this->branchBpn, $orderBpn, $this->kasirBpn, [
            'payment_method_id' => $this->methodCash->id,
            'amount' => 25000,
            'idempotency_key' => 'rep-bpn-dp',
        ]);

        // SMD: Order Rp 30.000, dibayar lunas Rp 30.000
        $orderSmd = $createOrder->execute($this->branchSmd, $this->kasirSmd, [
            'customer_id' => $this->customer->id,
            'items' => [['service_id' => $this->service->id, 'quantity' => 2]],
        ]);
        $recordPayment->execute($this->branchSmd, $orderSmd, $this->kasirSmd, [
            'payment_method_id' => $this->methodCash->id,
            'amount' => 30000,
            'idempotency_key' => 'rep-smd-full',
        ]);

        $reportService = app(ReportService::class);
        $bpnMetrics = $reportService->branchDashboardMetrics($this->branchBpn);
        $smdMetrics = $reportService->branchDashboardMetrics($this->branchSmd);
        $consolidation = $reportService->ownerConsolidationMetrics();

        // Cek pembedaan Omzet Order vs Kas Diterima
        $this->assertEquals(60000, $bpnMetrics['revenue_today']);
        $this->assertEquals(25000, $bpnMetrics['cash_received_today']);
        $this->assertEquals(35000, $bpnMetrics['receivables_total']);

        $this->assertEquals(30000, $smdMetrics['revenue_today']);
        $this->assertEquals(30000, $smdMetrics['cash_received_today']);
        $this->assertEquals(0, $smdMetrics['receivables_total']);

        // Total Owner = penjumlahan persis tiap cabang
        $this->assertEquals(
            $bpnMetrics['revenue_today'] + $smdMetrics['revenue_today'],
            $consolidation['totals']['revenue_today']
        );
        $this->assertEquals(
            $bpnMetrics['cash_received_today'] + $smdMetrics['cash_received_today'],
            $consolidation['totals']['cash_received_today']
        );
        $this->assertEquals(
            $bpnMetrics['receivables_total'] + $smdMetrics['receivables_total'],
            $consolidation['totals']['receivables_total']
        );

        // Dashboard owner merender konsolidasi
        app(BranchContext::class)->clearActiveBranch();
        $dashRes = $this->actingAs($this->owner)->get('/dashboard');
        $dashRes->assertOk();
        $dashRes->assertSee('Konsolidasi Owner');
        $dashRes->assertSee('90.000'); // Omzet gabungan
        $dashRes->assertSee('55.000'); // Kas diterima gabungan
    }

    public function test_reports_render_and_csv_export_downloads_valid_csv(): void
    {
        $createOrder = app(CreateOrder::class);
        $recordPayment = app(RecordPayment::class);

        $order = $createOrder->execute($this->branchBpn, $this->kasirBpn, [
            'customer_id' => $this->customer->id,
            'items' => [['service_id' => $this->service->id, 'quantity' => 2]],
        ]);
        $recordPayment->execute($this->branchBpn, $order, $this->kasirBpn, [
            'payment_method_id' => $this->methodCash->id,
            'amount' => 10000,
            'idempotency_key' => 'csv-pay-001',
        ]);

        app(BranchContext::class)->clearActiveBranch();

        $today = now('Asia/Makassar')->toDateString();

        $res = $this->actingAs($this->owner)->get("/reports?date_from={$today}&date_to={$today}&period=daily&branch_id=all");
        $res->assertOk();
        $res->assertSee('Total Omzet Order');
        $res->assertSee('Total Kas Diterima');
        $res->assertSee('Cuci Express');

        $csvRes = $this->actingAs($this->owner)->get("/reports/export?type=period&date_from={$today}&date_to={$today}&branch_id=all");
        $csvRes->assertOk();
        $csvRes->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $content = $csvRes->streamedContent();
        $this->assertStringContainsString('Omzet Order (Rp)', $content);
        $this->assertStringContainsString('Kas Diterima (Rp)', $content);
    }
}
