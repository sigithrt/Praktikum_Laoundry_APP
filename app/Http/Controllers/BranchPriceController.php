<?php

namespace App\Http\Controllers;

use App\Http\Requests\BranchServicePriceRequest;
use App\Models\Branch;
use App\Models\BranchServicePrice;
use App\Models\Service;
use App\Services\AuditLogger;
use App\Services\BranchContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BranchPriceController extends Controller
{
    public function __construct(
        protected BranchContext $branchContext
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $activeBranch = $this->branchContext->getActiveBranch();

        $branchId = $request->query('branch_id', $activeBranch?->id);

        if (! $user->hasBranchAccess((int) $branchId)) {
            abort(403, 'Akses ke data cabang ini ditolak.');
        }

        $branches = $user->accessibleBranches();
        $services = Service::where('is_active', true)->orderBy('name')->get();

        $branchPrices = BranchServicePrice::with(['branch', 'service.category'])
            ->where('branch_id', $branchId)
            ->orderBy('is_active', 'desc')
            ->orderBy('effective_from', 'desc')
            ->paginate(15)
            ->withQueryString();

        return view('branch_prices.index', compact('branchPrices', 'branches', 'services', 'branchId'));
    }

    public function store(BranchServicePriceRequest $request, AuditLogger $auditLogger): RedirectResponse
    {
        $data = $request->validated();
        $data['is_active'] = $request->boolean('is_active', true);

        $existing = BranchServicePrice::where('branch_id', $data['branch_id'])
            ->where('service_id', $data['service_id'])
            ->where('effective_from', $data['effective_from'])
            ->first();

        $oldValues = $existing ? ['price' => (int) $existing->price, 'is_active' => (bool) $existing->is_active] : null;

        $branchPrice = BranchServicePrice::updateOrCreate(
            [
                'branch_id' => $data['branch_id'],
                'service_id' => $data['service_id'],
                'effective_from' => $data['effective_from'],
            ],
            $data
        );

        $auditLogger->log(
            'branch_price.saved',
            $branchPrice,
            $oldValues,
            ['price' => (int) $branchPrice->price, 'effective_from' => (string) $branchPrice->effective_from, 'is_active' => (bool) $branchPrice->is_active],
            (int) $branchPrice->branch_id
        );

        return back()->with('status', 'Harga khusus cabang berhasil disimpan.');
    }

    public function update(BranchServicePriceRequest $request, BranchServicePrice $branchPrice, AuditLogger $auditLogger): RedirectResponse
    {
        $data = $request->validated();
        $data['is_active'] = $request->boolean('is_active', true);

        $oldValues = ['price' => (int) $branchPrice->price, 'is_active' => (bool) $branchPrice->is_active];
        $branchPrice->update($data);

        $auditLogger->log(
            'branch_price.updated',
            $branchPrice,
            $oldValues,
            ['price' => (int) $branchPrice->price, 'is_active' => (bool) $branchPrice->is_active],
            (int) $branchPrice->branch_id
        );

        return back()->with('status', 'Harga cabang berhasil diperbarui.');
    }

    public function toggle(BranchServicePrice $branchPrice, AuditLogger $auditLogger): RedirectResponse
    {
        $user = auth()->user();
        if (! $user->hasBranchAccess($branchPrice->branch_id)) {
            abort(403, 'Anda tidak memiliki akses ke cabang ini.');
        }

        $oldActive = (bool) $branchPrice->is_active;
        $branchPrice->update(['is_active' => ! $oldActive]);

        $auditLogger->log(
            'branch_price.toggled',
            $branchPrice,
            ['is_active' => $oldActive],
            ['is_active' => (bool) $branchPrice->is_active],
            (int) $branchPrice->branch_id
        );

        $statusText = $branchPrice->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return back()->with('status', "Harga khusus cabang berhasil {$statusText}.");
    }
}
