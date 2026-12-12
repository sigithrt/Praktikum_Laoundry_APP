<?php

namespace App\Http\Controllers;

use App\Services\BranchContext;
use App\Services\ReportService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        protected BranchContext $branchContext,
        protected ReportService $reportService
    ) {}

    public function __invoke(Request $request): View
    {
        $branch = $this->branchContext->getActiveBranch();
        $user = $request->user();

        $branchMetrics = $this->reportService->branchDashboardMetrics($branch);
        $ownerConsolidation = $user->isOwner()
            ? $this->reportService->ownerConsolidationMetrics()
            : null;

        return view('dashboard', compact('branch', 'branchMetrics', 'ownerConsolidation'));
    }
}
