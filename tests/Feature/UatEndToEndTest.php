<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\Service;
use App\Models\User;
use App\Services\BranchContext;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UatEndToEndTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_full_uat_scenario_passes_from_login_to_reports_and_audit(): void
    {
        $owner = User::where('email', 'owner@laundry.test')->firstOrFail();
        $adminBpn = User::where('email', 'admin.bpn@laundry.test')->firstOrFail();
        $kasirBpn = User::where('email', 'kasir.bpn@laundry.test')->firstOrFail();
        $kasirSmd = User::where('email', 'kasir.smd@laundry.test')->firstOrFail();
        $operatorBpn = User::where('email', 'operator.bpn@laundry.test')->firstOrFail();

        $branchBpn = Branch::where('code', 'BPN')->firstOrFail();
        $branchSmd = Branch::where('code', 'SMD')->firstOrFail();

        $customer = Customer::firstOrFail();
        $kiloan = Service::where('code', 'KLO-REG')->firstOrFail();
        $sepatu = Service::where('code', 'SPT-SNK')->firstOrFail();
        $cash = PaymentMethod::where('type', 'cash')->firstOrFail();
        $transfer = PaymentMethod::where('type', 'transfer')->firstOrFail();

        // 1. Login aktif berhasil & user nonaktif ditolak
        $this->post('/login', [
            'email' => 'inactive@laundry.test',
            'password' => 'password',
        ])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->post('/login', [
            'email' => 'kasir.bpn@laundry.test',
            'password' => 'password',
        ])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($kasirBpn);

        // 2. Branch scope: kasir BPN switch ke SMD ditolak 403; owner boleh switch
        $this->post('/branch/switch', ['branch_id' => $branchSmd->id])->assertForbidden();

        // Buat order di SMD oleh kasir SMD
        app(BranchContext::class)->clearActiveBranch();
        $this->actingAs($kasirSmd)->post('/orders', [
            'customer_id' => $customer->id,
            'items' => [['service_id' => $sepatu->id, 'quantity' => 1]],
        ])->assertRedirect();
        $smdOrder = Order::withoutBranchScope()->where('branch_id', $branchSmd->id)->firstOrFail();

        // 3. Kasir BPN buat order multi-item (Kiloan + Sepatu) & tidak bisa akses order SMD
        app(BranchContext::class)->clearActiveBranch();
        $crossRes = $this->actingAs($kasirBpn)->get("/orders/{$smdOrder->id}");
        $this->assertContains($crossRes->getStatusCode(), [403, 404]);

        $originalKiloanPrice = app(\App\Services\PricingService::class)->priceFor($branchBpn->id, $kiloan->id);
        $originalSepatuPrice = app(\App\Services\PricingService::class)->priceFor($branchBpn->id, $sepatu->id);

        $this->actingAs($kasirBpn)->post('/orders', [
            'customer_id' => $customer->id,
            'notes' => 'UAT Nota Multi-Item — Pelanggan Khusus',
            'discount_amount' => 1000,
            'items' => [
                ['service_id' => $kiloan->id, 'quantity' => 3.5, 'unit_price' => 1], // harga browser diabaikan
                ['service_id' => $sepatu->id, 'quantity' => 1, 'unit_price' => 1],
            ],
        ])->assertRedirect();

        $bpnOrder = Order::withoutBranchScope()->where('branch_id', $branchBpn->id)->firstOrFail();
        $expectedSubtotal = (int) round($originalKiloanPrice * 3.5) + $originalSepatuPrice;
        $expectedTotal = $expectedSubtotal - 1000;
        $this->assertEquals($expectedTotal, $bpnOrder->total_amount);

        // 4. Snapshot harga: owner ubah harga master -> order lama tetap menggunakan harga snapshot awal
        app(BranchContext::class)->clearActiveBranch();
        $this->actingAs($owner)->put("/services/{$kiloan->id}", [
            'category_id' => $kiloan->category_id,
            'code' => $kiloan->code,
            'name' => 'Cuci Reguler Harga Baru',
            'unit' => $kiloan->unit,
            'base_price' => $kiloan->base_price + 10000,
            'minimum_quantity' => $kiloan->minimum_quantity,
            'quantity_step' => $kiloan->quantity_step,
            'estimated_hours' => $kiloan->estimated_hours,
            'is_active' => 1,
        ])->assertRedirect();

        $bpnOrder->refresh();
        $this->assertEquals($expectedTotal, $bpnOrder->total_amount);
        $this->assertEquals($originalKiloanPrice, $bpnOrder->items->where('service_id', $kiloan->id)->first()->unit_price);

        // 5. Produksi sampai ready (satu item ready -> belum ready; semua ready -> order ready)
        app(BranchContext::class)->clearActiveBranch();
        [$item1, $item2] = $bpnOrder->items->all();

        foreach (['washing', 'drying', 'ironing', 'finishing', 'quality_check', 'ready'] as $step) {
            $this->actingAs($operatorBpn)->post("/production/items/{$item1->id}/status", ['to_status' => $step]);
        }
        $this->assertEquals('processing', $bpnOrder->fresh()->status);

        foreach (['washing', 'drying', 'finishing', 'quality_check', 'ready'] as $step) {
            $this->actingAs($operatorBpn)->post("/production/items/{$item2->id}/status", ['to_status' => $step]);
        }
        $this->assertEquals('ready', $bpnOrder->fresh()->status);

        // 6. DP + Pelunasan + Retry dengan idempotency_key sama
        app(BranchContext::class)->clearActiveBranch();
        $dpAmount = 20000;
        $remaining = $expectedTotal - $dpAmount;

        $this->actingAs($kasirBpn)->post("/orders/{$bpnOrder->id}/payments", [
            'payment_method_id' => $cash->id,
            'amount' => $dpAmount,
            'idempotency_key' => 'uat-dp-key-1',
        ])->assertRedirect();
        $this->assertEquals('partial', $bpnOrder->fresh()->payment_status);

        // Retry key yang sama tidak menggandakan
        $this->actingAs($kasirBpn)->post("/orders/{$bpnOrder->id}/payments", [
            'payment_method_id' => $cash->id,
            'amount' => $dpAmount,
            'idempotency_key' => 'uat-dp-key-1',
        ])->assertRedirect();
        $this->assertEquals($dpAmount, $bpnOrder->fresh()->paid_amount);

        // Pelunasan
        $this->actingAs($kasirBpn)->post("/orders/{$bpnOrder->id}/payments", [
            'payment_method_id' => $transfer->id,
            'amount' => $remaining,
            'reference_number' => 'TRF-UAT-001',
            'idempotency_key' => 'uat-lunas-key-2',
        ])->assertRedirect();
        $this->assertEquals('paid', $bpnOrder->fresh()->payment_status);
        $this->assertEquals(2, Payment::withoutBranchScope()->where('order_id', $bpnOrder->id)->count());

        // Serah terima selesai
        $this->actingAs($kasirBpn)->post("/orders/{$bpnOrder->id}/complete")->assertSessionHas('status');
        $this->assertEquals('completed', $bpnOrder->fresh()->status);

        // 7. Uji cetak nota 58mm & 80mm + karakter Indonesia
        $res58 = $this->actingAs($kasirBpn)->get("/orders/{$bpnOrder->id}/receipt?paper=58");
        $res58->assertOk();
        $res58->assertSee('size: 58mm auto;', false);
        $res58->assertSee('Terima kasih atas kepercayaan Anda!');
        $res58->assertSee($bpnOrder->order_number);

        $res80 = $this->actingAs($kasirBpn)->get("/orders/{$bpnOrder->id}/receipt?paper=80");
        $res80->assertOk();
        $res80->assertSee('size: 80mm auto;', false);
        $res80->assertSee('LUNAS');

        // 8. Laporan per cabang (admin cabang dibatasi) vs konsolidasi owner
        app(BranchContext::class)->clearActiveBranch();
        $this->actingAs($adminBpn)->get("/reports?branch_id={$branchSmd->id}")->assertForbidden();
        $this->actingAs($adminBpn)->get('/reports')->assertOk();

        app(BranchContext::class)->clearActiveBranch();
        $this->actingAs($owner)->post('/branch/switch', ['branch_id' => $branchSmd->id])->assertRedirect();
        $ownerDash = $this->actingAs($owner)->get('/dashboard');
        $ownerDash->assertOk();
        $ownerDash->assertSee('Konsolidasi Owner');

        // 9. Audit log lengkap tercatat
        $this->assertTrue(AuditLog::where('action', 'service.price_updated')->exists());
        $this->assertTrue(AuditLog::where('action', 'order.discount_applied')->exists());
        $this->assertTrue(AuditLog::where('action', 'payment.recorded')->exists());
        $this->assertTrue(AuditLog::where('action', 'order.status_changed')->exists());
        $this->assertTrue(AuditLog::where('action', 'order.completed')->exists());
        $this->assertTrue(AuditLog::where('action', 'order.receipt_printed')->exists());
        $this->assertTrue(AuditLog::where('action', 'order.receipt_reprinted')->exists());
    }
}
