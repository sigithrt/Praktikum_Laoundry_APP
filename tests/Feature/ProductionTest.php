<?php

namespace Tests\Feature;

use App\Actions\ChangeItemStatus;
use App\Actions\CreateOrder;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\ItemStatusHistory;
use App\Models\Order;
use App\Models\Role;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\User;
use App\Services\BranchContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ProductionTest extends TestCase
{
    use RefreshDatabase;

    protected Branch $branchBpn;
    protected Branch $branchSmd;
    protected User $kasirBpn;
    protected User $kasirSmd;
    protected User $operatorBpn;
    protected Customer $customer;
    protected Service $serviceKiloan;
    protected Service $serviceSepatu;

    protected function setUp(): void
    {
        parent::setUp();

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
            'name' => 'Siti Rahma',
            'phone' => '081344556677',
            'type' => 'umum',
        ]);

        $catKiloan = ServiceCategory::create(['name' => 'Kiloan', 'is_active' => true]);
        $catSepatu = ServiceCategory::create(['name' => 'Sepatu', 'is_active' => true]);

        $this->serviceKiloan = Service::create([
            'category_id' => $catKiloan->id,
            'code' => 'KLO-REG',
            'name' => 'Cuci Komplit',
            'unit' => 'kg',
            'base_price' => 8000,
            'minimum_quantity' => 1.000,
            'quantity_step' => 0.500,
            'estimated_hours' => 24,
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
            'estimated_hours' => 48,
            'is_active' => true,
        ]);
    }

    public function test_item_status_change_records_history_and_updates_parent_order(): void
    {
        $order = app(CreateOrder::class)->execute($this->branchBpn, $this->kasirBpn, [
            'customer_id' => $this->customer->id,
            'items' => [
                ['service_id' => $this->serviceKiloan->id, 'quantity' => 3],
            ],
        ]);

        $item = $order->items->first();

        // Histori awal saat order dibuat tercatat
        $this->assertDatabaseHas('item_status_histories', [
            'order_item_id' => $item->id,
            'from_status' => null,
            'to_status' => 'received',
            'changed_by' => $this->kasirBpn->id,
        ]);

        // Operator memproses bertahap sampai ready
        $steps = [
            ['to_status' => 'washing', 'note' => 'Mulai cuci mesin 1'],
            ['to_status' => 'drying', 'note' => 'Pengeringan'],
            ['to_status' => 'ironing', 'note' => 'Setrika uap'],
            ['to_status' => 'finishing', 'note' => 'Packing plastik'],
            ['to_status' => 'quality_check', 'note' => 'Cek wangi & lipatan'],
            ['to_status' => 'ready', 'note' => 'Lolos QC'],
        ];

        foreach ($steps as $index => $step) {
            $res = $this->actingAs($this->operatorBpn)
                ->post("/production/items/{$item->id}/status", $step);
            $res->assertSessionHas('status');

            $order->refresh();
            if ($index < count($steps) - 1) {
                $this->assertEquals('processing', $order->status);
            } else {
                $this->assertEquals('ready', $order->status);
            }
        }

        $this->assertEquals('ready', $item->fresh()->status);
        $this->assertEquals(7, ItemStatusHistory::where('order_item_id', $item->id)->count());
        $this->assertDatabaseHas('item_status_histories', [
            'order_item_id' => $item->id,
            'from_status' => 'received',
            'to_status' => 'washing',
            'note' => 'Mulai cuci mesin 1',
            'changed_by' => $this->operatorBpn->id,
        ]);
    }

    public function test_one_unready_item_keeps_order_not_ready_until_all_items_ready(): void
    {
        $order = app(CreateOrder::class)->execute($this->branchBpn, $this->kasirBpn, [
            'customer_id' => $this->customer->id,
            'items' => [
                ['service_id' => $this->serviceKiloan->id, 'quantity' => 2],
                ['service_id' => $this->serviceSepatu->id, 'quantity' => 1],
            ],
        ]);

        [$item1, $item2] = $order->items->all();
        $action = app(ChangeItemStatus::class);

        // Item 1 sampai ready
        $action->execute($this->branchBpn, $item1, $this->operatorBpn, 'washing');
        $action->execute($this->branchBpn, $item1->fresh(), $this->operatorBpn, 'finishing');
        $action->execute($this->branchBpn, $item1->fresh(), $this->operatorBpn, 'ready');

        // Item 2 baru sampai washing
        $action->execute($this->branchBpn, $item2, $this->operatorBpn, 'washing');

        $this->assertEquals('processing', $order->fresh()->status);

        // Tidak boleh serah terima jika belum semua item ready
        $resComplete = $this->actingAs($this->kasirBpn)->post("/orders/{$order->id}/complete");
        $resComplete->assertSessionHas('error');
        $this->assertEquals('processing', $order->fresh()->status);

        // Selesaikan Item 2 hingga ready -> order otomatis ready
        $action->execute($this->branchBpn, $item2->fresh(), $this->operatorBpn, 'drying');
        $action->execute($this->branchBpn, $item2->fresh(), $this->operatorBpn, 'finishing');
        $action->execute($this->branchBpn, $item2->fresh(), $this->operatorBpn, 'quality_check');
        $action->execute($this->branchBpn, $item2->fresh(), $this->operatorBpn, 'ready');

        $this->assertEquals('ready', $order->fresh()->status);

        // Jika satu item dikembalikan ke problem, order kembali ke processing
        $action->execute($this->branchBpn, $item2->fresh(), $this->operatorBpn, 'problem', 'Sol sepatu masih lembap');
        $this->assertEquals('processing', $order->fresh()->status);
    }

    public function test_disallowed_transition_and_cancelled_order_changes_are_rejected(): void
    {
        $order = app(CreateOrder::class)->execute($this->branchBpn, $this->kasirBpn, [
            'customer_id' => $this->customer->id,
            'items' => [
                ['service_id' => $this->serviceKiloan->id, 'quantity' => 2],
            ],
        ]);
        $item = $order->items->first();

        // Lompat langsung received -> ready ditolak
        $resInvalid = $this->actingAs($this->operatorBpn)
            ->post("/production/items/{$item->id}/status", [
                'to_status' => 'ready',
            ]);
        $resInvalid->assertSessionHas('error');
        $this->assertEquals('received', $item->fresh()->status);

        // Order yang dibatalkan tidak boleh diubah status itemnya
        $order->update(['status' => 'cancelled', 'cancelled_at' => now(), 'cancel_reason' => 'Batal']);
        $resCancelled = $this->actingAs($this->operatorBpn)
            ->post("/production/items/{$item->id}/status", [
                'to_status' => 'washing',
            ]);
        $resCancelled->assertSessionHas('error');
        $this->assertEquals('received', $item->fresh()->status);
    }

    public function test_operator_cannot_modify_item_from_another_branch(): void
    {
        $smdOrder = app(CreateOrder::class)->execute($this->branchSmd, $this->kasirSmd, [
            'customer_id' => $this->customer->id,
            'items' => [
                ['service_id' => $this->serviceSepatu->id, 'quantity' => 1],
            ],
        ]);
        $smdItem = $smdOrder->items->first();

        app(BranchContext::class)->clearActiveBranch();

        $res = $this->actingAs($this->operatorBpn)
            ->post("/production/items/{$smdItem->id}/status", [
                'to_status' => 'washing',
                'note' => 'Akses lintas cabang',
            ]);

        $res->assertForbidden();
        $this->assertEquals('received', $smdItem->fresh()->status);
        $this->assertEquals(1, ItemStatusHistory::where('order_item_id', $smdItem->id)->count());
    }

    public function test_handover_completes_ready_order_and_enforces_role_separation(): void
    {
        $order = app(CreateOrder::class)->execute($this->branchBpn, $this->kasirBpn, [
            'customer_id' => $this->customer->id,
            'items' => [
                ['service_id' => $this->serviceSepatu->id, 'quantity' => 1],
            ],
        ]);
        $item = $order->items->first();

        // Kasir tidak boleh langsung mengubah status produksi item
        $this->actingAs($this->kasirBpn)
            ->post("/production/items/{$item->id}/status", ['to_status' => 'washing'])
            ->assertForbidden();

        // Operator membawa item hingga ready
        $action = app(ChangeItemStatus::class);
        $action->execute($this->branchBpn, $item, $this->operatorBpn, 'washing');
        $action->execute($this->branchBpn, $item->fresh(), $this->operatorBpn, 'finishing');
        $action->execute($this->branchBpn, $item->fresh(), $this->operatorBpn, 'ready');

        // Operator tidak boleh melakukan serah terima kasir
        $this->actingAs($this->operatorBpn)
            ->post("/orders/{$order->id}/complete")
            ->assertForbidden();

        // Kasir melakukan serah terima -> completed
        $resComplete = $this->actingAs($this->kasirBpn)
            ->post("/orders/{$order->id}/complete");
        $resComplete->assertSessionHas('status');
        $this->assertEquals('completed', $order->fresh()->status);
    }

    public function test_production_queue_renders_and_isolates_by_active_branch(): void
    {
        $bpnOrder = app(CreateOrder::class)->execute($this->branchBpn, $this->kasirBpn, [
            'customer_id' => $this->customer->id,
            'items' => [
                ['service_id' => $this->serviceKiloan->id, 'quantity' => 2],
            ],
        ]);

        $smdOrder = app(CreateOrder::class)->execute($this->branchSmd, $this->kasirSmd, [
            'customer_id' => $this->customer->id,
            'items' => [
                ['service_id' => $this->serviceSepatu->id, 'quantity' => 1],
            ],
        ]);

        app(BranchContext::class)->clearActiveBranch();

        $res = $this->actingAs($this->operatorBpn)->get('/production');
        $res->assertOk();
        $res->assertSee($bpnOrder->order_number);
        $res->assertDontSee($smdOrder->order_number);
    }
}
