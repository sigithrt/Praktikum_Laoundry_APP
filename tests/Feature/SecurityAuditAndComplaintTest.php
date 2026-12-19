<?php

namespace Tests\Feature;

use App\Actions\ChangeItemStatus;
use App\Actions\CreateOrder;
use App\Actions\RecordPayment;
use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\Complaint;
use App\Models\Customer;
use App\Models\Order;
use App\Models\PaymentMethod;
use App\Models\Role;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\User;
use App\Services\BranchContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SecurityAuditAndComplaintTest extends TestCase
{
    use RefreshDatabase;

    protected Branch $branchBpn;
    protected Branch $branchSmd;
    protected Role $roleOwner;
    protected Role $roleAdmin;
    protected Role $roleKasir;
    protected Role $roleOperator;
    protected User $owner;
    protected User $adminBpn;
    protected User $kasirBpn;
    protected User $kasirSmd;
    protected User $operatorBpn;
    protected User $inactiveUser;
    protected Customer $customer;
    protected Service $service;
    protected PaymentMethod $methodCash;

    protected function setUp(): void
    {
        parent::setUp();

        $this->roleOwner = Role::create(['name' => 'owner', 'description' => 'Owner']);
        $this->roleAdmin = Role::create(['name' => 'admin_cabang', 'description' => 'Admin Cabang']);
        $this->roleKasir = Role::create(['name' => 'kasir', 'description' => 'Kasir']);
        $this->roleOperator = Role::create(['name' => 'operator', 'description' => 'Operator']);

        $this->branchBpn = Branch::create(['code' => 'BPN', 'name' => 'Balikpapan', 'timezone' => 'Asia/Makassar', 'is_active' => true]);
        $this->branchSmd = Branch::create(['code' => 'SMD', 'name' => 'Samarinda', 'timezone' => 'Asia/Makassar', 'is_active' => true]);

        $this->owner = User::create([
            'name' => 'Owner', 'email' => 'owner@laundry.test',
            'password' => Hash::make('password'), 'role_id' => $this->roleOwner->id, 'is_active' => true,
        ]);
        $this->owner->branches()->attach([$this->branchBpn->id => ['is_default' => true], $this->branchSmd->id => ['is_default' => false]]);

        $this->adminBpn = User::create([
            'name' => 'Admin BPN', 'email' => 'admin.bpn@laundry.test',
            'password' => Hash::make('password'), 'role_id' => $this->roleAdmin->id, 'is_active' => true,
        ]);
        $this->adminBpn->branches()->attach($this->branchBpn->id, ['is_default' => true]);

        $this->kasirBpn = User::create([
            'name' => 'Kasir BPN', 'email' => 'kasir.bpn@laundry.test',
            'password' => Hash::make('password'), 'role_id' => $this->roleKasir->id, 'is_active' => true,
        ]);
        $this->kasirBpn->branches()->attach($this->branchBpn->id, ['is_default' => true]);

        $this->kasirSmd = User::create([
            'name' => 'Kasir SMD', 'email' => 'kasir.smd@laundry.test',
            'password' => Hash::make('password'), 'role_id' => $this->roleKasir->id, 'is_active' => true,
        ]);
        $this->kasirSmd->branches()->attach($this->branchSmd->id, ['is_default' => true]);

        $this->operatorBpn = User::create([
            'name' => 'Operator BPN', 'email' => 'operator.bpn@laundry.test',
            'password' => Hash::make('password'), 'role_id' => $this->roleOperator->id, 'is_active' => true,
        ]);
        $this->operatorBpn->branches()->attach($this->branchBpn->id, ['is_default' => true]);

        $this->inactiveUser = User::create([
            'name' => 'Nonaktif', 'email' => 'inactive@laundry.test',
            'password' => Hash::make('password'), 'role_id' => $this->roleKasir->id, 'is_active' => false,
        ]);
        $this->inactiveUser->branches()->attach($this->branchBpn->id, ['is_default' => true]);

        $this->customer = Customer::create(['name' => 'Rina', 'phone' => '081900001111', 'type' => 'umum']);

        $cat = ServiceCategory::create(['name' => 'Kiloan', 'is_active' => true]);
        $this->service = Service::create([
            'category_id' => $cat->id, 'code' => 'KLO-REG', 'name' => 'Cuci Reguler',
            'unit' => 'kg', 'base_price' => 10000, 'minimum_quantity' => 1.000, 'quantity_step' => 1.000,
            'estimated_hours' => 24, 'is_active' => true,
        ]);

        $this->methodCash = PaymentMethod::create(['code' => 'CASH', 'name' => 'Tunai', 'type' => 'cash', 'is_active' => true]);
    }

    public function test_inactive_user_and_unauthorized_permissions_are_rejected(): void
    {
        // User nonaktif ditolak login & akses route terproteksi
        $this->post('/login', ['email' => 'inactive@laundry.test', 'password' => 'password'])
            ->assertSessionHasErrors('email');
        $this->actingAs($this->inactiveUser)->get('/dashboard')->assertForbidden();

        // Verifikasi 6 Gate utama
        $this->assertFalse(Gate::forUser($this->operatorBpn)->allows('orders.create'));
        $this->assertFalse(Gate::forUser($this->operatorBpn)->allows('orders.cancel'));
        $this->assertFalse(Gate::forUser($this->operatorBpn)->allows('payments.create'));
        $this->assertFalse(Gate::forUser($this->operatorBpn)->allows('reports.export'));
        $this->assertFalse(Gate::forUser($this->kasirBpn)->allows('reports.export'));
        $this->assertFalse(Gate::forUser($this->kasirBpn)->allows('users.manage'));

        $this->assertTrue(Gate::forUser($this->kasirBpn)->allows('orders.create'));
        $this->assertTrue(Gate::forUser($this->kasirBpn)->allows('payments.create'));
        $this->assertTrue(Gate::forUser($this->adminBpn)->allows('users.manage'));
        $this->assertTrue(Gate::forUser($this->owner)->allows('reports.export'));

        // Akses endpoint tanpa permission ditolak 403
        $this->actingAs($this->kasirBpn)->get('/users')->assertForbidden();
        $this->actingAs($this->kasirBpn)->get('/audit-logs')->assertForbidden();
        $this->actingAs($this->kasirBpn)->get('/reports')->assertForbidden();
        $this->actingAs($this->operatorBpn)->get('/orders/create')->assertForbidden();
    }

    public function test_comprehensive_audit_logs_recorded_for_price_discount_cancel_payment_status_and_reprint(): void
    {
        // 1. Perubahan harga layanan dicatat
        $this->actingAs($this->owner)->put("/services/{$this->service->id}", [
            'category_id' => $this->service->category_id,
            'code' => $this->service->code,
            'name' => $this->service->name,
            'unit' => $this->service->unit,
            'base_price' => 12000,
            'minimum_quantity' => 1,
            'quantity_step' => 1,
            'estimated_hours' => 24,
            'is_active' => 1,
        ])->assertRedirect();

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'service.price_updated',
            'subject_type' => Service::class,
            'subject_id' => $this->service->id,
        ]);

        // 2. Order dengan diskon dicatat
        app(BranchContext::class)->clearActiveBranch();
        $this->actingAs($this->kasirBpn)->post('/orders', [
            'customer_id' => $this->customer->id,
            'discount_amount' => 2000,
            'items' => [['service_id' => $this->service->id, 'quantity' => 2]],
        ])->assertRedirect();

        $order = Order::withoutBranchScope()->first();
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'order.discount_applied',
            'subject_type' => Order::class,
            'subject_id' => $order->id,
        ]);

        // 3. Pembayaran dicatat + retry tidak menggandakan
        app(RecordPayment::class)->execute($this->branchBpn, $order, $this->kasirBpn, [
            'payment_method_id' => $this->methodCash->id,
            'amount' => 10000,
            'idempotency_key' => 'audit-pay-001',
        ]);
        app(RecordPayment::class)->execute($this->branchBpn, $order, $this->kasirBpn, [
            'payment_method_id' => $this->methodCash->id,
            'amount' => 10000,
            'idempotency_key' => 'audit-pay-001',
        ]);
        $this->assertEquals(1, AuditLog::where('action', 'payment.recorded')->count());

        // 4. Cetak awal & cetak ulang nota dicatat berbeda
        $this->actingAs($this->kasirBpn)->get("/orders/{$order->id}/receipt")->assertOk();
        $this->actingAs($this->kasirBpn)->get("/orders/{$order->id}/receipt")->assertOk();
        $this->assertDatabaseHas('audit_logs', ['action' => 'order.receipt_printed', 'subject_id' => $order->id]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'order.receipt_reprinted', 'subject_id' => $order->id]);

        // 5. Status penting (semua item ready -> order ready) dicatat
        $item = $order->items->first();
        $changer = app(ChangeItemStatus::class);
        $changer->execute($this->branchBpn, $item, $this->operatorBpn, 'washing');
        $changer->execute($this->branchBpn, $item->fresh(), $this->operatorBpn, 'finishing');
        $changer->execute($this->branchBpn, $item->fresh(), $this->operatorBpn, 'ready');
        $this->assertEquals('ready', $order->fresh()->status);
        $this->assertDatabaseHas('audit_logs', ['action' => 'order.status_changed', 'subject_id' => $order->id]);

        // 6. Pembatalan order dicatat
        $order2 = app(CreateOrder::class)->execute($this->branchBpn, $this->kasirBpn, [
            'customer_id' => $this->customer->id,
            'items' => [['service_id' => $this->service->id, 'quantity' => 1]],
        ]);
        $this->actingAs($this->kasirBpn)->post("/orders/{$order2->id}/cancel", ['cancel_reason' => 'Salah input'])
            ->assertRedirect();
        $this->assertDatabaseHas('audit_logs', ['action' => 'order.cancelled', 'subject_id' => $order2->id]);
    }

    public function test_complaint_with_private_photo_validates_mime_and_restricts_cross_branch(): void
    {
        Storage::fake('local');

        $bpnOrder = app(CreateOrder::class)->execute($this->branchBpn, $this->kasirBpn, [
            'customer_id' => $this->customer->id,
            'items' => [['service_id' => $this->service->id, 'quantity' => 1]],
        ]);

        // Upload file non-gambar ditolak
        app(BranchContext::class)->clearActiveBranch();
        $this->actingAs($this->kasirBpn)->post('/complaints', [
            'order_id' => $bpnOrder->id,
            'description' => 'Tes file berbahaya',
            'photo' => UploadedFile::fake()->create('script.txt', 10, 'text/plain'),
        ])->assertSessionHasErrors('photo');

        // Upload gambar valid disimpan ke private storage (disk local)
        $validImage = UploadedFile::fake()->image('bukti.jpg', 400, 400);
        $this->actingAs($this->kasirBpn)->post('/complaints', [
            'order_id' => $bpnOrder->id,
            'description' => 'Baju luntur sedikit di lengan',
            'photo' => $validImage,
        ])->assertRedirect(route('complaints.index'));

        $complaint = Complaint::first();
        $this->assertNotNull($complaint);
        $this->assertNotNull($complaint->photo_path);
        Storage::disk('local')->assertExists($complaint->photo_path);

        // Kasir BPN bisa mengakses foto komplain BPN
        $this->actingAs($this->kasirBpn)->get("/complaints/{$complaint->id}/photo")->assertOk();

        // Kasir SMD ditolak mengakses foto komplain BPN (403)
        app(BranchContext::class)->clearActiveBranch();
        $this->actingAs($this->kasirSmd)->get("/complaints/{$complaint->id}/photo")->assertForbidden();
    }

    public function test_user_management_enforces_gate_and_branch_restrictions(): void
    {
        app(BranchContext::class)->clearActiveBranch();

        // Admin BPN tidak boleh membuat user dengan role Owner
        $this->actingAs($this->adminBpn)->post('/users', [
            'name' => 'Fake Owner',
            'email' => 'fakeowner@laundry.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role_id' => $this->roleOwner->id,
            'branch_ids' => [$this->branchBpn->id],
            'is_active' => 1,
        ])->assertSessionHasErrors('role_id');

        // Admin BPN bisa membuat kasir baru untuk cabang BPN
        $this->actingAs($this->adminBpn)->post('/users', [
            'name' => 'Kasir Baru BPN',
            'email' => 'kasir2.bpn@laundry.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role_id' => $this->roleKasir->id,
            'branch_ids' => [$this->branchBpn->id],
            'is_active' => 1,
        ])->assertRedirect(route('users.index'));

        $this->assertDatabaseHas('users', ['email' => 'kasir2.bpn@laundry.test']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'user.created']);
    }
}
