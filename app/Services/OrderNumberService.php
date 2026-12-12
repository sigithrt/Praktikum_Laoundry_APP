<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\DocumentSequence;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class OrderNumberService
{
    /**
     * Hasilkan nomor nota urut harian per cabang dengan lockForUpdate().
     * Format: LDR-{KODE_CABANG}-{YYYYMMDD}-{6 DIGIT URUT}
     * Contoh: LDR-BPN-20261128-000123
     *
     * Dilarang menggunakan COUNT(*)+1 untuk menjamin integritas konkurensi.
     */
    public function generate(Branch $branch, ?string $date = null): string
    {
        $targetDate = $date ? Carbon::parse($date)->toDateString() : now($branch->timezone ?? 'Asia/Makassar')->toDateString();
        $dateFormatted = Carbon::parse($targetDate)->format('Ymd');
        $branchCode = strtoupper($branch->code);

        // Pastikan baris sequence tersedia tanpa race condition saat order pertama hari itu
        DB::table('document_sequences')->insertOrIgnore([
            'branch_id' => $branch->id,
            'type' => 'order',
            'seq_date' => $targetDate,
            'last_number' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Kunci baris sequence secara pesimistik di dalam transaksi aktif
        $sequence = DocumentSequence::where('branch_id', $branch->id)
            ->where('type', 'order')
            ->where('seq_date', $targetDate)
            ->lockForUpdate()
            ->firstOrFail();

        $nextNumber = $sequence->last_number + 1;
        $sequence->update(['last_number' => $nextNumber]);

        $paddedNumber = str_pad((string) $nextNumber, 6, '0', STR_PAD_LEFT);

        return "LDR-{$branchCode}-{$dateFormatted}-{$paddedNumber}";
    }
}
