<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Services\BranchContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class BranchController extends Controller
{
    public function switch(Request $request, BranchContext $branchContext): RedirectResponse
    {
        $validated = $request->validate([
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
        ]);

        $branch = Branch::where('id', $validated['branch_id'])
            ->where('is_active', true)
            ->firstOrFail();

        if (! $request->user()->hasBranchAccess($branch)) {
            abort(403, 'Anda tidak memiliki izin untuk mengakses cabang ini.');
        }

        $branchContext->setActiveBranch($branch);

        return back()->with('status', "Berhasil beralih ke cabang {$branch->name} ({$branch->code}).");
    }
}
