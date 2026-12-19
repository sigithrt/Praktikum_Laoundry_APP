<x-app-layout>
    <div class="space-y-6">
        <!-- Hero Banner -->
        <div class="relative overflow-hidden rounded-3xl bg-gradient-to-r from-indigo-900 via-indigo-800 to-slate-900 p-6 sm:p-8 text-white shadow-xl shadow-indigo-950/20">
            <div class="absolute -right-16 -top-16 w-64 h-64 rounded-full bg-indigo-500/20 blur-3xl pointer-events-none"></div>
            <div class="absolute -left-16 -bottom-16 w-64 h-64 rounded-full bg-cyan-500/10 blur-3xl pointer-events-none"></div>

            <div class="relative flex flex-col lg:flex-row lg:items-center justify-between gap-6">
                <div class="space-y-2">
                    <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/10 backdrop-blur-md border border-white/15 text-[11px] font-semibold text-indigo-200">
                        <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                        Cabang Aktif: {{ $activeBranch->name ?? '-' }} ({{ $activeBranch->code ?? '-' }})
                    </div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight">
                        Halo, {{ Auth::user()->name }}!
                    </h1>
                    <p class="text-sm text-indigo-100/90 max-w-2xl leading-relaxed">
                        Wewenang aktif: <strong class="text-white underline decoration-indigo-400 decoration-2 underline-offset-2">{{ strtoupper(Auth::user()->role?->name ?? 'User') }}</strong>.
                        Ringkasan operasional di bawah ini menampilkan performa harian cabang serta konsolidasi bisnis.
                    </p>
                </div>

                <div class="flex items-center gap-3 bg-white/10 backdrop-blur-md p-3.5 rounded-2xl border border-white/15 shrink-0 self-start lg:self-auto">
                    <div class="w-10 h-10 rounded-xl bg-indigo-500/30 flex items-center justify-center text-indigo-200">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                    <div>
                        <div class="text-[10px] uppercase font-bold tracking-wider text-indigo-200">Waktu Operasional</div>
                        <div class="text-base font-extrabold font-mono tracking-tight text-white">
                            {{ now($activeBranch->timezone ?? 'Asia/Makassar')->format('d M Y, H:i') }}
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Ringkasan Operasional Cabang Aktif -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
            <div class="p-5 rounded-2xl bg-white border border-slate-200/80 shadow-sm">
                <div class="text-xs font-bold uppercase tracking-wider text-slate-400">Order Hari Ini</div>
                <div class="mt-2 text-2xl font-black text-slate-900">{{ $branchMetrics['orders_today'] }}</div>
                <div class="mt-1 text-[11px] text-slate-500">Order non-batal masuk hari ini</div>
            </div>

            <div class="p-5 rounded-2xl bg-white border border-slate-200/80 shadow-sm">
                <div class="text-xs font-bold uppercase tracking-wider text-slate-400">Dalam Proses</div>
                <div class="mt-2 text-2xl font-black text-amber-600">{{ $branchMetrics['in_progress_count'] }}</div>
                <div class="mt-1 text-[11px] text-slate-500">Order diterima &amp; diproses</div>
            </div>

            <div class="p-5 rounded-2xl bg-white border border-slate-200/80 shadow-sm">
                <div class="text-xs font-bold uppercase tracking-wider text-slate-400">Siap Diambil</div>
                <div class="mt-2 text-2xl font-black text-emerald-600">{{ $branchMetrics['ready_count'] }}</div>
                <div class="mt-1 text-[11px] text-slate-500">Menunggu serah terima</div>
            </div>

            <div class="p-5 rounded-2xl bg-white border border-indigo-200/80 shadow-sm">
                <div class="text-xs font-bold uppercase tracking-wider text-indigo-600">Omzet Order Hari Ini</div>
                <div class="mt-2 text-xl font-black font-mono text-slate-900">
                    Rp {{ number_format($branchMetrics['revenue_today'], 0, ',', '.') }}
                </div>
                <div class="mt-1 text-[11px] text-slate-500">Nilai nota masuk hari ini</div>
            </div>

            <div class="p-5 rounded-2xl bg-white border border-emerald-200/80 shadow-sm">
                <div class="text-xs font-bold uppercase tracking-wider text-emerald-700">Kas Diterima Hari Ini</div>
                <div class="mt-2 text-xl font-black font-mono text-emerald-700">
                    Rp {{ number_format($branchMetrics['cash_received_today'], 0, ',', '.') }}
                </div>
                <div class="mt-1 text-[11px] text-slate-500">Pembayaran valid masuk hari ini</div>
            </div>
        </div>

        @if ($ownerConsolidation)
            <!-- Dashboard Konsolidasi Owner Lintas Cabang -->
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <div>
                        <h2 class="text-sm font-extrabold text-slate-900">Konsolidasi Owner — Semua Cabang</h2>
                        <p class="text-xs text-slate-500">Perbandingan omzet order vs kas diterima hari ini serta posisi piutang aktif tiap cabang.</p>
                    </div>
                    <a href="{{ route('reports.index') }}" class="text-xs font-bold text-indigo-600 hover:text-indigo-800">
                        Buka Laporan Lengkap &rarr;
                    </a>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs sm:text-sm">
                        <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 text-[11px] uppercase font-bold tracking-wider">
                            <tr>
                                <th class="px-6 py-3.5">Cabang</th>
                                <th class="px-6 py-3.5 text-center">Order Hari Ini</th>
                                <th class="px-6 py-3.5 text-center">Proses</th>
                                <th class="px-6 py-3.5 text-center">Siap</th>
                                <th class="px-6 py-3.5 text-right">Omzet Order Hari Ini</th>
                                <th class="px-6 py-3.5 text-right">Kas Diterima Hari Ini</th>
                                <th class="px-6 py-3.5 text-right">Piutang Aktif</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($ownerConsolidation['branches'] as $row)
                                <tr class="hover:bg-slate-50/70">
                                    <td class="px-6 py-3.5 font-bold text-slate-900">
                                        {{ $row['branch_code'] }} — {{ $row['branch_name'] }}
                                    </td>
                                    <td class="px-6 py-3.5 text-center font-semibold">{{ $row['orders_today'] }}</td>
                                    <td class="px-6 py-3.5 text-center text-amber-700 font-semibold">{{ $row['in_progress_count'] }}</td>
                                    <td class="px-6 py-3.5 text-center text-emerald-700 font-semibold">{{ $row['ready_count'] }}</td>
                                    <td class="px-6 py-3.5 text-right font-mono font-bold text-slate-900">
                                        Rp {{ number_format($row['revenue_today'], 0, ',', '.') }}
                                    </td>
                                    <td class="px-6 py-3.5 text-right font-mono font-bold text-emerald-700">
                                        Rp {{ number_format($row['cash_received_today'], 0, ',', '.') }}
                                    </td>
                                    <td class="px-6 py-3.5 text-right font-mono font-bold text-rose-700">
                                        Rp {{ number_format($row['receivables_total'], 0, ',', '.') }}
                                        <span class="text-[10px] font-sans font-normal text-slate-400">({{ $row['unpaid_count'] }})</span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="bg-slate-900 text-white font-bold text-xs sm:text-sm">
                            <tr>
                                <td class="px-6 py-3.5">TOTAL KONSOLIDASI OWNER</td>
                                <td class="px-6 py-3.5 text-center">{{ $ownerConsolidation['totals']['orders_today'] }}</td>
                                <td class="px-6 py-3.5 text-center">{{ $ownerConsolidation['totals']['in_progress_count'] }}</td>
                                <td class="px-6 py-3.5 text-center">{{ $ownerConsolidation['totals']['ready_count'] }}</td>
                                <td class="px-6 py-3.5 text-right font-mono">
                                    Rp {{ number_format($ownerConsolidation['totals']['revenue_today'], 0, ',', '.') }}
                                </td>
                                <td class="px-6 py-3.5 text-right font-mono text-emerald-300">
                                    Rp {{ number_format($ownerConsolidation['totals']['cash_received_today'], 0, ',', '.') }}
                                </td>
                                <td class="px-6 py-3.5 text-right font-mono text-rose-300">
                                    Rp {{ number_format($ownerConsolidation['totals']['receivables_total'], 0, ',', '.') }}
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>

            <!-- Order Belum Lunas Lintas Cabang -->
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100">
                    <h2 class="text-sm font-bold text-slate-800">Order Belum Lunas (Lintas Cabang)</h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs sm:text-sm">
                        <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 text-[11px] uppercase font-bold tracking-wider">
                            <tr>
                                <th class="px-6 py-3">No. Nota</th>
                                <th class="px-6 py-3">Cabang</th>
                                <th class="px-6 py-3">Pelanggan</th>
                                <th class="px-6 py-3 text-right">Total</th>
                                <th class="px-6 py-3 text-right">Dibayar</th>
                                <th class="px-6 py-3 text-right">Sisa Tagihan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($ownerConsolidation['unpaid_orders'] as $uo)
                                <tr>
                                    <td class="px-6 py-3 font-mono font-bold text-slate-900">{{ $uo->order_number }}</td>
                                    <td class="px-6 py-3">{{ $uo->branch?->code ?? '-' }}</td>
                                    <td class="px-6 py-3">{{ $uo->customer?->name ?? '-' }}</td>
                                    <td class="px-6 py-3 text-right font-mono">Rp {{ number_format($uo->total_amount, 0, ',', '.') }}</td>
                                    <td class="px-6 py-3 text-right font-mono text-slate-500">Rp {{ number_format($uo->paid_amount, 0, ',', '.') }}</td>
                                    <td class="px-6 py-3 text-right font-mono font-bold text-rose-700">Rp {{ number_format($uo->remainingAmount(), 0, ',', '.') }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-6 py-8 text-center text-xs text-slate-400">Semua order aktif sudah lunas.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        <!-- Quick Actions & Branch Info -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <div class="lg:col-span-2 space-y-6">
                <div class="p-6 rounded-2xl bg-white border border-slate-200/80 shadow-sm">
                    <h2 class="text-sm font-bold uppercase tracking-wider text-slate-600 mb-4">Aksi Cepat Operasional</h2>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <a href="{{ route('orders.index') }}" class="group p-4 rounded-xl border border-slate-200 hover:border-indigo-400 hover:bg-indigo-50/50 transition">
                            <div class="text-xs font-bold text-slate-800">Order &amp; POS</div>
                            <div class="text-[11px] text-slate-400 mt-0.5">Kelola transaksi masuk &amp; cetak nota</div>
                        </a>

                        <a href="{{ route('production.index') }}" class="group p-4 rounded-xl border border-slate-200 hover:border-indigo-400 hover:bg-indigo-50/50 transition">
                            <div class="text-xs font-bold text-slate-800">Antrean Produksi</div>
                            <div class="text-[11px] text-slate-400 mt-0.5">Update proses cuci, QC, &amp; serah terima</div>
                        </a>

                        @if (Auth::user()->isOwner() || Auth::user()->isAdminCabang())
                            <a href="{{ route('reports.index') }}" class="group p-4 rounded-xl border border-slate-200 hover:border-indigo-400 hover:bg-indigo-50/50 transition">
                                <div class="text-xs font-bold text-slate-800">Laporan &amp; Omzet</div>
                                <div class="text-[11px] text-slate-400 mt-0.5">Analisa penjualan &amp; ekspor CSV</div>
                            </a>
                        @else
                            <a href="{{ route('cash-sessions.index') }}" class="group p-4 rounded-xl border border-slate-200 hover:border-indigo-400 hover:bg-indigo-50/50 transition">
                                <div class="text-xs font-bold text-slate-800">Kas &amp; Kasir</div>
                                <div class="text-[11px] text-slate-400 mt-0.5">Buka/tutup shift dan pantau laci kas</div>
                            </a>
                        @endif
                    </div>
                </div>

                <div class="p-6 rounded-2xl bg-white border border-slate-200/80 shadow-sm">
                    <h2 class="text-sm font-bold uppercase tracking-wider text-slate-600 mb-4">Tahapan Pengembangan MVP</h2>
                    <div class="space-y-2.5 text-xs">
                        <div class="flex items-center justify-between p-3 rounded-xl bg-emerald-50/60 border border-emerald-200/80">
                            <span class="font-bold text-emerald-950">Tahap 0 – 5: Pondasi, Master, POS, Produksi &amp; Kasir</span>
                            <span class="text-[10px] font-bold uppercase text-emerald-700 bg-emerald-200/60 px-2 py-0.5 rounded-md">Selesai</span>
                        </div>
                        <div class="flex items-center justify-between p-3 rounded-xl bg-emerald-50/60 border border-emerald-200/80">
                            <span class="font-bold text-emerald-950">Tahap 6: Laporan &amp; Dashboard Konsolidasi</span>
                            <span class="text-[10px] font-bold uppercase text-emerald-700 bg-emerald-200/60 px-2 py-0.5 rounded-md">Selesai</span>
                        </div>
                        <div class="flex items-center justify-between p-3 rounded-xl bg-emerald-50/60 border border-emerald-200/80">
                            <span class="font-bold text-emerald-950">Tahap 7: Keamanan, Policy/Gate, Audit Log &amp; Komplain</span>
                            <span class="text-[10px] font-bold uppercase text-emerald-700 bg-emerald-200/60 px-2 py-0.5 rounded-md">Selesai</span>
                        </div>
                        <div class="flex items-center justify-between p-3 rounded-xl bg-indigo-50/60 border border-indigo-200/80">
                            <span class="font-bold text-indigo-950">Tahap 8: Staging, Backup/Restore, UAT &amp; Dokumentasi</span>
                            <span class="text-[10px] font-bold uppercase text-indigo-700 bg-indigo-200/60 px-2 py-0.5 rounded-md animate-pulse">Berikutnya</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="space-y-6">
                <div class="p-6 rounded-2xl bg-white border border-slate-200/80 shadow-sm space-y-3 text-xs">
                    <h3 class="font-bold uppercase tracking-wider text-slate-500">Detail Cabang Aktif</h3>
                    <div>
                        <span class="text-slate-400">Nama Outlet</span>
                        <div class="font-bold text-slate-800 text-sm">{{ $activeBranch->name ?? '-' }}</div>
                    </div>
                    <div>
                        <span class="text-slate-400">Alamat</span>
                        <div class="font-semibold text-slate-700">{{ $activeBranch->address ?? '-' }}</div>
                    </div>
                    <div>
                        <span class="text-slate-400">Kontak</span>
                        <div class="font-mono font-semibold text-slate-700">{{ $activeBranch->phone ?? '-' }}</div>
                    </div>
                    <div>
                        <span class="text-slate-400">Sisa Piutang Cabang Ini</span>
                        <div class="font-mono font-bold text-rose-700">
                            Rp {{ number_format($branchMetrics['receivables_total'], 0, ',', '.') }}
                            ({{ $branchMetrics['unpaid_count'] }} order)
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
