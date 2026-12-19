<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Services\BranchContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function __construct(
        protected BranchContext $branchContext
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('reports.export');

        $branch = $this->branchContext->getActiveBranch();
        $user = $request->user();
        $actionFilter = trim((string) $request->query('action', ''));

        $query = AuditLog::with(['user', 'branch'])->latest('id');

        if (! $user->isOwner()) {
            $query->where('branch_id', $branch->id);
        } elseif ($request->query('scope') !== 'all') {
            $query->where(function ($q) use ($branch) {
                $q->where('branch_id', $branch->id)->orWhereNull('branch_id');
            });
        }

        if ($actionFilter !== '') {
            $query->where('action', 'like', "%{$actionFilter}%");
        }

        $logs = $query->paginate(25)->withQueryString();

        return view('audit_logs.index', compact('branch', 'logs', 'actionFilter'));
    }
}
