<?php

namespace App\Actions;

use App\Models\Branch;
use App\Models\CashSession;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class VoidPayment
{
    /**
     * Batalkan (void) pembayaran tanpa menghapus fisik, lalu hitung ulang status bayar order.
     */
    public function execute(Branch $branch, Payment $payment, User $actor): Payment
    {
        return DB::transaction(function () use ($branch, $payment) {
            $lockedOrder = Order::withoutBranchScope()
                ->where('id', $payment->order_id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedOrder->branch_id !== $branch->id) {
                throw new \InvalidArgumentException('Pembayaran ini bukan milik cabang aktif.');
            }

            $lockedPayment = Payment::withoutBranchScope()
                ->where('id', $payment->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedPayment->status === 'void') {
                throw new \InvalidArgumentException('Pembayaran ini sudah berstatus void.');
            }

            if ($lockedPayment->cash_session_id) {
                $session = CashSession::withoutBranchScope()->find($lockedPayment->cash_session_id);
                if ($session && ! $session->isOpen()) {
                    throw new \InvalidArgumentException('Pembayaran pada sesi kasir yang sudah ditutup tidak dapat di-void.');
                }
            }

            $lockedPayment->update(['status' => 'void']);
            $lockedOrder->recalculatePaymentTotals();

            return $lockedPayment->fresh(['paymentMethod', 'receiver', 'order']);
        });
    }
}
