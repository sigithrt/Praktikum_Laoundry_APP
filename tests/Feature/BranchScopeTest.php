<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Role;
use App\Models\User;
use App\Services\BranchContext;
use App\Traits\BelongsToBranch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DummyBranchModel extends Model
{
    use BelongsToBranch;

    protected $table = 'dummy_branch_records';
    protected $fillable = ['branch_id', 'title'];
}

class BranchScopeTest extends TestCase
{
    use RefreshDatabase;

    protected Branch $branchBpn;
    protected Branch $branchSmd;
    protected Branch $branchBjm;
    protected Role $roleOwner;
    protected Role $roleKasir;

    protected function setUp(): void
    {
        parent::setUp();

        $this->roleOwner = Role::create(['name' => 'owner', 'description' => 'Owner']);
        $this->roleKasir = Role::create(['name' => 'kasir', 'description' => 'Kasir']);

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

        $this->branchBjm = Branch::create([
            'code' => 'BJM',
            'name' => 'Cabang Banjarmasin',
            'is_active' => true,
        ]);
    }

    public function test_inactive_user_cannot_login(): void
    {
        $inactiveUser = User::create([
            'name' => 'Kasir Nonaktif',
            'email' => 'inactive@laundry.test',
            'password' => Hash::make('password'),
            'role_id' => $this->roleKasir->id,
            'is_active' => false,
        ]);

        $response = $this->post('/login', [
            'email' => 'inactive@laundry.test',
            'password' => 'password',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_public_registration_is_disabled(): void
    {
        $response = $this->get('/register');
        $response->assertNotFound();

        $postResponse = $this->post('/register', [
            'name' => 'Test',
            'email' => 'test@example.com',
            'password' => 'password',
        ]);
        $postResponse->assertNotFound();
    }

    public function test_kasir_bpn_defaults_to_bpn_and_can_access_dashboard(): void
    {
        $kasirBpn = User::create([
            'name' => 'Kasir Balikpapan',
            'email' => 'kasir.bpn@laundry.test',
            'password' => Hash::make('password'),
            'role_id' => $this->roleKasir->id,
            'is_active' => true,
        ]);
        $kasirBpn->branches()->attach($this->branchBpn->id, ['is_default' => true]);

        $response = $this->actingAs($kasirBpn)->get('/dashboard');

        $response->assertOk();
        $response->assertSee('Cabang Balikpapan');
        $this->assertEquals($this->branchBpn->id, session(BranchContext::SESSION_KEY));
    }

    public function test_kasir_bpn_switch_to_smd_returns_403_forbidden(): void
    {
        $kasirBpn = User::create([
            'name' => 'Kasir Balikpapan',
            'email' => 'kasir.bpn@laundry.test',
            'password' => Hash::make('password'),
            'role_id' => $this->roleKasir->id,
            'is_active' => true,
        ]);
        $kasirBpn->branches()->attach($this->branchBpn->id, ['is_default' => true]);

        $response = $this->actingAs($kasirBpn)->post('/branch/switch', [
            'branch_id' => $this->branchSmd->id,
        ]);

        $response->assertForbidden();
    }

    public function test_owner_can_switch_to_any_active_branch(): void
    {
        $owner = User::create([
            'name' => 'Owner Laundry',
            'email' => 'owner@laundry.test',
            'password' => Hash::make('password'),
            'role_id' => $this->roleOwner->id,
            'is_active' => true,
        ]);
        $owner->branches()->attach([
            $this->branchBpn->id => ['is_default' => true],
            $this->branchSmd->id => ['is_default' => false],
            $this->branchBjm->id => ['is_default' => false],
        ]);

        $response = $this->actingAs($owner)->post('/branch/switch', [
            'branch_id' => $this->branchSmd->id,
        ]);

        $response->assertRedirect();
        $this->assertEquals($this->branchSmd->id, session(BranchContext::SESSION_KEY));

        // Switch lagi ke Banjarmasin
        $responseBjm = $this->actingAs($owner)->post('/branch/switch', [
            'branch_id' => $this->branchBjm->id,
        ]);

        $responseBjm->assertRedirect();
        $this->assertEquals($this->branchBjm->id, session(BranchContext::SESSION_KEY));
    }

    public function test_belongs_to_branch_global_scope_isolates_records(): void
    {
        Schema::create('dummy_branch_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id');
            $table->string('title');
            $table->timestamps();
        });

        $branchContext = app(BranchContext::class);

        // Simulasi cabang aktif BPN
        $branchContext->setActiveBranch($this->branchBpn);

        DummyBranchModel::create(['title' => 'Order BPN #1']);
        DummyBranchModel::create(['branch_id' => $this->branchSmd->id, 'title' => 'Order SMD #1']);

        // Query dengan branch aktif BPN
        $records = DummyBranchModel::all();
        $this->assertCount(1, $records);
        $this->assertEquals('Order BPN #1', $records->first()->title);

        // Query dengan bypass scope
        $allRecords = DummyBranchModel::withoutBranchScope()->get();
        $this->assertCount(2, $allRecords);

        // Pindah aktif cabang ke SMD
        $branchContext->setActiveBranch($this->branchSmd);
        $recordsSmd = DummyBranchModel::all();
        $this->assertCount(1, $recordsSmd);
        $this->assertEquals('Order SMD #1', $recordsSmd->first()->title);
    }
}
