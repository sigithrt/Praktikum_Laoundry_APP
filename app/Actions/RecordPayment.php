<?php

namespace App\Actions;

use App\Models\Branch;
use App\Models\CashSession;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\OrderNumberService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class RecordPayment
{
    public function __construct(
        private OrderNumberService $orderNumberService,
        private AuditLogger $auditLogger,
    ) {}

    /**
     * Catat pembayaran order dengan lockForUpdate() dan idempotency_key unik.
     * Retry dengan key yang sama mengembalikan pembayaran yang sudah tercatat tanpa menggandakan.
     */
    public function execute(Branch $branch, Order $order, User $receiver, array $data): Payment
    {
        $idempotencyKey = trim((string) ($data['idempotency_key'] ?? ''));
        if ($idempotencyKey === '') {
            throw new \InvalidArgumentException('Idempotency key pembayaran wajib diisi.');
        }

        return DB::transaction(function () use ($branch, $order, $receiver, $data, $idempotencyKey) {
            // 1. Kunci baris order agar pembayaran paralel atau retry terurut aman
            $lockedOrder = Order::withoutBranchScope()
                ->where('id', $order->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedOrder->branch_id !== $branch->id) {
                throw new \InvalidArgumentException('Order ini bukan milik cabang aktif.');
            }

            // 2. Cek idempotency_key lebih dulu: retry harus mengembalikan transaksi yang sama
            $existing = Payment::withoutBranchScope()
                ->where('idempotency_key', $idempotencyKey)
                ->first();

            if ($existing) {
                if ($existing->order_id !== $lockedOrder->id || $existing->branch_id !== $branch->id) {
                    throw new \InvalidArgumentException('Idempotency key sudah digunakan oleh transaksi lain.');
                }

                return $existing->load(['paymentMethod', 'receiver', 'order']);
            }

            if ($lockedOrder->status === 'cancelled') {
                throw new \InvalidArgumentException('Order yang sudah dibatalkan tidak dapat menerima pembayaran.');
            }

            // 3. Validasi metode pembayaran aktif
            $paymentMethod = PaymentMethod::where('id', $data['payment_method_id'])
                ->where('is_active', true)
                ->first();

            if (! $paymentMethod) {
                throw new \InvalidArgumentException('Metode pembayaran tidak ditemukan atau nonaktif.');
            }

            $amount = (int) ($data['amount'] ?? 0);
            if ($amount <= 0) {
                throw new \InvalidArgumentException('Nominal pembayaran harus lebih dari Rp 0.');
            }

            // 4. Hitung sisa tagihan aktual dari pembayaran valid di DB
            $currentPaid = (int) Payment::withoutBranchScope()
                ->where('order_id', $lockedOrder->id)
                ->where('status', 'valid')
                ->sum('amount');

            $remaining = max(0, (int) $lockedOrder->total_amount - $currentPaid);

            if ($amount > $remaining) {
                $formattedRemaining = number_format($remaining, 0, ',', '.');
                throw new \InvalidArgumentException(
                    "Nominal pembayaran melebihi sisa tagihan (sisa: Rp {$formattedRemaining})."
                );
            }

            // 5. Kaitkan ke sesi kasir yang sedang terbuka pada cabang (jika ada)
            $openSession = CashSession::withoutBranchScope()
                ->where('branch_id', $branch->id)
                ->where('status', 'open')
                ->orderByRaw('CASE WHEN user_id = ? THEN 0 ELSE 1 END', [$receiver->id])
                ->latest('opened_at')
                ->first();

            $now = Carbon::now($branch->timezone ?? 'Asia/Makassar');
            $paymentNumber = $this->orderNumberService->generatePaymentNumber($branch, $now->toDateString());

            $payment = Payment::create([
                'order_id'          => $lockedOrder->id,
                'branch_id'         => $branch->id,
                'cash_session_id'   => $openSession?->id,
                'payment_method_id' => $paymentMethod->id,
                'payment_number'    => $paymentNumber,
                'amount'            => $amount,
                'paid_at'           => $now,
                'reference_number'  => ! empty($data['reference_number']) ? trim((string) $data['reference_number']) : null,
                'status'            => 'valid',
                'received_by'       => $receiver->id,
                'idempotency_key'   => $idempotencyKey,
            ]);

            // 6. Hitung ulang paid_amount dan payment_status order
            $lockedOrder->recalculatePaymentTotals();
            $lockedOrder->refresh();

            $this->auditLogger->log(
                'payment.recorded',
                $payment,
                null,
                [
                    'payment_number' => $payment->payment_number,
                    'order_id'       => $lockedOrder->id,
                    'order_number'   => $lockedOrder->order_number,
                    'amount'         => $amount,
                    'method'         => $paymentMethod->name,
                    'payment_status' => $lockedOrder->payment_status,
                ],
                $branch->id,
                $receiver
            );

            return $payment->load(['paymentMethod', 'receiver', 'order']);
        });
    }
}
