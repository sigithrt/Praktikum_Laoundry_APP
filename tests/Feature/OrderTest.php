<?php

namespace Tests\Feature;

use App\Actions\CreateOrder;
use App\Models\Branch;
use App\Models\BranchServicePrice;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Role;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\User;
use App\Services\BranchContext;
use App\Services\OrderNumberService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class OrderTest extends TestCase
{
    use RefreshDatabase;

    protected Branch $branchBpn;
    protected Branch $branchSmd;
    protected Role $roleKasir;
    protected Role $roleOperator;
    protected User $kasirBpn;
    protected User $kasirSmd;
    protected User $operatorBpn;
    protected Customer $customer;
    protected Service $serviceKiloan;
    protected Service $serviceSepatu;
    protected Service $serviceInactive;

    protected function setUp(): void
    {
        parent::setUp();

        $this->roleKasir = Role::create(['name' => 'kasir', 'description' => 'Kasir']);
        $this->roleOperator = Role::create(['name' => 'operator', 'description' => 'Operator']);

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

        $this->kasirBpn = User::create([
            'name' => 'Kasir BPN',
            'email' => 'kasir.bpn@laundry.test',
            'password' => Hash::make('password'),
            'role_id' => $this->roleKasir->id,
            'is_active' => true,
        ]);
        $this->kasirBpn->branches()->attach($this->branchBpn->id, ['is_default' => true]);

        $this->kasirSmd = User::create([
            'name' => 'Kasir SMD',
            'email' => 'kasir.smd@laundry.test',
            'password' => Hash::make('password'),
            'role_id' => $this->roleKasir->id,
            'is_active' => true,
        ]);
        $this->kasirSmd->branches()->attach($this->branchSmd->id, ['is_default' => true]);

        $this->operatorBpn = User::create([
            'name' => 'Operator BPN',
            'email' => 'operator.bpn@laundry.test',
            'password' => Hash::make('password'),
            'role_id' => $this->roleOperator->id,
            'is_active' => true,
        ]);
        $this->operatorBpn->branches()->attach($this->branchBpn->id, ['is_default' => true]);

        $this->customer = Customer::create([
            'name' => 'Andi Pratama',
            'phone' => '081234567899',
            'type' => 'umum',
        ]);

        $catKiloan = ServiceCategory::create(['name' => 'Kiloan', 'is_active' => true]);
        $catSepatu = ServiceCategory::create(['name' => 'Sepatu', 'is_active' => true]);

        $this->serviceKiloan = Service::create([
            'category_id' => $catKiloan->id,
            'code' => 'KLO-REG',
            'name' => 'Cuci Komplit Reguler',
            'unit' => 'kg',
            'base_price' => 8000,
            'minimum_quantity' => 2.000,
            'quantity_step' => 0.500,
            'estimated_hours' => 48,
            'is_active' => true,
        ]);

        $this->serviceSepatu = Service::create([
            'category_id' => $catSepatu->id,
            'code' => 'SPT-DEEP',
            'name' => 'Deep Clean Sepatu',
            'unit' => 'pasang',
            'base_price' => 35000,
            'minimum_quantity' => 1.000,
            'quantity_step' => 1.000,
            'estimated_hours' => 72,
            'is_active' => true,
        ]);

        $this->serviceInactive = Service::create([
            'category_id' => $catKiloan->id,
            'code' => 'KLO-OLD',
            'name' => 'Layanan Nonaktif',
            'unit' => 'kg',
            'base_price' => 5000,
            'minimum_quantity' => 1.000,
            'quantity_step' => 1.000,
            'estimated_hours' => 24,
            'is_active' => false,
        ]);
    }

    public function test_multi_item_order_created_with_server_pricing_and_snapshots(): void
    {
        // Set harga khusus cabang BPN untuk Cuci Komplit Reguler: Rp 9.000/kg (menimpa base_price 8.000)
        BranchServicePrice::create([
            'branch_id' => $this->branchBpn->id,
            'service_id' => $this->serviceKiloan->id,
            'price' => 9000,
            'effective_from' => now('Asia/Makassar')->subDay()->toDateString(),
            'effective_until' => null,
            'is_active' => true,
        ]);

        // Browser mencoba memanipulasi unit_price dan total_amount -> harus diabaikan server
        $response = $this->actingAs($this->kasirBpn)->post('/orders', [
            'customer_id' => $this->customer->id,
            'notes' => 'Pisahkan baju putih',
            'discount_amount' => 1500,
            'additional_fee' => 2000,
            'total_amount' => 100, // manipulasi browser
            'items' => [
                [
                    'service_id' => $this->serviceKiloan->id,
                    'quantity' => 3.5,
                    'unit_price' => 1, // manipulasi browser
                    'item_notes' => 'Noda di kerah',
                ],
                [
                    'service_id' => $this->serviceSepatu->id,
                    'quantity' => 2,
                    'unit_price' => 50, // manipulasi browser
                ],
            ],
        ]);

        $order = Order::withoutBranchScope()->first();
        $this->assertNotNull($order);
        $response->assertRedirect(route('orders.show', $order));

        // 3.5 * 9.000 = 31.500; 2 * 35.000 = 70.000; subtotal = 101.500; total = 101.500 - 1.500 + 2.000 = 102.000
        $expectedDate = now('Asia/Makassar')->format('Ymd');
        $this->assertEquals("LDR-BPN-{$expectedDate}-000001", $order->order_number);
        $this->assertEquals($this->branchBpn->id, $order->branch_id);
        $this->assertEquals(101500, $order->subtotal);
        $this->assertEquals(102000, $order->total_amount);
        $this->assertEquals('received', $order->status);
        $this->assertEquals('unpaid', $order->payment_status);

        $this->assertCount(2, $order->items);
        $this->assertDatabaseHas('order_items', [
            'order_id' => $order->id,
            'service_id' => $this->serviceKiloan->id,
            'service_name_snapshot' => 'Cuci Komplit Reguler',
            'unit_snapshot' => 'kg',
            'unit_price' => 9000,
            'subtotal' => 31500,
        ]);
        $this->assertDatabaseHas('order_items', [
            'order_id' => $order->id,
            'service_id' => $this->serviceSepatu->id,
            'service_name_snapshot' => 'Deep Clean Sepatu',
            'unit_snapshot' => 'pasang',
            'unit_price' => 35000,
            'subtotal' => 70000,
        ]);
    }

    public function test_modifying_master_service_price_does_not_affect_existing_order(): void
    {
        $createOrder = app(CreateOrder::class);
        $order = $createOrder->execute($this->branchBpn, $this->kasirBpn, [
            'customer_id' => $this->customer->id,
            'items' => [
                [
                    'service_id' => $this->serviceKiloan->id,
                    'quantity' => 3.0,
                ],
            ],
        ]);

        // Ubah nama dan harga master layanan setelah order dibuat
        $this->serviceKiloan->update([
            'name' => 'Cuci Komplit Premium Baru',
            'base_price' => 15000,
        ]);

        BranchServicePrice::create([
            'branch_id' => $this->branchBpn->id,
            'service_id' => $this->serviceKiloan->id,
            'price' => 20000,
            'effective_from' => now('Asia/Makassar')->subDay()->toDateString(),
            'is_active' => true,
        ]);

        $freshOrder = Order::withoutBranchScope()->with('items')->findOrFail($order->id);
        $item = $freshOrder->items->first();

        $this->assertEquals(24000, $freshOrder->total_amount);
        $this->assertEquals('Cuci Komplit Reguler', $item->service_name_snapshot);
        $this->assertEquals(8000, $item->unit_price);
        $this->assertEquals(24000, $item->subtotal);
    }

    public function test_inactive_service_and_invalid_quantities_are_rejected(): void
    {
        // Layanan nonaktif ditolak
        $resInactive = $this->actingAs($this->kasirBpn)->post('/orders', [
            'customer_id' => $this->customer->id,
            'items' => [
                ['service_id' => $this->serviceInactive->id, 'quantity' => 2],
            ],
        ]);
        $resInactive->assertSessionHasErrors('items.0.service_id');

        // Kuantitas negatif ditolak
        $resNegative = $this->actingAs($this->kasirBpn)->post('/orders', [
            'customer_id' => $this->customer->id,
            'items' => [
                ['service_id' => $this->serviceKiloan->id, 'quantity' => -1],
            ],
        ]);
        $resNegative->assertSessionHasErrors('items.0.quantity');

        // Kuantitas di bawah minimum_quantity (min 2 kg, kirim 1 kg) ditolak
        $resBelowMin = $this->actingAs($this->kasirBpn)->post('/orders', [
            'customer_id' => $this->customer->id,
            'items' => [
                ['service_id' => $this->serviceKiloan->id, 'quantity' => 1.0],
            ],
        ]);
        $resBelowMin->assertSessionHasErrors('items');

        $this->assertEquals(0, Order::withoutBranchScope()->count());
    }

    public function test_two_orders_same_day_produce_unique_sequential_numbers_per_branch(): void
    {
        $numberService = app(OrderNumberService::class);
        $date = '2026-11-28';

        $num1 = DB::transaction(fn () => $numberService->generate($this->branchBpn, $date));
        $num2 = DB::transaction(fn () => $numberService->generate($this->branchBpn, $date));
        $numSmd = DB::transaction(fn () => $numberService->generate($this->branchSmd, $date));

        $this->assertEquals('LDR-BPN-20261128-000001', $num1);
        $this->assertEquals('LDR-BPN-20261128-000002', $num2);
        $this->assertEquals('LDR-SMD-20261128-000001', $numSmd);
    }

    public function test_kasir_bpn_cannot_access_or_cancel_order_from_smd(): void
    {
        $createOrder = app(CreateOrder::class);
        $smdOrder = $createOrder->execute($this->branchSmd, $this->kasirSmd, [
            'customer_id' => $this->customer->id,
            'items' => [
                ['service_id' => $this->serviceSepatu->id, 'quantity' => 1],
            ],
        ]);

        // Clear cached branch context lalu login sebagai kasir BPN
        app(BranchContext::class)->clearActiveBranch();

        $showResponse = $this->actingAs($this->kasirBpn)->get("/orders/{$smdOrder->id}");
        $this->assertContains($showResponse->getStatusCode(), [403, 404]);

        $receiptResponse = $this->actingAs($this->kasirBpn)->get("/orders/{$smdOrder->id}/receipt");
        $this->assertContains($receiptResponse->getStatusCode(), [403, 404]);

        $cancelResponse = $this->actingAs($this->kasirBpn)->post("/orders/{$smdOrder->id}/cancel", [
            'cancel_reason' => 'Coba cancel cabang lain',
        ]);
        $this->assertContains($cancelResponse->getStatusCode(), [403, 404]);
    }

    public function test_operator_cannot_create_or_cancel_order(): void
    {
        $createOrder = app(CreateOrder::class);
        $order = $createOrder->execute($this->branchBpn, $this->kasirBpn, [
            'customer_id' => $this->customer->id,
            'items' => [
                ['service_id' => $this->serviceSepatu->id, 'quantity' => 1],
            ],
        ]);

        $this->actingAs($this->operatorBpn)
            ->get('/orders/create')
            ->assertForbidden();

        $this->actingAs($this->operatorBpn)
            ->post('/orders', [
                'customer_id' => $this->customer->id,
                'items' => [
                    ['service_id' => $this->serviceSepatu->id, 'quantity' => 1],
                ],
            ])
            ->assertForbidden();

        $this->actingAs($this->operatorBpn)
            ->post("/orders/{$order->id}/cancel", [
                'cancel_reason' => 'Bukan kasir',
            ])
            ->assertForbidden();
    }

    public function test_order_cancel_works_and_completed_order_cannot_be_cancelled(): void
    {
        $createOrder = app(CreateOrder::class);

        $orderReceived = $createOrder->execute($this->branchBpn, $this->kasirBpn, [
            'customer_id' => $this->customer->id,
            'items' => [
                ['service_id' => $this->serviceSepatu->id, 'quantity' => 1],
            ],
        ]);

        $resCancel = $this->actingAs($this->kasirBpn)->post("/orders/{$orderReceived->id}/cancel", [
            'cancel_reason' => 'Pelanggan membatalkan transaksi',
        ]);
        $resCancel->assertRedirect(route('orders.show', $orderReceived));

        $orderReceived->refresh();
        $this->assertEquals('cancelled', $orderReceived->status);
        $this->assertNotNull($orderReceived->cancelled_at);
        $this->assertEquals('Pelanggan membatalkan transaksi', $orderReceived->cancel_reason);

        // Order yang sudah completed tidak boleh dibatalkan
        $orderCompleted = $createOrder->execute($this->branchBpn, $this->kasirBpn, [
            'customer_id' => $this->customer->id,
            'items' => [
                ['service_id' => $this->serviceSepatu->id, 'quantity' => 1],
            ],
        ]);
        $orderCompleted->update(['status' => 'completed']);

        $resCompleted = $this->actingAs($this->kasirBpn)->post("/orders/{$orderCompleted->id}/cancel", [
            'cancel_reason' => 'Terlambat cancel',
        ]);
        $resCompleted->assertSessionHasErrors('cancel_reason');
        $this->assertEquals('completed', $orderCompleted->fresh()->status);
    }

    public function test_receipt_58mm_and_80mm_render_correctly(): void
    {
        $createOrder = app(CreateOrder::class);
        $order = $createOrder->execute($this->branchBpn, $this->kasirBpn, [
            'customer_id' => $this->customer->id,
            'items' => [
                ['service_id' => $this->serviceSepatu->id, 'quantity' => 1],
            ],
        ]);

        $res58 = $this->actingAs($this->kasirBpn)->get("/orders/{$order->id}/receipt");
        $res58->assertOk();
        $res58->assertSee($order->order_number);
        $res58->assertSee('Deep Clean Sepatu');
        $res58->assertSee('58mm');

        $res80 = $this->actingAs($this->kasirBpn)->get("/orders/{$order->id}/receipt?paper=80");
        $res80->assertOk();
        $res80->assertSee($order->order_number);
        $res80->assertSee('80mm');
    }
}
