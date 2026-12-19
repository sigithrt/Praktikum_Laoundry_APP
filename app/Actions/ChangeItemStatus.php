<?php

namespace App\Actions;

use App\Models\Branch;
use App\Models\ItemStatusHistory;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use App\Services\AuditLogger;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class ChangeItemStatus
{
    public function __construct(
        private AuditLogger $auditLogger
    ) {}
    /**
     * Peta transisi status item produksi yang diizinkan.
     *
     * @var array<string, list<string>>
     */
    public const ALLOWED_TRANSITIONS = [
        'received'      => ['washing', 'drying', 'problem'],
        'washing'       => ['drying', 'ironing', 'finishing', 'quality_check', 'problem'],
        'drying'        => ['ironing', 'finishing', 'quality_check', 'problem'],
        'ironing'       => ['finishing', 'quality_check', 'problem'],
        'finishing'     => ['quality_check', 'ready', 'problem'],
        'quality_check' => ['ready', 'washing', 'drying', 'ironing', 'finishing', 'problem'],
        'problem'       => ['washing', 'drying', 'ironing', 'finishing', 'quality_check', 'ready'],
        'ready'         => ['quality_check', 'problem'],
    ];

    /**
     * Dapatkan daftar status tujuan yang valid untuk status saat ini.
     *
     * @return list<string>
     */
    public static function allowedNextStatuses(string $currentStatus): array
    {
        return self::ALLOWED_TRANSITIONS[$currentStatus] ?? [];
    }

    /**
     * Ubah status item produksi melalui transaksi dan catat histori.
     * Status order induk disinkronkan otomatis (semua item ready -> order ready).
     */
    public function execute(
        Branch $branch,
        OrderItem $item,
        User $actor,
        string $toStatus,
        ?string $note = null
    ): OrderItem {
        return DB::transaction(function () use ($branch, $item, $actor, $toStatus, $note) {
            // Kunci order induk agar pembaruan status order dari beberapa item tetap konsisten
            $order = Order::withoutBranchScope()
                ->where('id', $item->order_id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($order->branch_id !== $branch->id) {
                throw new \InvalidArgumentException('Item ini bukan milik cabang aktif.');
            }

            if (in_array($order->status, ['cancelled', 'completed'], true)) {
                throw new \InvalidArgumentException(
                    'Status item tidak dapat diubah karena order sudah selesai atau dibatalkan.'
                );
            }

            $lockedItem = OrderItem::where('id', $item->id)
                ->lockForUpdate()
                ->firstOrFail();

            $fromStatus = $lockedItem->status;

            if ($fromStatus === $toStatus) {
                throw new \InvalidArgumentException('Status tujuan sama dengan status item saat ini.');
            }

            $allowed = self::allowedNextStatuses($fromStatus);
            if (! in_array($toStatus, $allowed, true)) {
                throw new \InvalidArgumentException(
                    "Transisi status dari '{$fromStatus}' ke '{$toStatus}' tidak diizinkan."
                );
            }

            $now = Carbon::now($branch->timezone ?? 'Asia/Makassar');

            // 1. Perbarui status item
            $lockedItem->update(['status' => $toStatus]);

            // 2. Catat riwayat perubahan status
            ItemStatusHistory::create([
                'order_item_id' => $lockedItem->id,
                'from_status'   => $fromStatus,
                'to_status'     => $toStatus,
                'note'          => $note ? trim($note) : null,
                'changed_by'    => $actor->id,
                'created_at'    => $now,
            ]);

            // 3. Sinkronkan ringkasan status order induk
            $itemStatuses = OrderItem::where('order_id', $order->id)
                ->pluck('status');

            $allReady = $itemStatuses->isNotEmpty() && $itemStatuses->every(fn (string $s) => $s === 'ready');
            $allReceived = $itemStatuses->isNotEmpty() && $itemStatuses->every(fn (string $s) => $s === 'received');

            if ($allReady) {
                $newOrderStatus = 'ready';
            } elseif ($allReceived) {
                $newOrderStatus = 'received';
            } else {
                $newOrderStatus = 'processing';
            }

            $oldOrderStatus = $order->status;
            if ($order->status !== $newOrderStatus) {
                $order->update(['status' => $newOrderStatus]);

                if (in_array($newOrderStatus, ['ready', 'completed'], true) || $oldOrderStatus === 'ready') {
                    $this->auditLogger->log(
                        'order.status_changed',
                        $order,
                        ['status' => $oldOrderStatus],
                        ['status' => $newOrderStatus, 'order_number' => $order->order_number],
                        $branch->id,
                        $actor
                    );
                }
            }

            if (in_array($toStatus, ['ready', 'problem'], true)) {
                $this->auditLogger->log(
                    'item.important_status',
                    $lockedItem,
                    ['status' => $fromStatus],
                    ['status' => $toStatus, 'note' => $note, 'order_id' => $order->id],
                    $branch->id,
                    $actor
                );
            }

            return $lockedItem->fresh(['order', 'statusHistories.changedBy']);
        });
    }
}
