<?php

namespace App\Http\Controllers;

use App\Actions\ChangeItemStatus;
use App\Actions\CompleteOrder;
use App\Http\Requests\ChangeItemStatusRequest;
use App\Models\Order;
use App\Models\OrderItem;
use App\Services\BranchContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductionController extends Controller
{
    public function __construct(
        protected BranchContext $branchContext
    ) {}

    public function index(Request $request): View
    {
        $branch = $this->branchContext->getActiveBranch();

        // Tab utama: queue (antrean aktif), qc (QC & kendala), ready (siap diambil / serah terima), completed (selesai)
        $tab = $request->query('tab', 'queue');
        if (! in_array($tab, ['queue', 'qc', 'ready', 'completed'], true)) {
            $tab = 'queue';
        }

        $itemStatus = $request->query('item_status', 'all');
        $dateFrom = $request->query('date_from');
        $dateTo = $request->query('date_to');
        $search = trim((string) $request->query('q', ''));

        // Hitung ringkasan item aktif per status pada cabang ini
        $statusCounts = OrderItem::query()
            ->whereHas('order', function ($q) use ($branch) {
                $q->where('branch_id', $branch->id)
                  ->whereIn('status', ['received', 'processing', 'ready']);
            })
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $readyOrdersCount = Order::where('branch_id', $branch->id)
            ->where('status', 'ready')
            ->count();

        $completedOrdersCount = Order::where('branch_id', $branch->id)
            ->where('status', 'completed')
            ->count();

        $items = collect();
        $orders = collect();

        if (in_array($tab, ['ready', 'completed'], true)) {
            $orderQuery = Order::with(['customer', 'items', 'creator'])
                ->where('branch_id', $branch->id)
                ->where('status', $tab)
                ->orderBy('estimated_completion_at')
                ->latest('id');

            if ($dateFrom) {
                $orderQuery->whereDate('received_at', '>=', $dateFrom);
            }
            if ($dateTo) {
                $orderQuery->whereDate('received_at', '<=', $dateTo);
            }
            if ($search !== '') {
                $orderQuery->where(function ($q) use ($search) {
                    $q->where('order_number', 'like', "%{$search}%")
                      ->orWhereHas('customer', function ($cq) use ($search) {
                          $cq->where('name', 'like', "%{$search}%")
                             ->orWhere('phone', 'like', "%{$search}%");
                      });
                });
            }

            $orders = $orderQuery->paginate(15)->withQueryString();
        } else {
            $itemQuery = OrderItem::with(['order.customer', 'statusHistories.changedBy'])
                ->whereHas('order', function ($q) use ($branch, $dateFrom, $dateTo, $search) {
                    $q->where('branch_id', $branch->id)
                      ->whereIn('status', ['received', 'processing']);

                    if ($dateFrom) {
                        $q->whereDate('received_at', '>=', $dateFrom);
                    }
                    if ($dateTo) {
                        $q->whereDate('received_at', '<=', $dateTo);
                    }
                    if ($search !== '') {
                        $q->where(function ($sq) use ($search) {
                            $sq->where('order_number', 'like', "%{$search}%")
                               ->orWhereHas('customer', function ($cq) use ($search) {
                                   $cq->where('name', 'like', "%{$search}%")
                                      ->orWhere('phone', 'like', "%{$search}%");
                               });
                        });
                    }
                });

            if ($tab === 'qc') {
                $itemQuery->whereIn('status', ['finishing', 'quality_check', 'problem']);
            } elseif ($itemStatus !== 'all') {
                $itemQuery->where('status', $itemStatus);
            }

            $items = $itemQuery
                ->orderByRaw("CASE status
                    WHEN 'problem' THEN 1
                    WHEN 'quality_check' THEN 2
                    WHEN 'received' THEN 3
                    WHEN 'washing' THEN 4
                    WHEN 'drying' THEN 5
                    WHEN 'ironing' THEN 6
                    WHEN 'finishing' THEN 7
                    WHEN 'ready' THEN 8
                    ELSE 9 END")
                ->orderBy('id')
                ->paginate(20)
                ->withQueryString();
        }

        $statusLabels = OrderItem::STATUS_LABELS;

        return view('production.index', compact(
            'branch',
            'tab',
            'itemStatus',
            'dateFrom',
            'dateTo',
            'search',
            'statusCounts',
            'readyOrdersCount',
            'completedOrdersCount',
            'items',
            'orders',
            'statusLabels'
        ));
    }

    public function updateItemStatus(
        ChangeItemStatusRequest $request,
        OrderItem $orderItem,
        ChangeItemStatus $changeItemStatus
    ): RedirectResponse {
        $branch = $this->branchContext->getActiveBranch();

        // Pastikan item milik cabang aktif (Order memakai BelongsToBranch, tanpa scope untuk deteksi lintas cabang)
        $order = Order::withoutBranchScope()->find($orderItem->order_id);
        if (! $order || $order->branch_id !== $branch->id) {
            abort(403, 'Anda tidak memiliki akses untuk mengubah item produksi cabang lain.');
        }

        try {
            $updated = $changeItemStatus->execute(
                $branch,
                $orderItem,
                $request->user(),
                $request->validated('to_status'),
                $request->validated('note')
            );
        } catch (\InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        $label = OrderItem::STATUS_LABELS[$updated->status] ?? $updated->status;

        return back()->with('status', "Status item '{$updated->service_name_snapshot}' diperbarui menjadi {$label}.");
    }

    public function complete(Request $request, Order $order, CompleteOrder $completeOrder): RedirectResponse
    {
        $user = $request->user();
        if (! ($user && ($user->isOwner() || $user->isAdminCabang() || $user->isKasir()))) {
            abort(403, 'Hanya kasir, admin cabang, atau owner yang dapat melakukan serah terima order.');
        }

        $branch = $this->branchContext->getActiveBranch();

        if ($order->branch_id !== $branch->id) {
            abort(403, 'Anda tidak memiliki akses ke order cabang lain.');
        }

        try {
            $completed = $completeOrder->execute($branch, $order, $user);
        } catch (\InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('status', "Order {$completed->order_number} telah diserahterimakan (Selesai).");
    }
}
