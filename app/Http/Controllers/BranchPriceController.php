<?php

namespace App\Http\Controllers;

use App\Http\Requests\BranchServicePriceRequest;
use App\Models\Branch;
use App\Models\BranchServicePrice;
use App\Models\Service;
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

    public function store(BranchServicePriceRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['is_active'] = $request->boolean('is_active', true);

        BranchServicePrice::updateOrCreate(
            [
                'branch_id' => $data['branch_id'],
                'service_id' => $data['service_id'],
                'effective_from' => $data['effective_from'],
            ],
            $data
        );

        return back()->with('status', 'Harga khusus cabang berhasil disimpan.');
    }

    public function update(BranchServicePriceRequest $request, BranchServicePrice $branchPrice): RedirectResponse
    {
        $data = $request->validated();
        $data['is_active'] = $request->boolean('is_active', true);

        $branchPrice->update($data);

        return back()->with('status', 'Harga cabang berhasil diperbarui.');
    }

    public function toggle(BranchServicePrice $branchPrice): RedirectResponse
    {
        $user = auth()->user();
        if (! $user->hasBranchAccess($branchPrice->branch_id)) {
            abort(403, 'Anda tidak memiliki akses ke cabang ini.');
        }

        $branchPrice->update(['is_active' => ! $branchPrice->is_active]);

        $statusText = $branchPrice->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return back()->with('status', "Harga khusus cabang berhasil {$statusText}.");
    }
}
