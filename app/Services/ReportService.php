<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ReportService
{
    /**
     * Metrik operasional harian untuk satu cabang aktif.
     * Membedakan dengan jelas Omzet Order (tagihan order masuk) vs Kas Diterima (pembayaran valid).
     */
    public function branchDashboardMetrics(Branch $branch, ?string $date = null): array
    {
        $timezone = $branch->timezone ?? 'Asia/Makassar';
        $targetDate = $date ? Carbon::parse($date, $timezone) : Carbon::now($timezone);
        $startOfDay = $targetDate->copy()->startOfDay()->toDateTimeString();
        $endOfDay = $targetDate->copy()->endOfDay()->toDateTimeString();

        $ordersToday = Order::withoutBranchScope()
            ->where('branch_id', $branch->id)
            ->where('status', '!=', 'cancelled')
            ->whereBetween('received_at', [$startOfDay, $endOfDay])
            ->count();

        $inProgressCount = Order::withoutBranchScope()
            ->where('branch_id', $branch->id)
            ->whereIn('status', ['received', 'processing'])
            ->count();

        $readyCount = Order::withoutBranchScope()
            ->where('branch_id', $branch->id)
            ->where('status', 'ready')
            ->count();

        $revenueToday = (int) Order::withoutBranchScope()
            ->where('branch_id', $branch->id)
            ->where('status', '!=', 'cancelled')
            ->whereBetween('received_at', [$startOfDay, $endOfDay])
            ->sum('total_amount');

        $cashReceivedToday = (int) Payment::withoutBranchScope()
            ->where('branch_id', $branch->id)
            ->where('status', 'valid')
            ->whereBetween('paid_at', [$startOfDay, $endOfDay])
            ->sum('amount');

        $unpaidStats = Order::withoutBranchScope()
            ->where('branch_id', $branch->id)
            ->where('status', '!=', 'cancelled')
            ->whereIn('payment_status', ['unpaid', 'partial'])
            ->selectRaw('COUNT(*) as unpaid_count, COALESCE(SUM(total_amount - paid_amount), 0) as receivables_total')
            ->first();

        return [
            'branch_id'           => $branch->id,
            'branch_code'         => $branch->code,
            'branch_name'         => $branch->name,
            'orders_today'        => $ordersToday,
            'in_progress_count'   => $inProgressCount,
            'ready_count'         => $readyCount,
            'revenue_today'       => $revenueToday,
            'cash_received_today' => $cashReceivedToday,
            'unpaid_count'        => (int) ($unpaidStats->unpaid_count ?? 0),
            'receivables_total'   => (int) ($unpaidStats->receivables_total ?? 0),
        ];
    }

    /**
     * Konsolidasi seluruh cabang aktif untuk Owner.
     * Total owner dijamin sama dengan penjumlahan seluruh metrik tiap cabang.
     */
    public function ownerConsolidationMetrics(?string $date = null): array
    {
        $branches = Branch::where('is_active', true)->orderBy('code')->get();

        $perBranch = $branches->map(fn (Branch $branch) => $this->branchDashboardMetrics($branch, $date));

        $totals = [
            'orders_today'        => $perBranch->sum('orders_today'),
            'in_progress_count'   => $perBranch->sum('in_progress_count'),
            'ready_count'         => $perBranch->sum('ready_count'),
            'revenue_today'       => $perBranch->sum('revenue_today'),
            'cash_received_today' => $perBranch->sum('cash_received_today'),
            'unpaid_count'        => $perBranch->sum('unpaid_count'),
            'receivables_total'   => $perBranch->sum('receivables_total'),
        ];

        $unpaidOrders = Order::withoutBranchScope()
            ->with(['branch', 'customer'])
            ->where('status', '!=', 'cancelled')
            ->whereIn('payment_status', ['unpaid', 'partial'])
            ->orderByDesc('received_at')
            ->limit(15)
            ->get();

        return [
            'branches'      => $perBranch,
            'totals'        => $totals,
            'unpaid_orders' => $unpaidOrders,
        ];
    }

    /**
     * Ringkasan KPI periode filter.
     */
    public function summaryMetrics(array $branchIds, string $dateFrom, string $dateTo): array
    {
        [$start, $end] = $this->dateRange($dateFrom, $dateTo);

        $orderStats = Order::withoutBranchScope()
            ->whereIn('branch_id', $branchIds)
            ->where('status', '!=', 'cancelled')
            ->whereBetween('received_at', [$start, $end])
            ->selectRaw('COUNT(*) as total_orders, COALESCE(SUM(total_amount), 0) as total_omzet')
            ->first();

        $cashReceived = (int) Payment::withoutBranchScope()
            ->whereIn('branch_id', $branchIds)
            ->where('status', 'valid')
            ->whereBetween('paid_at', [$start, $end])
            ->sum('amount');

        $receivables = (int) Order::withoutBranchScope()
            ->whereIn('branch_id', $branchIds)
            ->where('status', '!=', 'cancelled')
            ->whereIn('payment_status', ['unpaid', 'partial'])
            ->whereBetween('received_at', [$start, $end])
            ->selectRaw('COALESCE(SUM(total_amount - paid_amount), 0) as total')
            ->value('total');

        return [
            'total_orders'  => (int) ($orderStats->total_orders ?? 0),
            'total_omzet'   => (int) ($orderStats->total_omzet ?? 0),
            'cash_received' => $cashReceived,
            'receivables'   => $receivables,
        ];
    }

    /**
     * Laporan penjualan harian, mingguan, atau bulanan.
     * Membedakan Omzet Order vs Kas Diterima.
     */
    public function salesByPeriod(array $branchIds, string $dateFrom, string $dateTo, string $period = 'daily'): Collection
    {
        [$start, $end] = $this->dateRange($dateFrom, $dateTo);

        $orders = Order::withoutBranchScope()
            ->whereIn('branch_id', $branchIds)
            ->where('status', '!=', 'cancelled')
            ->whereBetween('received_at', [$start, $end])
            ->get(['received_at', 'total_amount']);

        $payments = Payment::withoutBranchScope()
            ->whereIn('branch_id', $branchIds)
            ->where('status', 'valid')
            ->whereBetween('paid_at', [$start, $end])
            ->get(['paid_at', 'amount']);

        $buckets = [];

        foreach ($orders as $order) {
            [$key, $label] = $this->periodBucket($order->received_at, $period);
            if (! isset($buckets[$key])) {
                $buckets[$key] = ['period_key' => $key, 'period_label' => $label, 'orders_count' => 0, 'omzet_order' => 0, 'kas_diterima' => 0];
            }
            $buckets[$key]['orders_count']++;
            $buckets[$key]['omzet_order'] += (int) $order->total_amount;
        }

        foreach ($payments as $payment) {
            [$key, $label] = $this->periodBucket($payment->paid_at, $period);
            if (! isset($buckets[$key])) {
                $buckets[$key] = ['period_key' => $key, 'period_label' => $label, 'orders_count' => 0, 'omzet_order' => 0, 'kas_diterima' => 0];
            }
            $buckets[$key]['kas_diterima'] += (int) $payment->amount;
        }

        krsort($buckets);

        return collect(array_values($buckets));
    }

    /**
     * Laporan penjualan per layanan berdasarkan snapshot order_items.
     */
    public function salesByService(array $branchIds, string $dateFrom, string $dateTo): Collection
    {
        [$start, $end] = $this->dateRange($dateFrom, $dateTo);

        return OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->whereIn('orders.branch_id', $branchIds)
            ->where('orders.status', '!=', 'cancelled')
            ->whereBetween('orders.received_at', [$start, $end])
            ->groupBy('order_items.service_name_snapshot', 'order_items.unit_snapshot')
            ->selectRaw('
                order_items.service_name_snapshot as service_name,
                order_items.unit_snapshot as unit,
                COUNT(*) as item_count,
                SUM(order_items.quantity) as total_qty,
                SUM(order_items.subtotal) as total_omzet
            ')
            ->orderByDesc('total_omzet')
            ->get();
    }

    /**
     * Perbandingan kinerja antar cabang pada rentang tanggal.
     */
    public function branchComparison(array $branchIds, string $dateFrom, string $dateTo): Collection
    {
        [$start, $end] = $this->dateRange($dateFrom, $dateTo);

        $branches = Branch::whereIn('id', $branchIds)->orderBy('code')->get();

        $orderAgg = Order::withoutBranchScope()
            ->whereIn('branch_id', $branchIds)
            ->where('status', '!=', 'cancelled')
            ->whereBetween('received_at', [$start, $end])
            ->groupBy('branch_id')
            ->selectRaw("
                branch_id,
                COUNT(*) as orders_count,
                COALESCE(SUM(total_amount), 0) as omzet_order,
                COALESCE(SUM(CASE WHEN payment_status IN ('unpaid', 'partial') THEN total_amount - paid_amount ELSE 0 END), 0) as piutang_order
            ")
            ->get()
            ->keyBy('branch_id');

        $paymentAgg = Payment::withoutBranchScope()
            ->whereIn('branch_id', $branchIds)
            ->where('status', 'valid')
            ->whereBetween('paid_at', [$start, $end])
            ->groupBy('branch_id')
            ->selectRaw('branch_id, COALESCE(SUM(amount), 0) as kas_diterima')
            ->get()
            ->keyBy('branch_id');

        return $branches->map(function (Branch $branch) use ($orderAgg, $paymentAgg) {
            $o = $orderAgg->get($branch->id);
            $p = $paymentAgg->get($branch->id);

            return [
                'branch_id'     => $branch->id,
                'branch_code'   => $branch->code,
                'branch_name'   => $branch->name,
                'orders_count'  => (int) ($o->orders_count ?? 0),
                'omzet_order'   => (int) ($o->omzet_order ?? 0),
                'kas_diterima'  => (int) ($p->kas_diterima ?? 0),
                'piutang_order' => (int) ($o->piutang_order ?? 0),
            ];
        });
    }

    /**
     * Laporan kas diterima per metode pembayaran.
     */
    public function salesByPaymentMethod(array $branchIds, string $dateFrom, string $dateTo): Collection
    {
        [$start, $end] = $this->dateRange($dateFrom, $dateTo);

        return DB::table('payments')
            ->join('payment_methods', 'payment_methods.id', '=', 'payments.payment_method_id')
            ->whereIn('payments.branch_id', $branchIds)
            ->where('payments.status', 'valid')
            ->whereBetween('payments.paid_at', [$start, $end])
            ->groupBy('payment_methods.id', 'payment_methods.code', 'payment_methods.name', 'payment_methods.type')
            ->selectRaw('
                payment_methods.code,
                payment_methods.name,
                payment_methods.type,
                COUNT(*) as trx_count,
                SUM(payments.amount) as total_amount
            ')
            ->orderByDesc('total_amount')
            ->get();
    }

    /**
     * Daftar order dengan sisa piutang (unpaid / partial) yang tidak dibatalkan.
     */
    public function receivablesList(array $branchIds, ?string $dateFrom = null, ?string $dateTo = null): Collection
    {
        $query = Order::withoutBranchScope()
            ->with(['branch', 'customer'])
            ->whereIn('branch_id', $branchIds)
            ->where('status', '!=', 'cancelled')
            ->whereIn('payment_status', ['unpaid', 'partial'])
            ->whereColumn('total_amount', '>', 'paid_amount')
            ->orderByDesc('received_at');

        if ($dateFrom && $dateTo) {
            [$start, $end] = $this->dateRange($dateFrom, $dateTo);
            $query->whereBetween('received_at', [$start, $end]);
        }

        return $query->get();
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function dateRange(string $dateFrom, string $dateTo): array
    {
        $start = Carbon::parse($dateFrom)->startOfDay()->toDateTimeString();
        $end = Carbon::parse($dateTo)->endOfDay()->toDateTimeString();

        return [$start, $end];
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function periodBucket(Carbon $dt, string $period): array
    {
        return match ($period) {
            'weekly' => [
                $dt->format('o-\WW'),
                'Minggu ' . $dt->format('W') . ' (' . $dt->copy()->startOfWeek()->format('d M') . ' - ' . $dt->copy()->endOfWeek()->format('d M Y') . ')',
            ],
            'monthly' => [
                $dt->format('Y-m'),
                $dt->translatedFormat('F Y'),
            ],
            default => [
                $dt->format('Y-m-d'),
                $dt->format('d M Y'),
            ],
        };
    }
}
