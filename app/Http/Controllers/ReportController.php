<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Services\BranchContext;
use App\Services\ReportService;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function __construct(
        protected BranchContext $branchContext,
        protected ReportService $reportService
    ) {}

    public function index(Request $request): View
    {
        $this->authorizeReportViewer($request);

        $activeBranch = $this->branchContext->getActiveBranch();
        $user = $request->user();
        $timezone = $activeBranch->timezone ?? 'Asia/Makassar';

        $dateFrom = $request->query('date_from', now($timezone)->startOfMonth()->toDateString());
        $dateTo = $request->query('date_to', now($timezone)->toDateString());
        $period = in_array($request->query('period'), ['daily', 'weekly', 'monthly'], true)
            ? $request->query('period')
            : 'daily';

        [$branchIds, $selectedBranch] = $this->resolveBranches($request, $activeBranch);

        $branches = $user->isOwner()
            ? Branch::where('is_active', true)->orderBy('code')->get()
            : collect([$activeBranch]);

        $summary = $this->reportService->summaryMetrics($branchIds, $dateFrom, $dateTo);
        $periodRows = $this->reportService->salesByPeriod($branchIds, $dateFrom, $dateTo, $period);
        $serviceRows = $this->reportService->salesByService($branchIds, $dateFrom, $dateTo);
        $branchRows = $this->reportService->branchComparison($branchIds, $dateFrom, $dateTo);
        $paymentMethodRows = $this->reportService->salesByPaymentMethod($branchIds, $dateFrom, $dateTo);
        $receivableRows = $this->reportService->receivablesList($branchIds, $dateFrom, $dateTo);

        return view('reports.index', compact(
            'activeBranch',
            'branches',
            'selectedBranch',
            'dateFrom',
            'dateTo',
            'period',
            'summary',
            'periodRows',
            'serviceRows',
            'branchRows',
            'paymentMethodRows',
            'receivableRows'
        ));
    }

    public function export(Request $request): StreamedResponse
    {
        $this->authorizeReportViewer($request);

        $activeBranch = $this->branchContext->getActiveBranch();
        $timezone = $activeBranch->timezone ?? 'Asia/Makassar';

        $dateFrom = $request->query('date_from', now($timezone)->startOfMonth()->toDateString());
        $dateTo = $request->query('date_to', now($timezone)->toDateString());
        $period = in_array($request->query('period'), ['daily', 'weekly', 'monthly'], true)
            ? $request->query('period')
            : 'daily';
        $type = $request->query('type', 'period');

        [$branchIds, $selectedBranch] = $this->resolveBranches($request, $activeBranch);

        $filename = "laporan-{$type}-{$selectedBranch}-{$dateFrom}-sd-{$dateTo}.csv";

        return response()->streamDownload(function () use ($type, $branchIds, $dateFrom, $dateTo, $period) {
            $out = fopen('php://output', 'w');
            // UTF-8 BOM agar Excel Windows membaca karakter Indonesia dengan benar
            fwrite($out, "\xEF\xBB\xBF");

            if ($type === 'services') {
                fputcsv($out, ['Layanan', 'Satuan', 'Jumlah Item', 'Total Kuantitas', 'Omzet Order (Rp)']);
                foreach ($this->reportService->salesByService($branchIds, $dateFrom, $dateTo) as $row) {
                    fputcsv($out, [$row->service_name, $row->unit, $row->item_count, $row->total_qty, $row->total_omzet]);
                }
            } elseif ($type === 'branches') {
                fputcsv($out, ['Kode Cabang', 'Nama Cabang', 'Jumlah Order', 'Omzet Order (Rp)', 'Kas Diterima (Rp)', 'Piutang Order (Rp)']);
                foreach ($this->reportService->branchComparison($branchIds, $dateFrom, $dateTo) as $row) {
                    fputcsv($out, [$row['branch_code'], $row['branch_name'], $row['orders_count'], $row['omzet_order'], $row['kas_diterima'], $row['piutang_order']]);
                }
            } elseif ($type === 'payment_methods') {
                fputcsv($out, ['Kode', 'Metode Pembayaran', 'Tipe', 'Jumlah Transaksi', 'Kas Diterima (Rp)']);
                foreach ($this->reportService->salesByPaymentMethod($branchIds, $dateFrom, $dateTo) as $row) {
                    fputcsv($out, [$row->code, $row->name, $row->type, $row->trx_count, $row->total_amount]);
                }
            } elseif ($type === 'receivables') {
                fputcsv($out, ['No. Nota', 'Cabang', 'Pelanggan', 'No. HP', 'Tanggal Masuk', 'Total Tagihan (Rp)', 'Sudah Dibayar (Rp)', 'Sisa Piutang (Rp)', 'Status Bayar']);
                foreach ($this->reportService->receivablesList($branchIds, $dateFrom, $dateTo) as $order) {
                    fputcsv($out, [
                        $order->order_number,
                        $order->branch?->code ?? '-',
                        $order->customer?->name ?? '-',
                        $order->customer?->phone ?? '-',
                        $order->received_at?->format('Y-m-d H:i'),
                        $order->total_amount,
                        $order->paid_amount,
                        $order->remainingAmount(),
                        $order->payment_status,
                    ]);
                }
            } else {
                fputcsv($out, ['Periode', 'Label', 'Jumlah Order', 'Omzet Order (Rp)', 'Kas Diterima (Rp)']);
                foreach ($this->reportService->salesByPeriod($branchIds, $dateFrom, $dateTo, $period) as $row) {
                    fputcsv($out, [$row['period_key'], $row['period_label'], $row['orders_count'], $row['omzet_order'], $row['kas_diterima']]);
                }
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    protected function authorizeReportViewer(Request $request): void
    {
        $user = $request->user();

        if (! ($user && ($user->isOwner() || $user->isAdminCabang()))) {
            abort(403, 'Hanya owner atau admin cabang yang dapat mengakses laporan.');
        }
    }

    /**
     * @return array{0: list<int>, 1: string}
     */
    protected function resolveBranches(Request $request, Branch $activeBranch): array
    {
        $user = $request->user();
        $requested = $request->query('branch_id');

        if (! $user->isOwner()) {
            // Admin cabang hanya boleh melihat cabangnya sendiri
            if ($requested !== null && $requested !== '' && (string) $requested !== (string) $activeBranch->id) {
                abort(403, 'Admin cabang tidak diperbolehkan melihat laporan cabang lain.');
            }

            return [[$activeBranch->id], (string) $activeBranch->id];
        }

        // Owner default melihat konsolidasi semua cabang aktif, atau filter satu cabang
        if ($requested === null || $requested === '' || $requested === 'all') {
            $ids = Branch::where('is_active', true)->pluck('id')->all();

            return [$ids, 'all'];
        }

        $branch = Branch::where('id', (int) $requested)->where('is_active', true)->first();
        if (! $branch) {
            abort(404, 'Cabang tidak ditemukan.');
        }

        return [[$branch->id], (string) $branch->id];
    }
}
