<?php

namespace App\Actions;

use App\Models\Branch;
use App\Models\CashSession;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class OpenCashSession
{
    public function execute(Branch $branch, User $user, int $openingCash): CashSession
    {
        if ($openingCash < 0) {
            throw new \InvalidArgumentException('Kas awal tidak boleh negatif.');
        }

        return DB::transaction(function () use ($branch, $user, $openingCash) {
            $existingOpen = CashSession::withoutBranchScope()
                ->where('branch_id', $branch->id)
                ->where('user_id', $user->id)
                ->where('status', 'open')
                ->lockForUpdate()
                ->exists();

            if ($existingOpen) {
                throw new \InvalidArgumentException('Anda masih memiliki sesi kasir yang terbuka pada cabang ini.');
            }

            return CashSession::create([
                'branch_id'    => $branch->id,
                'user_id'      => $user->id,
                'opened_at'    => Carbon::now($branch->timezone ?? 'Asia/Makassar'),
                'opening_cash' => $openingCash,
                'status'       => 'open',
            ]);
        });
    }
}
