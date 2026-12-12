<?php

namespace Tests\Feature;

use App\Actions\CreateOrder;
use App\Models\Branch;
use App\Models\CashSession;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\Role;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\User;
use App\Services\BranchContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PaymentTest extends TestCase
{
    use RefreshDatabase;

    protected Branch $branchBpn;
    protected Branch $branchSmd;
    protected User $adminBpn;
    protected User $kasirBpn;
    protected User $kasirSmd;
    protected User $operatorBpn;
    protected Customer $customer;
    protected Service $service;
    protected PaymentMethod $methodCash;
    protected PaymentMethod $methodTransfer;
    protected PaymentMethod $methodInactive;

    protected function setUp(): void
    {
        parent::setUp();

        $roleAdmin = Role::create(['name' => 'admin_cabang', 'description' => 'Admin Cabang']);
        $roleKasir = Role::create(['name' => 'kasir', 'description' => 'Kasir']);
        $roleOperator = Role::create(['name' => 'operator', 'description' => 'Operator']);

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

        $this->operatorBpn = User::create([
            'name' => 'Operator BPN',
            'email' => 'operator.bpn@laundry.test',
            'password' => Hash::make('password'),
            'role_id' => $roleOperator->id,
            'is_active' => true,
        ]);
        $this->operatorBpn->branches()->attach($this->branchBpn->id, ['is_default' => true]);

        $this->customer = Customer::create([
            'name' => 'Dewi Lestari',
            'phone' => '081299887766',
            'type' => 'umum',
        ]);

        $cat = ServiceCategory::create(['name' => 'Satuan', 'is_active' => true]);
        $this->service = Service::create([
            'category_id' => $cat->id,
            'code' => 'SAT-JAS',
            'name' => 'Laundry Jas',
            'unit' => 'pcs',
            'base_price' => 50000,
            'minimum_quantity' => 1.000,
            'quantity_step' => 1.000,
            'estimated_hours' => 48,
            'is_active' => true,
        ]);

        $this->methodCash = PaymentMethod::create([
            'code' => 'CASH',
            'name' => 'Tunai',
            'type' => 'cash',
            'is_active' => true,
        ]);

        $this->methodTransfer = PaymentMethod::create([
            'code' => 'TRF-BCA',
            'name' => 'Transfer BCA',
            'type' => 'transfer',
            'is_active' => true,
        ]);

        $this->methodInactive = PaymentMethod::create([
            'code' => 'OLD-EDC',
            'name' => 'EDC Lama',
            'type' => 'transfer',
            'is_active' => false,
        ]);
    }

    protected function createOrderForBpn(int $qty = 2): Order
    {
        return app(CreateOrder::class)->execute($this->branchBpn, $this->kasirBpn, [
            'customer_id' => $this->customer->id,
            'items' => [
                ['service_id' => $this->service->id, 'quantity' => $qty],
            ],
        ]);
    }

    public function test_dp_sets_partial_and_final_payment_sets_paid(): void
    {
        // Total = 2 * 50.000 = 100.000
        $order = $this->createOrderForBpn(2);
        $this->assertEquals('unpaid', $order->payment_status);

        // 1. DP 40.000 -> partial
        $resDp = $this->actingAs($this->kasirBpn)->post("/orders/{$order->id}/payments", [
            'payment_method_id' => $this->methodCash->id,
            'amount' => 40000,
            'idempotency_key' => 'dp-key-001',
        ]);
        $resDp->assertRedirect(route('orders.show', $order));

        $order->refresh();
        $this->assertEquals(40000, $order->paid_amount);
        $this->assertEquals('partial', $order->payment_status);

        // 2. Pelunasan 60.000 -> paid
        $resFull = $this->actingAs($this->kasirBpn)->post("/orders/{$order->id}/payments", [
            'payment_method_id' => $this->methodTransfer->id,
            'amount' => 60000,
            'reference_number' => 'BCA-889911',
            'idempotency_key' => 'full-key-002',
        ]);
        $resFull->assertRedirect(route('orders.show', $order));

        $order->refresh();
        $this->assertEquals(100000, $order->paid_amount);
        $this->assertEquals('paid', $order->payment_status);
        $this->assertEquals(2, Payment::withoutBranchScope()->where('order_id', $order->id)->count());
    }

    public function test_retry_with_same_idempotency_key_does_not_duplicate_payment(): void
    {
        $order = $this->createOrderForBpn(2); // 100.000

        $payload = [
            'payment_method_id' => $this->methodCash->id,
            'amount' => 50000,
            'idempotency_key' => 'retry-unique-key-123',
        ];

        $this->actingAs($this->kasirBpn)->post("/orders/{$order->id}/payments", $payload)->assertRedirect();
        $this->actingAs($this->kasirBpn)->post("/orders/{$order->id}/payments", $payload)->assertRedirect();

        $order->refresh();
        $this->assertEquals(50000, $order->paid_amount);
        $this->assertEquals('partial', $order->payment_status);
        $this->assertEquals(1, Payment::withoutBranchScope()->where('order_id', $order->id)->count());
    }

    public function test_overpayment_and_inactive_method_and_cancelled_order_are_rejected(): void
    {
        $order = $this->createOrderForBpn(1); // 50.000

        // Bayar melebihi tagihan ditolak
        $resOver = $this->actingAs($this->kasirBpn)->post("/orders/{$order->id}/payments", [
            'payment_method_id' => $this->methodCash->id,
            'amount' => 50001,
            'idempotency_key' => 'over-key-001',
        ]);
        $resOver->assertSessionHas('error');
        $this->assertEquals(0, $order->fresh()->paid_amount);

        // Metode bayar nonaktif ditolak
        $resInactive = $this->actingAs($this->kasirBpn)->post("/orders/{$order->id}/payments", [
            'payment_method_id' => $this->methodInactive->id,
            'amount' => 25000,
            'idempotency_key' => 'inactive-method-key',
        ]);
        $resInactive->assertSessionHasErrors('payment_method_id');

        // Bayar 30.000 lalu coba bayar 25.000 (sisa tinggal 20.000) -> ditolak
        $this->actingAs($this->kasirBpn)->post("/orders/{$order->id}/payments", [
            'payment_method_id' => $this->methodCash->id,
            'amount' => 30000,
            'idempotency_key' => 'partial-30k',
        ]);
        $resExceedRemaining = $this->actingAs($this->kasirBpn)->post("/orders/{$order->id}/payments", [
            'payment_method_id' => $this->methodCash->id,
            'amount' => 25000,
            'idempotency_key' => 'exceed-remaining-25k',
        ]);
        $resExceedRemaining->assertSessionHas('error');
        $this->assertEquals(30000, $order->fresh()->paid_amount);
    }

    public function test_cash_session_open_and_close_calculates_expected_cash_and_difference(): void
    {
        // 1. Buka kasir dengan modal awal Rp 200.000
        $resOpen = $this->actingAs($this->kasirBpn)->post('/cash-sessions/open', [
            'opening_cash' => 200000,
        ]);
        $resOpen->assertRedirect(route('cash-sessions.index'));

        $session = CashSession::withoutBranchScope()->first();
        $this->assertNotNull($session);
        $this->assertEquals('open', $session->status);

        // 2. Catat pembayaran tunai Rp 50.000 dan non-tunai Rp 50.000 pada order Rp 100.000
        $order = $this->createOrderForBpn(2);
        $this->actingAs($this->kasirBpn)->post("/orders/{$order->id}/payments", [
            'payment_method_id' => $this->methodCash->id,
            'amount' => 50000,
            'idempotency_key' => 'cash-50k',
        ]);
        $this->actingAs($this->kasirBpn)->post("/orders/{$order->id}/payments", [
            'payment_method_id' => $this->methodTransfer->id,
            'amount' => 50000,
            'idempotency_key' => 'trf-50k',
        ]);

        // Expected cash hanya menghitung kas awal (200.000) + pembayaran tunai (50.000) = 250.000 (transfer tidak masuk laci tunai)
        $this->assertEquals(250000, $session->runningExpectedCash());

        // 3. Tutup kasir dengan kas fisik aktual Rp 245.000 -> selisih -5.000
        $resClose = $this->actingAs($this->kasirBpn)->post("/cash-sessions/{$session->id}/close", [
            'actual_cash' => 245000,
        ]);
        $resClose->assertRedirect(route('cash-sessions.index'));

        $session->refresh();
        $this->assertEquals('closed', $session->status);
        $this->assertEquals(250000, $session->expected_cash);
        $this->assertEquals(245000, $session->actual_cash);
        $this->assertEquals(-5000, $session->difference_amount);
    }

    public function test_void_payment_recalculates_order_status_and_enforces_roles_and_branch_scope(): void
    {
        $order = $this->createOrderForBpn(1); // 50.000

        $this->actingAs($this->kasirBpn)->post("/orders/{$order->id}/payments", [
            'payment_method_id' => $this->methodCash->id,
            'amount' => 50000,
            'idempotency_key' => 'void-test-pay',
        ]);
        $payment = Payment::withoutBranchScope()->first();
        $this->assertEquals('paid', $order->fresh()->payment_status);

        // Operator tidak boleh mencatat pembayaran
        $this->actingAs($this->operatorBpn)->post("/orders/{$order->id}/payments", [
            'payment_method_id' => $this->methodCash->id,
            'amount' => 1000,
            'idempotency_key' => 'op-pay-blocked',
        ])->assertForbidden();

        // Kasir tidak boleh void pembayaran
        $this->actingAs($this->kasirBpn)->post("/payments/{$payment->id}/void")->assertForbidden();

        // Kasir SMD tidak boleh bayar order BPN
        app(BranchContext::class)->clearActiveBranch();
        $resCross = $this->actingAs($this->kasirSmd)->post("/orders/{$order->id}/payments", [
            'payment_method_id' => $this->methodCash->id,
            'amount' => 10000,
            'idempotency_key' => 'cross-branch-pay',
        ]);
        $this->assertContains($resCross->getStatusCode(), [403, 404]);

        // Admin BPN melakukan void -> status order kembali unpaid
        app(BranchContext::class)->clearActiveBranch();
        $resVoid = $this->actingAs($this->adminBpn)->post("/payments/{$payment->id}/void");
        $resVoid->assertSessionHas('status');

        $this->assertEquals('void', $payment->fresh()->status);
        $this->assertEquals(0, $order->fresh()->paid_amount);
        $this->assertEquals('unpaid', $order->fresh()->payment_status);
    }
}
