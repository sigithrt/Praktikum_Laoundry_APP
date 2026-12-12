<?php

namespace App\Http\Controllers;

use App\Actions\CloseCashSession;
use App\Actions\OpenCashSession;
use App\Http\Requests\CloseCashSessionRequest;
use App\Http\Requests\OpenCashSessionRequest;
use App\Models\CashSession;
use App\Models\Payment;
use App\Services\BranchContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CashSessionController extends Controller
{
    public function __construct(
        protected BranchContext $branchContext
    ) {}

    public function index(Request $request): View
    {
        $branch = $this->branchContext->getActiveBranch();
        $user = $request->user();

        $myOpenSession = CashSession::with('user')
            ->where('branch_id', $branch->id)
            ->where('user_id', $user->id)
            ->where('status', 'open')
            ->first();

        $openSessions = CashSession::with('user')
            ->where('branch_id', $branch->id)
            ->where('status', 'open')
            ->latest('opened_at')
            ->get();

        $sessions = CashSession::with('user')
            ->where('branch_id', $branch->id)
            ->latest('opened_at')
            ->latest('id')
            ->paginate(15, ['*'], 'sessions_page')
            ->withQueryString();

        $recentPayments = Payment::with(['order.customer', 'paymentMethod', 'receiver'])
            ->where('branch_id', $branch->id)
            ->latest('paid_at')
            ->latest('id')
            ->paginate(15, ['*'], 'payments_page')
            ->withQueryString();

        return view('cash_sessions.index', compact(
            'branch',
            'myOpenSession',
            'openSessions',
            'sessions',
            'recentPayments'
        ));
    }

    public function open(OpenCashSessionRequest $request, OpenCashSession $openCashSession): RedirectResponse
    {
        $branch = $this->branchContext->getActiveBranch();

        try {
            $session = $openCashSession->execute(
                $branch,
                $request->user(),
                (int) $request->validated('opening_cash')
            );
        } catch (\InvalidArgumentException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        $formatted = number_format($session->opening_cash, 0, ',', '.');

        return redirect()
            ->route('cash-sessions.index')
            ->with('status', "Sesi kasir berhasil dibuka dengan kas awal Rp {$formatted}.");
    }

    public function close(
        CloseCashSessionRequest $request,
        CashSession $cashSession,
        CloseCashSession $closeCashSession
    ): RedirectResponse {
        $branch = $this->branchContext->getActiveBranch();

        if ($cashSession->branch_id !== $branch->id) {
            abort(403, 'Anda tidak memiliki akses ke sesi kasir cabang lain.');
        }

        try {
            $closed = $closeCashSession->execute(
                $branch,
                $cashSession,
                $request->user(),
                (int) $request->validated('actual_cash')
            );
        } catch (\InvalidArgumentException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        $diffFormatted = number_format($closed->difference_amount, 0, ',', '.');

        return redirect()
            ->route('cash-sessions.index')
            ->with('status', "Sesi kasir ditutup. Selisih kas: Rp {$diffFormatted}.");
    }
}
