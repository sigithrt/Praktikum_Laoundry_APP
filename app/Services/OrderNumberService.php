<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\DocumentSequence;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class OrderNumberService
{
    /**
     * Hasilkan nomor nota order urut harian per cabang dengan lockForUpdate().
     * Format: LDR-{KODE_CABANG}-{YYYYMMDD}-{6 DIGIT URUT}
     */
    public function generate(Branch $branch, ?string $date = null): string
    {
        return $this->generateForType($branch, 'order', 'LDR', $date);
    }

    /**
     * Hasilkan nomor kuitansi pembayaran urut harian per cabang dengan lockForUpdate().
     * Format: PAY-{KODE_CABANG}-{YYYYMMDD}-{6 DIGIT URUT}
     */
    public function generatePaymentNumber(Branch $branch, ?string $date = null): string
    {
        return $this->generateForType($branch, 'payment', 'PAY', $date);
    }

    /**
     * Hasilkan nomor dokumen urut harian per cabang menggunakan lockForUpdate().
     * Dilarang menggunakan COUNT(*)+1 untuk menjamin integritas konkurensi.
     */
    public function generateForType(Branch $branch, string $type, string $prefix, ?string $date = null): string
    {
        $targetDate = $date ? Carbon::parse($date)->toDateString() : now($branch->timezone ?? 'Asia/Makassar')->toDateString();
        $dateFormatted = Carbon::parse($targetDate)->format('Ymd');
        $branchCode = strtoupper($branch->code);

        DB::table('document_sequences')->insertOrIgnore([
            'branch_id' => $branch->id,
            'type' => $type,
            'seq_date' => $targetDate,
            'last_number' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $sequence = DocumentSequence::where('branch_id', $branch->id)
            ->where('type', $type)
            ->where('seq_date', $targetDate)
            ->lockForUpdate()
            ->firstOrFail();

        $nextNumber = $sequence->last_number + 1;
        $sequence->update(['last_number' => $nextNumber]);

        $paddedNumber = str_pad((string) $nextNumber, 6, '0', STR_PAD_LEFT);

        return "{$prefix}-{$branchCode}-{$dateFormatted}-{$paddedNumber}";
    }
}
