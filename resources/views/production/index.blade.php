<x-app-layout>
    @php
        $itemBadgeStyles = [
            'received'      => 'bg-sky-50 text-sky-700 border-sky-200/80',
            'washing'       => 'bg-blue-50 text-blue-700 border-blue-200/80',
            'drying'        => 'bg-cyan-50 text-cyan-700 border-cyan-200/80',
            'ironing'       => 'bg-amber-50 text-amber-700 border-amber-200/80',
            'finishing'     => 'bg-purple-50 text-purple-700 border-purple-200/80',
            'quality_check' => 'bg-indigo-50 text-indigo-700 border-indigo-200/80',
            'ready'         => 'bg-emerald-50 text-emerald-700 border-emerald-200/80',
            'problem'       => 'bg-rose-50 text-rose-700 border-rose-200/80',
        ];
        $canProduce = Auth::user()->isOwner() || Auth::user()->isAdminCabang() || Auth::user()->isOperator();
        $canHandover = Auth::user()->isOwner() || Auth::user()->isAdminCabang() || Auth::user()->isKasir();
    @endphp

    <div class="space-y-6">
        <!-- Header -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Antrean Produksi &amp; QC</h1>
                <p class="text-xs sm:text-sm text-slate-500 mt-0.5">
                    Kontrol proses laundry per item dan serah terima pada cabang:
                    <strong class="text-indigo-600 font-bold">{{ $branch->name }} ({{ $branch->code }})</strong>.
                </p>
            </div>
            <a href="{{ route('orders.index') }}"
               class="inline-flex items-center gap-2 px-4 py-2 bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 rounded-xl text-xs sm:text-sm font-bold shadow-xs transition">
                <span>Lihat Daftar Order</span>
            </a>
        </div>

        <!-- Ringkasan Pipeline Produksi -->
        <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-8 gap-2.5">
            @foreach ($statusLabels as $key => $label)
                <a href="{{ route('production.index', ['tab' => 'queue', 'item_status' => $key]) }}"
                   class="p-3 rounded-2xl bg-white border border-slate-200/80 hover:border-indigo-300 shadow-xs transition">
                    <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400 truncate">{{ $label }}</div>
                    <div class="mt-1 text-xl font-black text-slate-900">{{ (int) ($statusCounts[$key] ?? 0) }}</div>
                </a>
            @endforeach
        </div>

        <!-- Tab Alur Kerja Produksi -->
        <div class="flex items-center gap-2 overflow-x-auto pb-1">
            <a href="{{ route('production.index', ['tab' => 'queue']) }}"
               class="px-4 py-2 rounded-xl text-xs font-bold whitespace-nowrap transition {{ $tab === 'queue' ? 'bg-indigo-600 text-white shadow-md shadow-indigo-600/25' : 'bg-white text-slate-600 hover:bg-slate-100 border border-slate-200/80' }}">
                Antrean Produksi
            </a>
            <a href="{{ route('production.index', ['tab' => 'qc']) }}"
               class="px-4 py-2 rounded-xl text-xs font-bold whitespace-nowrap transition {{ $tab === 'qc' ? 'bg-indigo-600 text-white shadow-md shadow-indigo-600/25' : 'bg-white text-slate-600 hover:bg-slate-100 border border-slate-200/80' }}">
                Finishing, QC &amp; Kendala ({{ (int) ($statusCounts['finishing'] ?? 0) + (int) ($statusCounts['quality_check'] ?? 0) + (int) ($statusCounts['problem'] ?? 0) }})
            </a>
            <a href="{{ route('production.index', ['tab' => 'ready']) }}"
               class="px-4 py-2 rounded-xl text-xs font-bold whitespace-nowrap transition {{ $tab === 'ready' ? 'bg-emerald-600 text-white shadow-md shadow-emerald-600/25' : 'bg-white text-slate-600 hover:bg-slate-100 border border-slate-200/80' }}">
                Siap Diambil / Serah Terima ({{ $readyOrdersCount }})
            </a>
            <a href="{{ route('production.index', ['tab' => 'completed']) }}"
               class="px-4 py-2 rounded-xl text-xs font-bold whitespace-nowrap transition {{ $tab === 'completed' ? 'bg-slate-800 text-white shadow-md' : 'bg-white text-slate-600 hover:bg-slate-100 border border-slate-200/80' }}">
                Selesai Diserahkan ({{ $completedOrdersCount }})
            </a>
        </div>

        <!-- Toolbar Filter -->
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs">
            <form method="GET" action="{{ route('production.index') }}" class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
                <input type="hidden" name="tab" value="{{ $tab }}">

                <div class="{{ $tab === 'queue' ? 'md:col-span-3' : 'md:col-span-5' }}">
                    <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1">Cari Nota / Pelanggan</label>
                    <input type="text" name="q" value="{{ $search }}" placeholder="LDR-... / Nama / HP"
                           class="w-full px-3.5 py-2 bg-slate-50/70 border border-slate-200 rounded-xl text-xs sm:text-sm focus:bg-white focus:border-indigo-500">
                </div>

                @if ($tab === 'queue')
                    <div class="md:col-span-2">
                        <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1">Status Item</label>
                        <select name="item_status" class="w-full px-3 py-2 bg-slate-50/70 border border-slate-200 rounded-xl text-xs sm:text-sm focus:bg-white focus:border-indigo-500">
                            <option value="all">Semua Status</option>
                            @foreach ($statusLabels as $key => $label)
                                <option value="{{ $key }}" {{ $itemStatus === $key ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif

                <div class="md:col-span-2">
                    <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1">Dari Tanggal</label>
                    <input type="date" name="date_from" value="{{ $dateFrom }}"
                           class="w-full px-3 py-2 bg-slate-50/70 border border-slate-200 rounded-xl text-xs sm:text-sm focus:bg-white focus:border-indigo-500">
                </div>

                <div class="md:col-span-2">
                    <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1">Sampai Tanggal</label>
                    <input type="date" name="date_to" value="{{ $dateTo }}"
                           class="w-full px-3 py-2 bg-slate-50/70 border border-slate-200 rounded-xl text-xs sm:text-sm focus:bg-white focus:border-indigo-500">
                </div>

                <div class="md:col-span-3 flex items-center gap-2">
                    <button type="submit"
                            class="flex-1 px-4 py-2.5 bg-slate-900 hover:bg-slate-800 text-white rounded-xl text-xs sm:text-sm font-bold shadow-xs transition">
                        Filter
                    </button>
                    <a href="{{ route('production.index', ['tab' => $tab]) }}"
                       class="px-3.5 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-600 rounded-xl text-xs sm:text-sm font-semibold transition">
                        Reset
                    </a>
                </div>
            </form>
        </div>

        @if (in_array($tab, ['queue', 'qc'], true))
            <!-- Daftar Antrean Item Produksi -->
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs sm:text-sm">
                        <thead class="bg-slate-50/90 border-b border-slate-200 text-slate-500 text-[11px] uppercase font-bold tracking-wider">
                            <tr>
                                <th class="px-5 py-4">Nota &amp; Pelanggan</th>
                                <th class="px-5 py-4">Item Layanan</th>
                                <th class="px-5 py-4">Status Saat Ini</th>
                                <th class="px-5 py-4">Perbarui Proses</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($items as $item)
                                @php
                                    $nextStatuses = \App\Actions\ChangeItemStatus::allowedNextStatuses($item->status);
                                @endphp
                                <tr class="hover:bg-slate-50/70 transition align-top" x-data="{ showHistory: false }">
                                    <td class="px-5 py-4">
                                        <a href="{{ route('orders.show', $item->order) }}" class="font-mono font-extrabold text-indigo-600 hover:text-indigo-800 text-xs">
                                            {{ $item->order?->order_number }}
                                        </a>
                                        <div class="font-bold text-slate-800 mt-0.5">{{ $item->order?->customer?->name ?? '-' }}</div>
                                        <div class="text-[11px] text-slate-400 mt-0.5">
                                            Est. selesai: {{ $item->order?->estimated_completion_at?->format('d/m H:i') }}
                                        </div>
                                    </td>

                                    <td class="px-5 py-4">
                                        <div class="font-bold text-slate-900">{{ $item->service_name_snapshot }}</div>
                                        <div class="text-xs text-slate-600 font-mono">
                                            {{ rtrim(rtrim((string) $item->quantity, '0'), '.') }} {{ $item->unit_snapshot }}
                                        </div>
                                        @if ($item->item_notes)
                                            <div class="text-[11px] text-amber-700 bg-amber-50 px-2 py-0.5 rounded-md inline-block mt-1">
                                                Catatan: {{ $item->item_notes }}
                                            </div>
                                        @endif
                                        @if ($item->statusHistories->isNotEmpty())
                                            <div class="mt-2">
                                                <button type="button" @click="showHistory = !showHistory"
                                                        class="text-[11px] font-bold text-indigo-600 hover:text-indigo-800">
                                                    <span x-text="showHistory ? 'Tutup Riwayat' : 'Lihat Riwayat ({{ $item->statusHistories->count() }})'"></span>
                                                </button>
                                                <div x-show="showHistory" class="mt-2 space-y-1 text-[11px] text-slate-500 border-l-2 border-slate-200 pl-2.5">
                                                    @foreach ($item->statusHistories as $hist)
                                                        <div>
                                                            <span class="font-semibold text-slate-700">
                                                                {{ $hist->from_status ? ($statusLabels[$hist->from_status] ?? $hist->from_status) . ' → ' : '' }}{{ $statusLabels[$hist->to_status] ?? $hist->to_status }}
                                                            </span>
                                                            ({{ $hist->created_at?->format('d/m H:i') }} &bull; {{ $hist->changedBy?->name ?? '-' }})
                                                            @if ($hist->note)
                                                                — <em>{{ $hist->note }}</em>
                                                            @endif
                                                        </div>
                                                    @endforeach
                                                </div>
                                            </div>
                                        @endif
                                    </td>

                                    <td class="px-5 py-4">
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold border {{ $itemBadgeStyles[$item->status] ?? 'bg-slate-100 text-slate-700' }}">
                                            {{ $statusLabels[$item->status] ?? $item->status }}
                                        </span>
                                    </td>

                                    <td class="px-5 py-4">
                                        @if ($canProduce && count($nextStatuses) > 0)
                                            <form method="POST" action="{{ route('production.items.status', $item) }}" class="flex flex-col sm:flex-row gap-2 items-stretch sm:items-center">
                                                @csrf
                                                <select name="to_status" required
                                                        class="px-2.5 py-1.5 bg-white border border-slate-300 rounded-lg text-xs focus:border-indigo-500 focus:ring-indigo-500">
                                                    @foreach ($nextStatuses as $nextStatus)
                                                        <option value="{{ $nextStatus }}">{{ $statusLabels[$nextStatus] ?? $nextStatus }}</option>
                                                    @endforeach
                                                </select>
                                                <input type="text" name="note" placeholder="Catatan proses/kendala..."
                                                       class="px-2.5 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-indigo-500">
                                                <button type="submit"
                                                        class="px-3 py-1.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg text-xs font-bold shadow-xs transition whitespace-nowrap">
                                                    Update
                                                </button>
                                            </form>
                                        @elseif (! $canProduce)
                                            <span class="text-xs text-slate-400">Hanya Operator / Admin</span>
                                        @else
                                            <span class="text-xs text-slate-400">Tidak ada transisi</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-6 py-14 text-center text-slate-400 text-xs">
                                        Tidak ada item dalam antrean ini pada cabang {{ $branch->name }}.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($items->hasPages())
                    <div class="p-4 border-t border-slate-100 bg-slate-50/50">
                        {{ $items->links() }}
                    </div>
                @endif
            </div>
        @else
            <!-- Daftar Order Siap Diambil / Selesai Diserahkan -->
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs sm:text-sm">
                        <thead class="bg-slate-50/90 border-b border-slate-200 text-slate-500 text-[11px] uppercase font-bold tracking-wider">
                            <tr>
                                <th class="px-6 py-4">No. Nota</th>
                                <th class="px-6 py-4">Pelanggan</th>
                                <th class="px-6 py-4">Item Selesai</th>
                                <th class="px-6 py-4 text-right">Total</th>
                                <th class="px-6 py-4 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($orders as $order)
                                <tr class="hover:bg-slate-50/70 transition">
                                    <td class="px-6 py-4">
                                        <a href="{{ route('orders.show', $order) }}" class="font-mono font-extrabold text-indigo-600 hover:text-indigo-800">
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
                                    <td class="px-6 py-4">
                                        <ul class="space-y-0.5 text-xs text-slate-700">
                                            @foreach ($order->items as $it)
                                                <li>
                                                    &bull; {{ $it->service_name_snapshot }}
                                                    ({{ rtrim(rtrim((string) $it->quantity, '0'), '.') }} {{ $it->unit_snapshot }})
                                                </li>
                                            @endforeach
                                        </ul>
                                    </td>
                                    <td class="px-6 py-4 text-right font-mono font-bold text-slate-900">
                                        Rp {{ number_format($order->total_amount, 0, ',', '.') }}
                                    </td>
                                    <td class="px-6 py-4 text-right whitespace-nowrap">
                                        <div class="inline-flex items-center gap-2">
                                            <a href="{{ route('orders.show', $order) }}"
                                               class="px-3 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg text-xs font-bold transition">
                                                Detail
                                            </a>
                                            @if ($tab === 'ready' && $canHandover)
                                                <form method="POST" action="{{ route('orders.complete', $order) }}">
                                                    @csrf
                                                    <button type="submit"
                                                            class="px-3.5 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-xs font-bold shadow-xs transition">
                                                        Serah Terima (Selesai)
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-6 py-14 text-center text-slate-400 text-xs">
                                        Tidak ada order pada tab ini.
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
        @endif
    </div>
</x-app-layout>
