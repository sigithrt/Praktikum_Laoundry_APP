<?php

namespace App\Http\Controllers;

use App\Actions\RecordPayment;
use App\Actions\VoidPayment;
use App\Http\Requests\RecordPaymentRequest;
use App\Models\Order;
use App\Models\Payment;
use App\Services\BranchContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class PaymentController extends Controller
{
    public function __construct(
        protected BranchContext $branchContext
    ) {}

    public function store(RecordPaymentRequest $request, Order $order, RecordPayment $recordPayment): RedirectResponse
    {
        Gate::authorize('payments.create', $order);

        $branch = $this->branchContext->getActiveBranch();

        if ($order->branch_id !== $branch->id) {
            abort(403, 'Anda tidak memiliki akses ke order cabang lain.');
        }

        try {
            $payment = $recordPayment->execute($branch, $order, $request->user(), $request->validated());
        } catch (\InvalidArgumentException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        $formattedAmount = number_format($payment->amount, 0, ',', '.');

        return redirect()
            ->route('orders.show', $order)
            ->with('status', "Pembayaran {$payment->payment_number} sebesar Rp {$formattedAmount} berhasil dicatat.");
    }

    public function void(Request $request, Payment $payment, VoidPayment $voidPayment): RedirectResponse
    {
        $user = $request->user();
        if (! ($user && ($user->isOwner() || $user->isAdminCabang()))) {
            abort(403, 'Hanya admin cabang atau owner yang dapat membatalkan (void) pembayaran.');
        }

        $branch = $this->branchContext->getActiveBranch();

        if ($payment->branch_id !== $branch->id) {
            abort(403, 'Anda tidak memiliki akses ke pembayaran cabang lain.');
        }

        try {
            $voided = $voidPayment->execute($branch, $payment, $user);
        } catch (\InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('status', "Pembayaran {$voided->payment_number} telah di-void dan tagihan order dihitung ulang.");
    }
}
