<?php

namespace App\Actions;

use App\Models\Branch;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\DB;

class CompleteOrder
{
    public function __construct(
        private AuditLogger $auditLogger
    ) {}

    /**
     * Tandai order telah diserahterimakan ke pelanggan (status = completed).
     * Hanya diizinkan jika seluruh item berstatus ready dan order berstatus ready.
     */
    public function execute(Branch $branch, Order $order, User $actor): Order
    {
        return DB::transaction(function () use ($branch, $order, $actor) {
            $lockedOrder = Order::withoutBranchScope()
                ->where('id', $order->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedOrder->branch_id !== $branch->id) {
                throw new \InvalidArgumentException('Order ini bukan milik cabang aktif.');
            }

            if ($lockedOrder->status !== 'ready') {
                throw new \InvalidArgumentException(
                    'Order hanya dapat diserahterimakan jika seluruh item berstatus siap diambil (ready).'
                );
            }

            $hasUnreadyItem = OrderItem::where('order_id', $lockedOrder->id)
                ->where('status', '!=', 'ready')
                ->exists();

            if ($hasUnreadyItem) {
                throw new \InvalidArgumentException(
                    'Masih ada item pada order ini yang belum berstatus ready.'
                );
            }

            $oldStatus = $lockedOrder->status;
            $lockedOrder->update(['status' => 'completed']);

            $this->auditLogger->log(
                'order.completed',
                $lockedOrder,
                ['status' => $oldStatus],
                ['status' => 'completed', 'order_number' => $lockedOrder->order_number],
                $branch->id,
                $actor
            );

            return $lockedOrder->fresh(['customer', 'items', 'creator', 'branch']);
        });
    }
}
