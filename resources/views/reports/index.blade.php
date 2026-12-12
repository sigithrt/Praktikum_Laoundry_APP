<x-app-layout>
    <div class="space-y-6">
        <!-- Header -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Laporan Penjualan &amp; Keuangan</h1>
                <p class="text-xs sm:text-sm text-slate-500 mt-0.5">
                    Memisahkan secara jelas antara <strong>Omzet Order</strong> (nilai nota masuk) dan <strong>Kas Diterima</strong> (pembayaran valid).
                </p>
            </div>
        </div>

        <!-- Filter Bar -->
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs">
            <form method="GET" action="{{ route('reports.index') }}" class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
                <div class="md:col-span-3">
                    <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1">Dari Tanggal</label>
                    <input type="date" name="date_from" value="{{ $dateFrom }}"
                           class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs sm:text-sm focus:bg-white focus:border-indigo-500">
                </div>

                <div class="md:col-span-3">
                    <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1">Sampai Tanggal</label>
                    <input type="date" name="date_to" value="{{ $dateTo }}"
                           class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs sm:text-sm focus:bg-white focus:border-indigo-500">
                </div>

                <div class="md:col-span-2">
                    <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1">Periode</label>
                    <select name="period" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs sm:text-sm focus:bg-white focus:border-indigo-500">
                        <option value="daily" {{ $period === 'daily' ? 'selected' : '' }}>Harian</option>
                        <option value="weekly" {{ $period === 'weekly' ? 'selected' : '' }}>Mingguan</option>
                        <option value="monthly" {{ $period === 'monthly' ? 'selected' : '' }}>Bulanan</option>
                    </select>
                </div>

                <div class="md:col-span-2">
                    <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1">Cabang</label>
                    @if (Auth::user()->isOwner())
                        <select name="branch_id" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs sm:text-sm focus:bg-white focus:border-indigo-500">
                            <option value="all" {{ $selectedBranch === 'all' ? 'selected' : '' }}>Semua Cabang (Konsolidasi)</option>
                            @foreach ($branches as $b)
                                <option value="{{ $b->id }}" {{ (string) $selectedBranch === (string) $b->id ? 'selected' : '' }}>
                                    {{ $b->code }} — {{ $b->name }}
                                </option>
                            @endforeach
                        </select>
                    @else
                        <div class="px-3 py-2 bg-slate-100 border border-slate-200 rounded-xl text-xs font-bold text-slate-700">
                            {{ $activeBranch->code }} — {{ $activeBranch->name }}
                        </div>
                    @endif
                </div>

                <div class="md:col-span-2 flex gap-2">
                    <button type="submit"
                            class="w-full px-4 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-xs sm:text-sm font-bold shadow-xs transition">
                        Tampilkan
                    </button>
                </div>
            </form>
        </div>

        <!-- Summary KPI -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="p-5 rounded-2xl bg-white border border-slate-200/80 shadow-sm">
                <div class="text-xs font-bold uppercase tracking-wider text-slate-400">Jumlah Order</div>
                <div class="mt-2 text-2xl font-black text-slate-900">{{ number_format($summary['total_orders'], 0, ',', '.') }}</div>
                <div class="mt-1 text-[11px] text-slate-500">Order non-batal pada periode ini</div>
            </div>

            <div class="p-5 rounded-2xl bg-white border border-indigo-200/80 shadow-sm">
                <div class="text-xs font-bold uppercase tracking-wider text-indigo-600">Total Omzet Order</div>
                <div class="mt-2 text-2xl font-black font-mono text-slate-900">Rp {{ number_format($summary['total_omzet'], 0, ',', '.') }}</div>
                <div class="mt-1 text-[11px] text-slate-500">Akumulasi nilai tagihan order</div>
            </div>

            <div class="p-5 rounded-2xl bg-white border border-emerald-200/80 shadow-sm">
                <div class="text-xs font-bold uppercase tracking-wider text-emerald-700">Total Kas Diterima</div>
                <div class="mt-2 text-2xl font-black font-mono text-emerald-700">Rp {{ number_format($summary['cash_received'], 0, ',', '.') }}</div>
                <div class="mt-1 text-[11px] text-slate-500">Total pembayaran valid diterima</div>
            </div>

            <div class="p-5 rounded-2xl bg-white border border-rose-200/80 shadow-sm">
                <div class="text-xs font-bold uppercase tracking-wider text-rose-700">Piutang Periode Ini</div>
                <div class="mt-2 text-2xl font-black font-mono text-rose-700">Rp {{ number_format($summary['receivables'], 0, ',', '.') }}</div>
                <div class="mt-1 text-[11px] text-slate-500">Sisa tagihan belum lunas</div>
            </div>
        </div>

        @php
            $exportBase = ['date_from' => $dateFrom, 'date_to' => $dateTo, 'period' => $period, 'branch_id' => $selectedBranch];
        @endphp

        <!-- 1. Penjualan per Periode -->
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                <h2 class="text-sm font-bold text-slate-800">Penjualan per Periode ({{ ucfirst($period) }})</h2>
                <a href="{{ route('reports.export', array_merge($exportBase, ['type' => 'period'])) }}"
                   class="px-3 py-1.5 bg-slate-900 hover:bg-slate-800 text-white rounded-lg text-xs font-bold transition">
                    Ekspor CSV
                </a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs sm:text-sm">
                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 text-[11px] uppercase font-bold tracking-wider">
                        <tr>
                            <th class="px-6 py-3">Periode</th>
                            <th class="px-6 py-3 text-center">Jumlah Order</th>
                            <th class="px-6 py-3 text-right">Omzet Order</th>
                            <th class="px-6 py-3 text-right">Kas Diterima</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($periodRows as $row)
                            <tr>
                                <td class="px-6 py-3 font-bold text-slate-900">{{ $row['period_label'] }}</td>
                                <td class="px-6 py-3 text-center">{{ $row['orders_count'] }}</td>
                                <td class="px-6 py-3 text-right font-mono font-bold text-slate-900">Rp {{ number_format($row['omzet_order'], 0, ',', '.') }}</td>
                                <td class="px-6 py-3 text-right font-mono font-bold text-emerald-700">Rp {{ number_format($row['kas_diterima'], 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-6 py-8 text-center text-xs text-slate-400">Tidak ada data pada rentang tanggal ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- 2. Perbandingan Cabang & Metode Bayar -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                    <h2 class="text-sm font-bold text-slate-800">Ringkasan per Cabang</h2>
                    <a href="{{ route('reports.export', array_merge($exportBase, ['type' => 'branches'])) }}"
                       class="px-3 py-1.5 bg-slate-900 hover:bg-slate-800 text-white rounded-lg text-xs font-bold transition">
                        Ekspor CSV
                    </a>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs sm:text-sm">
                        <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 text-[11px] uppercase font-bold tracking-wider">
                            <tr>
                                <th class="px-5 py-3">Cabang</th>
                                <th class="px-5 py-3 text-center">Order</th>
                                <th class="px-5 py-3 text-right">Omzet Order</th>
                                <th class="px-5 py-3 text-right">Kas Diterima</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($branchRows as $row)
                                <tr>
                                    <td class="px-5 py-3 font-bold text-slate-900">{{ $row['branch_code'] }} — {{ $row['branch_name'] }}</td>
                                    <td class="px-5 py-3 text-center">{{ $row['orders_count'] }}</td>
                                    <td class="px-5 py-3 text-right font-mono font-bold">Rp {{ number_format($row['omzet_order'], 0, ',', '.') }}</td>
                                    <td class="px-5 py-3 text-right font-mono font-bold text-emerald-700">Rp {{ number_format($row['kas_diterima'], 0, ',', '.') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                    <h2 class="text-sm font-bold text-slate-800">Kas Diterima per Metode Bayar</h2>
                    <a href="{{ route('reports.export', array_merge($exportBase, ['type' => 'payment_methods'])) }}"
                       class="px-3 py-1.5 bg-slate-900 hover:bg-slate-800 text-white rounded-lg text-xs font-bold transition">
                        Ekspor CSV
                    </a>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs sm:text-sm">
                        <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 text-[11px] uppercase font-bold tracking-wider">
                            <tr>
                                <th class="px-5 py-3">Metode</th>
                                <th class="px-5 py-3 text-center">Transaksi</th>
                                <th class="px-5 py-3 text-right">Kas Diterima</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($paymentMethodRows as $row)
                                <tr>
                                    <td class="px-5 py-3 font-bold text-slate-900">{{ $row->name }} <span class="text-[11px] text-slate-400">({{ strtoupper($row->type) }})</span></td>
                                    <td class="px-5 py-3 text-center">{{ $row->trx_count }}</td>
                                    <td class="px-5 py-3 text-right font-mono font-bold text-emerald-700">Rp {{ number_format($row->total_amount, 0, ',', '.') }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="px-6 py-8 text-center text-xs text-slate-400">Belum ada pembayaran valid.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- 3. Penjualan per Layanan -->
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                <h2 class="text-sm font-bold text-slate-800">Penjualan per Layanan</h2>
                <a href="{{ route('reports.export', array_merge($exportBase, ['type' => 'services'])) }}"
                   class="px-3 py-1.5 bg-slate-900 hover:bg-slate-800 text-white rounded-lg text-xs font-bold transition">
                    Ekspor CSV
                </a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs sm:text-sm">
                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 text-[11px] uppercase font-bold tracking-wider">
                        <tr>
                            <th class="px-6 py-3">Layanan</th>
                            <th class="px-6 py-3 text-center">Baris Item</th>
                            <th class="px-6 py-3 text-right">Total Kuantitas</th>
                            <th class="px-6 py-3 text-right">Omzet Order</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($serviceRows as $row)
                            <tr>
                                <td class="px-6 py-3 font-bold text-slate-900">{{ $row->service_name }}</td>
                                <td class="px-6 py-3 text-center">{{ $row->item_count }}</td>
                                <td class="px-6 py-3 text-right font-mono">{{ rtrim(rtrim((string) $row->total_qty, '0'), '.') }} {{ $row->unit }}</td>
                                <td class="px-6 py-3 text-right font-mono font-bold text-slate-900">Rp {{ number_format($row->total_omzet, 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-6 py-8 text-center text-xs text-slate-400">Belum ada data item order.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- 4. Piutang Sederhana -->
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                <h2 class="text-sm font-bold text-slate-800">Daftar Piutang Sederhana (Order Belum Lunas)</h2>
                <a href="{{ route('reports.export', array_merge($exportBase, ['type' => 'receivables'])) }}"
                   class="px-3 py-1.5 bg-slate-900 hover:bg-slate-800 text-white rounded-lg text-xs font-bold transition">
                    Ekspor CSV
                </a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs sm:text-sm">
                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 text-[11px] uppercase font-bold tracking-wider">
                        <tr>
                            <th class="px-6 py-3">No. Nota</th>
                            <th class="px-6 py-3">Cabang</th>
                            <th class="px-6 py-3">Pelanggan</th>
                            <th class="px-6 py-3 text-right">Total Tagihan</th>
                            <th class="px-6 py-3 text-right">Sudah Dibayar</th>
                            <th class="px-6 py-3 text-right">Sisa Piutang</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($receivableRows as $order)
                            <tr>
                                <td class="px-6 py-3 font-mono font-bold text-slate-900">{{ $order->order_number }}</td>
                                <td class="px-6 py-3">{{ $order->branch?->code ?? '-' }}</td>
                                <td class="px-6 py-3">
                                    <div class="font-semibold text-slate-800">{{ $order->customer?->name ?? '-' }}</div>
                                    <div class="text-[11px] font-mono text-slate-400">{{ $order->customer?->phone ?? '-' }}</div>
                                </td>
                                <td class="px-6 py-3 text-right font-mono">Rp {{ number_format($order->total_amount, 0, ',', '.') }}</td>
                                <td class="px-6 py-3 text-right font-mono text-slate-500">Rp {{ number_format($order->paid_amount, 0, ',', '.') }}</td>
                                <td class="px-6 py-3 text-right font-mono font-bold text-rose-700">Rp {{ number_format($order->remainingAmount(), 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-6 py-8 text-center text-xs text-slate-400">Tidak ada piutang pada periode ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>
