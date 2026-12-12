<x-app-layout>
    @php
        $statusStyles = [
            'received'   => 'bg-sky-50 text-sky-700 border-sky-200/80',
            'processing' => 'bg-amber-50 text-amber-700 border-amber-200/80',
            'ready'      => 'bg-emerald-50 text-emerald-700 border-emerald-200/80',
            'completed'  => 'bg-indigo-50 text-indigo-700 border-indigo-200/80',
            'cancelled'  => 'bg-rose-50 text-rose-700 border-rose-200/80',
        ];
        $statusLabels = [
            'received'   => 'Diterima',
            'processing' => 'Diproses',
            'ready'      => 'Siap Diambil',
            'completed'  => 'Selesai',
            'cancelled'  => 'Dibatalkan',
        ];
        $paymentStyles = [
            'unpaid'  => 'bg-rose-50 text-rose-700 border-rose-200/80',
            'partial' => 'bg-amber-50 text-amber-700 border-amber-200/80',
            'paid'    => 'bg-emerald-50 text-emerald-700 border-emerald-200/80',
        ];
        $paymentLabels = [
            'unpaid'  => 'Belum Bayar',
            'partial' => 'DP / Sebagian',
            'paid'    => 'Lunas',
        ];
        $canManage = Auth::user()->isOwner() || Auth::user()->isAdminCabang() || Auth::user()->isKasir();
        $canCancel = $canManage && in_array($order->status, ['received', 'processing'], true);
    @endphp

    <div class="max-w-5xl mx-auto space-y-6">
        <!-- Header -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <div class="flex items-center gap-2.5 flex-wrap">
                    <h1 class="text-2xl font-extrabold font-mono text-slate-900 tracking-tight">{{ $order->order_number }}</h1>
                    <span class="px-2.5 py-1 rounded-full text-xs font-bold border {{ $statusStyles[$order->status] ?? 'bg-slate-100 text-slate-600' }}">
                        {{ $statusLabels[$order->status] ?? $order->status }}
                    </span>
                    <span class="px-2.5 py-1 rounded-full text-xs font-bold border {{ $paymentStyles[$order->payment_status] ?? 'bg-slate-100 text-slate-600' }}">
                        {{ $paymentLabels[$order->payment_status] ?? $order->payment_status }}
                    </span>
                </div>
                <p class="text-xs sm:text-sm text-slate-500 mt-1">
                    Cabang: <strong>{{ $order->branch?->name }} ({{ $order->branch?->code }})</strong> &bull;
                    Kasir: <strong>{{ $order->creator?->name ?? '-' }}</strong>
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                @if ($canManage && $order->isReady())
                    <form method="POST" action="{{ route('orders.complete', $order) }}">
                        @csrf
                        <button type="submit"
                                class="inline-flex items-center gap-1.5 px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-bold shadow-md shadow-emerald-600/25 transition">
                            <span>Serah Terima (Selesai)</span>
                        </button>
                    </form>
                @endif
                <a href="{{ route('orders.receipt', ['order' => $order, 'paper' => '58']) }}" target="_blank"
                   class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-slate-900 hover:bg-slate-800 text-white rounded-xl text-xs font-bold shadow-sm transition">
                    <span>Cetak Nota 58mm</span>
                </a>
                <a href="{{ route('orders.receipt', ['order' => $order, 'paper' => '80']) }}" target="_blank"
                   class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 rounded-xl text-xs font-bold shadow-xs transition">
                    <span>Nota 80mm</span>
                </a>
                <a href="{{ route('orders.index') }}"
                   class="px-3.5 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-semibold transition">
                    &larr; Daftar Order
                </a>
            </div>
        </div>

        @if ($order->isCancelled())
            <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-900 text-xs sm:text-sm">
                <div class="font-bold">Order Dibatalkan pada {{ $order->cancelled_at?->format('d M Y, H:i') }}</div>
                <div class="mt-1">Alasan: {{ $order->cancel_reason }}</div>
            </div>
        @endif

        <!-- Info Cards -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm space-y-2 text-xs sm:text-sm">
                <h2 class="text-xs font-bold uppercase tracking-wider text-slate-400">Informasi Pelanggan</h2>
                <div class="text-base font-extrabold text-slate-900">{{ $order->customer?->name ?? '-' }}</div>
                <div class="font-mono text-slate-600">{{ $order->customer?->phone ?? '-' }}</div>
                @if ($order->customer?->address)
                    <div class="text-slate-500">{{ $order->customer->address }}</div>
                @endif
                @if ($order->notes)
                    <div class="pt-2 border-t border-slate-100 text-slate-600">
                        <span class="font-semibold">Catatan Order:</span> {{ $order->notes }}
                    </div>
                @endif
            </div>

            <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm space-y-2 text-xs sm:text-sm">
                <h2 class="text-xs font-bold uppercase tracking-wider text-slate-400">Waktu &amp; Estimasi Selesai</h2>
                <div class="flex justify-between">
                    <span class="text-slate-500">Tanggal Masuk</span>
                    <span class="font-semibold text-slate-800">{{ $order->received_at?->format('d M Y, H:i') }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-500">Estimasi Selesai</span>
                    <span class="font-bold text-indigo-600">{{ $order->estimated_completion_at?->format('d M Y, H:i') }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-500">Jumlah Item</span>
                    <span class="font-semibold text-slate-800">{{ $order->items->count() }} item</span>
                </div>
            </div>
        </div>

        <!-- Tabel Item Snapshot -->
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                <h2 class="text-sm font-bold text-slate-800">Rincian Item Layanan (Snapshot Harga Saat Transaksi)</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs sm:text-sm">
                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 text-[11px] uppercase font-bold tracking-wider">
                        <tr>
                            <th class="px-6 py-3.5">Layanan</th>
                            <th class="px-6 py-3.5 text-right">Kuantitas</th>
                            <th class="px-6 py-3.5 text-right">Harga Satuan</th>
                            <th class="px-6 py-3.5 text-center">Status Item</th>
                            <th class="px-6 py-3.5 text-right">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($order->items as $item)
                            <tr>
                                <td class="px-6 py-4">
                                    <div class="font-bold text-slate-900">{{ $item->service_name_snapshot }}</div>
                                    @if ($item->item_notes)
                                        <div class="text-[11px] text-slate-500 mt-0.5">Catatan: {{ $item->item_notes }}</div>
                                    @endif
                                    @if ($item->statusHistories->isNotEmpty())
                                        <div class="mt-2 space-y-1 text-[11px] text-slate-500 border-l-2 border-indigo-200 pl-2.5">
                                            @foreach ($item->statusHistories as $hist)
                                                <div>
                                                    <span class="font-semibold text-slate-700">
                                                        {{ $hist->from_status ? (\App\Models\OrderItem::STATUS_LABELS[$hist->from_status] ?? $hist->from_status) . ' → ' : '' }}{{ \App\Models\OrderItem::STATUS_LABELS[$hist->to_status] ?? $hist->to_status }}
                                                    </span>
                                                    <span class="text-slate-400">({{ $hist->created_at?->format('d/m H:i') }} &bull; {{ $hist->changedBy?->name ?? '-' }})</span>
                                                    @if ($hist->note)
                                                        <span class="italic text-slate-600">— {{ $hist->note }}</span>
                                                    @endif
                                                </div>
                                            @endforeach
                                        </div>
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-right font-mono text-slate-700">
                                    {{ rtrim(rtrim((string) $item->quantity, '0'), '.') }} {{ $item->unit_snapshot }}
                                </td>
                                <td class="px-6 py-4 text-right font-mono text-slate-600">
                                    Rp {{ number_format($item->unit_price, 0, ',', '.') }}
                                </td>
                                <td class="px-6 py-4 text-center">
                                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-slate-100 text-slate-700">
                                        {{ $item->statusLabel() }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-right font-mono font-bold text-slate-900">
                                    Rp {{ number_format($item->subtotal, 0, ',', '.') }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <!-- Total Breakdown -->
            <div class="p-6 bg-slate-50/70 border-t border-slate-200 flex justify-end">
                <div class="w-full max-w-xs space-y-2 text-xs sm:text-sm">
                    <div class="flex justify-between text-slate-600">
                        <span>Subtotal</span>
                        <span class="font-mono">Rp {{ number_format($order->subtotal, 0, ',', '.') }}</span>
                    </div>
                    @if ($order->discount_amount > 0)
                        <div class="flex justify-between text-emerald-700">
                            <span>Diskon</span>
                            <span class="font-mono">- Rp {{ number_format($order->discount_amount, 0, ',', '.') }}</span>
                        </div>
                    @endif
                    @if ($order->additional_fee > 0)
                        <div class="flex justify-between text-slate-600">
                            <span>Biaya Tambahan</span>
                            <span class="font-mono">+ Rp {{ number_format($order->additional_fee, 0, ',', '.') }}</span>
                        </div>
                    @endif
                    <div class="flex justify-between pt-2 border-t border-slate-200 text-base font-extrabold text-slate-900">
                        <span>Total Tagihan</span>
                        <span class="font-mono text-indigo-700">Rp {{ number_format($order->total_amount, 0, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between text-slate-600">
                        <span>Sudah Dibayar</span>
                        <span class="font-mono">Rp {{ number_format($order->paid_amount, 0, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between font-bold text-rose-700">
                        <span>Sisa Tagihan</span>
                        <span class="font-mono">Rp {{ number_format($order->remainingAmount(), 0, ',', '.') }}</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Pembayaran Order & Riwayat Transaksi -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Form Pembayaran (jika belum lunas & belum dibatalkan) -->
            <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-sm space-y-4">
                <h2 class="text-sm font-bold uppercase tracking-wider text-slate-700">Catat Pembayaran</h2>

                @if ($canManage && ! $order->isCancelled() && $order->remainingAmount() > 0)
                    <form method="POST" action="{{ route('orders.payments.store', $order) }}" class="space-y-3"
                          x-data="{ amount: {{ (int) old('amount', $order->remainingAmount()) }} }">
                        @csrf
                        <input type="hidden" name="idempotency_key" value="{{ old('idempotency_key', $idempotencyKey) }}">

                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1">Metode Pembayaran *</label>
                            <select name="payment_method_id" required
                                    class="w-full px-3 py-2 bg-white border border-slate-300 rounded-xl text-xs sm:text-sm focus:border-indigo-500 focus:ring-indigo-500">
                                @foreach ($paymentMethods as $pm)
                                    <option value="{{ $pm->id }}" {{ (string) old('payment_method_id') === (string) $pm->id ? 'selected' : '' }}>
                                        {{ $pm->name }} ({{ strtoupper($pm->type) }})
                                    </option>
                                @endforeach
                            </select>
                            @error('payment_method_id') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <div class="flex items-center justify-between mb-1">
                                <label class="block text-xs font-semibold text-slate-600">Nominal Bayar (Rp) *</label>
                                <div class="flex items-center gap-1.5">
                                    <button type="button" @click="amount = {{ (int) ceil($order->remainingAmount() / 2) }}"
                                            class="text-[10px] font-bold px-2 py-0.5 rounded bg-slate-100 hover:bg-slate-200 text-slate-700">
                                        DP 50%
                                    </button>
                                    <button type="button" @click="amount = {{ (int) $order->remainingAmount() }}"
                                            class="text-[10px] font-bold px-2 py-0.5 rounded bg-indigo-50 hover:bg-indigo-100 text-indigo-700">
                                        Lunas
                                    </button>
                                </div>
                            </div>
                            <input type="number" name="amount" x-model.number="amount" min="1" max="{{ $order->remainingAmount() }}" step="1" required
                                   class="w-full px-3 py-2 bg-white border border-slate-300 rounded-xl text-xs sm:text-sm font-mono font-bold focus:border-indigo-500 focus:ring-indigo-500">
                            <div class="text-[11px] text-slate-400 mt-1">
                                Maksimal sisa tagihan: Rp {{ number_format($order->remainingAmount(), 0, ',', '.') }}
                            </div>
                            @error('amount') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1">No. Referensi (Opsional)</label>
                            <input type="text" name="reference_number" value="{{ old('reference_number') }}"
                                   placeholder="No. transfer / approval QRIS..."
                                   class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs sm:text-sm focus:bg-white focus:border-indigo-500">
                            @error('reference_number') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                        </div>

                        <button type="submit"
                                class="w-full py-2.5 px-4 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-xs sm:text-sm font-bold shadow-md shadow-indigo-600/20 transition">
                            Simpan Pembayaran
                        </button>
                    </form>
                @elseif ($order->isCancelled())
                    <p class="text-xs text-rose-600">Order dibatalkan; pembayaran tidak tersedia.</p>
                @elseif ($order->remainingAmount() === 0)
                    <div class="p-3.5 rounded-xl bg-emerald-50 border border-emerald-200/70 text-emerald-800 text-xs font-semibold">
                        Tagihan order ini sudah lunas (Rp {{ number_format($order->paid_amount, 0, ',', '.') }}).
                    </div>
                @else
                    <p class="text-xs text-slate-400">Hanya kasir, admin cabang, atau owner yang dapat mencatat pembayaran.</p>
                @endif
            </div>

            <!-- Riwayat Pembayaran -->
            <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                    <h2 class="text-sm font-bold text-slate-800">Riwayat Pembayaran</h2>
                    <span class="text-xs text-slate-500">{{ $order->payments->count() }} transaksi</span>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs sm:text-sm">
                        <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 text-[11px] uppercase font-bold tracking-wider">
                            <tr>
                                <th class="px-5 py-3">No. Kuitansi &amp; Waktu</th>
                                <th class="px-5 py-3">Metode</th>
                                <th class="px-5 py-3">Kasir</th>
                                <th class="px-5 py-3 text-right">Nominal</th>
                                <th class="px-5 py-3 text-center">Status</th>
                                @if (Auth::user()->isOwner() || Auth::user()->isAdminCabang())
                                    <th class="px-5 py-3 text-right">Aksi</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($order->payments as $pay)
                                <tr class="{{ $pay->isValid() ? '' : 'bg-rose-50/40 text-slate-400' }}">
                                    <td class="px-5 py-3.5">
                                        <div class="font-mono font-bold {{ $pay->isValid() ? 'text-slate-900' : 'line-through' }}">
                                            {{ $pay->payment_number }}
                                        </div>
                                        <div class="text-[11px] text-slate-400">{{ $pay->paid_at?->format('d M Y, H:i') }}</div>
                                    </td>
                                    <td class="px-5 py-3.5">
                                        <div class="font-semibold">{{ $pay->paymentMethod?->name ?? '-' }}</div>
                                        @if ($pay->reference_number)
                                            <div class="text-[11px] font-mono text-slate-400">Ref: {{ $pay->reference_number }}</div>
                                        @endif
                                    </td>
                                    <td class="px-5 py-3.5 text-slate-600">{{ $pay->receiver?->name ?? '-' }}</td>
                                    <td class="px-5 py-3.5 text-right font-mono font-bold {{ $pay->isValid() ? 'text-slate-900' : 'line-through' }}">
                                        Rp {{ number_format($pay->amount, 0, ',', '.') }}
                                    </td>
                                    <td class="px-5 py-3.5 text-center">
                                        @if ($pay->isValid())
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200/70">VALID</span>
                                        @else
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200/70">VOID</span>
                                        @endif
                                    </td>
                                    @if (Auth::user()->isOwner() || Auth::user()->isAdminCabang())
                                        <td class="px-5 py-3.5 text-right">
                                            @if ($pay->isValid())
                                                <form method="POST" action="{{ route('payments.void', $pay) }}">
                                                    @csrf
                                                    <button type="submit"
                                                            class="px-2.5 py-1 bg-rose-50 hover:bg-rose-100 text-rose-700 rounded-lg text-[11px] font-bold transition">
                                                        Void
                                                    </button>
                                                </form>
                                            @else
                                                <span class="text-[11px] text-slate-400">—</span>
                                            @endif
                                        </td>
                                    @endif
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-6 py-10 text-center text-xs text-slate-400">
                                        Belum ada pembayaran tercatat untuk order ini.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Pembatalan Order (jika masih boleh dibatalkan) -->
        @if ($canCancel)
            <div class="bg-white p-6 rounded-2xl border border-rose-200/80 shadow-sm space-y-3" x-data="{ openCancel: false }">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-sm font-bold text-rose-800">Batalkan Order</h3>
                        <p class="text-xs text-slate-500">Order tidak dihapus permanen; pembatalan mencatat waktu dan alasan.</p>
                    </div>
                    <button type="button" @click="openCancel = !openCancel"
                            class="px-3.5 py-2 bg-rose-50 hover:bg-rose-100 text-rose-700 rounded-xl text-xs font-bold transition">
                        Form Pembatalan
                    </button>
                </div>

                <form method="POST" action="{{ route('orders.cancel', $order) }}" x-show="openCancel" class="pt-3 border-t border-rose-100 space-y-3">
                    @csrf
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Alasan Pembatalan *</label>
                        <textarea name="cancel_reason" rows="2" required
                                  placeholder="Jelaskan alasan pembatalan order..."
                                  class="w-full px-3 py-2 border border-slate-300 rounded-xl text-xs sm:text-sm focus:border-rose-500 focus:ring-rose-500">{{ old('cancel_reason') }}</textarea>
                        @error('cancel_reason')
                            <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                    <div class="flex justify-end">
                        <button type="submit"
                                class="px-4 py-2 bg-rose-600 hover:bg-rose-700 text-white rounded-xl text-xs font-bold shadow-sm transition">
                            Konfirmasi Batalkan Order
                        </button>
                    </div>
                </form>
            </div>
        @endif
    </div>
</x-app-layout>
