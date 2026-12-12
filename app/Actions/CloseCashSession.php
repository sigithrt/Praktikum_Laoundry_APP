<?php

namespace App\Actions;

use App\Models\Branch;
use App\Models\CashSession;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class CloseCashSession
{
    public function execute(Branch $branch, CashSession $session, User $actor, int $actualCash): CashSession
    {
        if ($actualCash < 0) {
            throw new \InvalidArgumentException('Kas fisik tidak boleh negatif.');
        }

        return DB::transaction(function () use ($branch, $session, $actor, $actualCash) {
            $lockedSession = CashSession::withoutBranchScope()
                ->where('id', $session->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedSession->branch_id !== $branch->id) {
                throw new \InvalidArgumentException('Sesi kasir ini bukan milik cabang aktif.');
            }

            if (! $lockedSession->isOpen()) {
                throw new \InvalidArgumentException('Sesi kasir ini sudah ditutup.');
            }

            if ($lockedSession->user_id !== $actor->id && ! ($actor->isOwner() || $actor->isAdminCabang())) {
                throw new \InvalidArgumentException('Anda tidak berhak menutup sesi kasir milik kasir lain.');
            }

            $cashPaymentsTotal = $lockedSession->totalValidCashPayments();

            $expectedCash = (int) $lockedSession->opening_cash + $cashPaymentsTotal;
            $differenceAmount = $actualCash - $expectedCash;

            $lockedSession->update([
                'closed_at'         => Carbon::now($branch->timezone ?? 'Asia/Makassar'),
                'expected_cash'     => $expectedCash,
                'actual_cash'       => $actualCash,
                'difference_amount' => $differenceAmount,
                'status'            => 'closed',
            ]);

            return $lockedSession->fresh(['user']);
        });
    }
}
