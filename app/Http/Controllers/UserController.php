<?php

namespace App\Http\Controllers;

use App\Http\Requests\UserManagementRequest;
use App\Models\Role;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\BranchContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class UserController extends Controller
{
    public function __construct(
        protected BranchContext $branchContext,
        protected AuditLogger $auditLogger
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('users.manage');

        $actor = $request->user();
        $branch = $this->branchContext->getActiveBranch();

        $query = User::with(['role', 'branches'])->orderBy('name');

        if (! $actor->isOwner()) {
            $query->whereHas('branches', fn ($q) => $q->where('branches.id', $branch->id));
        }

        $users = $query->paginate(20)->withQueryString();

        return view('users.index', compact('users', 'branch'));
    }

    public function create(Request $request): View
    {
        Gate::authorize('users.manage');

        $actor = $request->user();
        $roles = $this->assignableRoles($actor);
        $branches = $actor->accessibleBranches();

        return view('users.create', compact('roles', 'branches'));
    }

    public function store(UserManagementRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $user = User::create([
            'name'      => $data['name'],
            'email'     => $data['email'],
            'password'  => Hash::make($data['password']),
            'role_id'   => $data['role_id'],
            'is_active' => $request->boolean('is_active', true),
        ]);

        $syncData = [];
        foreach (array_values($data['branch_ids']) as $idx => $branchId) {
            $syncData[(int) $branchId] = ['is_default' => $idx === 0];
        }
        $user->branches()->sync($syncData);

        $this->auditLogger->log(
            'user.created',
            $user,
            null,
            ['email' => $user->email, 'role_id' => $user->role_id, 'is_active' => (bool) $user->is_active],
            $this->branchContext->getActiveBranchId()
        );

        return redirect()->route('users.index')->with('status', "Pengguna {$user->name} berhasil dibuat.");
    }

    public function edit(Request $request, User $user): View
    {
        Gate::authorize('users.manage');
        $this->ensureActorCanManageUser($request->user(), $user);

        $roles = $this->assignableRoles($request->user());
        $branches = $request->user()->accessibleBranches();

        return view('users.edit', compact('user', 'roles', 'branches'));
    }

    public function update(UserManagementRequest $request, User $user): RedirectResponse
    {
        $this->ensureActorCanManageUser($request->user(), $user);

        $data = $request->validated();
        $oldValues = ['role_id' => $user->role_id, 'is_active' => (bool) $user->is_active];

        $updatePayload = [
            'name'      => $data['name'],
            'email'     => $data['email'],
            'role_id'   => $data['role_id'],
            'is_active' => $request->boolean('is_active', true),
        ];

        if (! empty($data['password'])) {
            $updatePayload['password'] = Hash::make($data['password']);
        }

        $user->update($updatePayload);

        $syncData = [];
        foreach (array_values($data['branch_ids']) as $idx => $branchId) {
            $syncData[(int) $branchId] = ['is_default' => $idx === 0];
        }
        $user->branches()->sync($syncData);

        $this->auditLogger->log(
            'user.updated',
            $user,
            $oldValues,
            ['role_id' => $user->role_id, 'is_active' => (bool) $user->is_active],
            $this->branchContext->getActiveBranchId()
        );

        return redirect()->route('users.index')->with('status', "Data pengguna {$user->name} berhasil diperbarui.");
    }

    protected function assignableRoles(User $actor)
    {
        $query = Role::orderBy('id');
        if (! $actor->isOwner()) {
            $query->where('name', '!=', 'owner');
        }

        return $query->get();
    }

    protected function ensureActorCanManageUser(User $actor, User $target): void
    {
        if ($actor->isOwner()) {
            return;
        }

        if ($target->isOwner()) {
            abort(403, 'Admin cabang tidak diizinkan mengubah akun Owner.');
        }

        $branch = $this->branchContext->getActiveBranch();
        if (! $target->hasBranchAccess($branch->id)) {
            abort(403, 'Anda tidak memiliki akses untuk mengelola pengguna cabang lain.');
        }
    }
}
