<x-app-layout>
    @php
        $statusStyles = [
            'received'   => 'bg-sky-50 text-sky-700 border-sky-200/70',
            'processing' => 'bg-amber-50 text-amber-700 border-amber-200/70',
            'ready'      => 'bg-emerald-50 text-emerald-700 border-emerald-200/70',
            'completed'  => 'bg-indigo-50 text-indigo-700 border-indigo-200/70',
            'cancelled'  => 'bg-rose-50 text-rose-700 border-rose-200/70',
        ];
        $statusLabels = [
            'received'   => 'Diterima',
            'processing' => 'Diproses',
            'ready'      => 'Siap Diambil',
            'completed'  => 'Selesai',
            'cancelled'  => 'Dibatalkan',
        ];
        $paymentStyles = [
            'unpaid'  => 'bg-rose-50 text-rose-700 border-rose-200/70',
            'partial' => 'bg-amber-50 text-amber-700 border-amber-200/70',
            'paid'    => 'bg-emerald-50 text-emerald-700 border-emerald-200/70',
        ];
        $paymentLabels = [
            'unpaid'  => 'Belum Bayar',
            'partial' => 'DP / Sebagian',
            'paid'    => 'Lunas',
        ];
        $canCreate = Auth::user()->isOwner() || Auth::user()->isAdminCabang() || Auth::user()->isKasir();
        $activeStatus = request('status', 'all');
    @endphp

    <div class="space-y-6">
        <!-- Header -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Daftar Order & POS</h1>
                <p class="text-xs sm:text-sm text-slate-500 mt-0.5">
                    Transaksi masuk pada cabang aktif: <strong class="text-indigo-600 font-bold">{{ $branch->name }} ({{ $branch->code }})</strong>.
                </p>
            </div>
            @if ($canCreate)
                <a href="{{ route('orders.create') }}"
                   class="inline-flex items-center gap-2 px-4 py-2.5 bg-gradient-to-r from-indigo-600 to-indigo-700 hover:from-indigo-700 hover:to-indigo-800 text-white rounded-xl text-xs sm:text-sm font-bold shadow-md shadow-indigo-600/25 transition">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                    </svg>
                    <span>Buat Order Baru</span>
                </a>
            @endif
        </div>

        <!-- Status Filter Tabs -->
        <div class="flex items-center gap-2 overflow-x-auto pb-1">
            @foreach ($statuses as $key => $label)
                <a href="{{ route('orders.index', array_merge(request()->except('page', 'status'), $key === 'all' ? [] : ['status' => $key])) }}"
                   class="px-4 py-2 rounded-xl text-xs font-bold whitespace-nowrap transition {{ $activeStatus === $key ? 'bg-indigo-600 text-white shadow-md shadow-indigo-600/25' : 'bg-white text-slate-600 hover:bg-slate-100 border border-slate-200/80 shadow-xs' }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>

        <!-- Search & Date Filter -->
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs">
            <form method="GET" action="{{ route('orders.index') }}" class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
                @if ($activeStatus !== 'all')
                    <input type="hidden" name="status" value="{{ $activeStatus }}">
                @endif

                <div class="md:col-span-5">
                    <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1">Cari Nota / Pelanggan</label>
                    <input type="text" name="q" value="{{ request('q') }}"
                           placeholder="No. Nota (LDR-...), nama, atau no. HP..."
                           class="w-full px-3.5 py-2 bg-slate-50/70 border border-slate-200 rounded-xl text-xs sm:text-sm focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 transition">
                </div>

                <div class="md:col-span-2">
                    <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1">Dari Tanggal</label>
                    <input type="date" name="date_from" value="{{ request('date_from') }}"
                           class="w-full px-3 py-2 bg-slate-50/70 border border-slate-200 rounded-xl text-xs sm:text-sm focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20">
                </div>

                <div class="md:col-span-2">
                    <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1">Sampai Tanggal</label>
                    <input type="date" name="date_to" value="{{ request('date_to') }}"
                           class="w-full px-3 py-2 bg-slate-50/70 border border-slate-200 rounded-xl text-xs sm:text-sm focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20">
                </div>

                <div class="md:col-span-3 flex items-center gap-2">
                    <button type="submit"
                            class="flex-1 px-4 py-2.5 bg-slate-900 hover:bg-slate-800 text-white rounded-xl text-xs sm:text-sm font-bold shadow-xs transition">
                        Terapkan
                    </button>
                    @if (request()->hasAny(['q', 'date_from', 'date_to', 'status']))
                        <a href="{{ route('orders.index') }}"
                           class="px-3.5 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-600 rounded-xl text-xs sm:text-sm font-semibold transition">
                            Reset
                        </a>
                    @endif
                </div>
            </form>
        </div>

        <!-- Orders Table -->
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs sm:text-sm">
                    <thead class="bg-slate-50/90 border-b border-slate-200 text-slate-500 text-[11px] uppercase font-bold tracking-wider">
                        <tr>
                            <th class="px-6 py-4">No. Nota & Waktu</th>
                            <th class="px-6 py-4">Pelanggan</th>
                            <th class="px-6 py-4 text-center">Item</th>
                            <th class="px-6 py-4">Status Order</th>
                            <th class="px-6 py-4">Pembayaran</th>
                            <th class="px-6 py-4 text-right">Total Tagihan</th>
                            <th class="px-6 py-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($orders as $order)
                            <tr class="hover:bg-slate-50/80 transition">
                                <td class="px-6 py-4">
                                    <a href="{{ route('orders.show', $order) }}" class="font-mono font-extrabold text-indigo-600 hover:text-indigo-800 text-xs sm:text-sm">
                                        {{ $order->order_number }}
                                    </a>
                                    <div class="text-[11px] text-slate-400 mt-0.5">
                                        Masuk: {{ $order->received_at?->format('d M Y, H:i') }}
                                    </div>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="font-bold text-slate-900">{{ $order->customer?->name ?? '-' }}</div>
                                    <div class="font-mono text-[11px] text-slate-500">{{ $order->customer?->phone ?? '-' }}</div>
                                </td>
                                <td class="px-6 py-4 text-center">
                                    <span class="px-2.5 py-1 rounded-lg bg-slate-100 text-slate-700 font-bold text-xs">
                                        {{ $order->items_count }}
                                    </span>
                                </td>
                                <td class="px-6 py-4">
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold border {{ $statusStyles[$order->status] ?? 'bg-slate-100 text-slate-600' }}">
                                        {{ $statusLabels[$order->status] ?? $order->status }}
                                    </span>
                                </td>
                                <td class="px-6 py-4">
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold border {{ $paymentStyles[$order->payment_status] ?? 'bg-slate-100 text-slate-600' }}">
                                        {{ $paymentLabels[$order->payment_status] ?? $order->payment_status }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-right font-mono font-extrabold text-slate-900">
                                    Rp {{ number_format($order->total_amount, 0, ',', '.') }}
                                </td>
                                <td class="px-6 py-4 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5">
                                        <a href="{{ route('orders.show', $order) }}"
                                           class="px-3 py-1.5 rounded-lg text-xs font-bold text-indigo-600 bg-indigo-50/80 hover:bg-indigo-100 transition">
                                            Detail
                                        </a>
                                        <a href="{{ route('orders.receipt', $order) }}" target="_blank"
                                           class="px-3 py-1.5 rounded-lg text-xs font-bold text-slate-600 bg-slate-100 hover:bg-slate-200 transition">
                                            Nota
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-6 py-14 text-center">
                                    <div class="flex flex-col items-center justify-center text-slate-400">
                                        <svg class="w-10 h-10 mb-2 text-slate-300" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                        </svg>
                                        <span class="text-xs font-medium">Belum ada order pada cabang {{ $branch->name }}.</span>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($orders->hasPages())
                <div class="p-4 border-t border-slate-100 bg-slate-50/50">
                    {{ $orders->links() }}
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
