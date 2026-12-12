<x-app-layout>
    @php
        $canManageCash = Auth::user()->isOwner() || Auth::user()->isAdminCabang() || Auth::user()->isKasir();
    @endphp

    <div class="space-y-6">
        <!-- Header -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Kas &amp; Sesi Kasir</h1>
                <p class="text-xs sm:text-sm text-slate-500 mt-0.5">
                    Buka/tutup shift kasir dan pantau arus kas masuk cabang:
                    <strong class="text-indigo-600 font-bold">{{ $branch->name }} ({{ $branch->code }})</strong>.
                </p>
            </div>
            <a href="{{ route('orders.index') }}"
               class="inline-flex items-center gap-2 px-4 py-2 bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 rounded-xl text-xs sm:text-sm font-bold shadow-xs transition">
                <span>Ke Daftar Order</span>
            </a>
        </div>

        <!-- Panel Sesi Kasir Aktif -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            @if ($myOpenSession)
                @php
                    $cashIn = $myOpenSession->totalValidCashPayments();
                    $expectedNow = $myOpenSession->runningExpectedCash();
                @endphp
                <div class="bg-white p-6 rounded-2xl border border-emerald-200 shadow-sm space-y-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                                Sesi Kasir Aktif
                            </span>
                            <h2 class="text-base font-extrabold text-slate-900 mt-2">
                                Shift {{ $myOpenSession->user?->name }}
                            </h2>
                            <p class="text-xs text-slate-500">Dibuka: {{ $myOpenSession->opened_at?->format('d M Y, H:i') }}</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-3 gap-3 p-4 rounded-xl bg-slate-50 border border-slate-200/70 text-xs">
                        <div>
                            <div class="text-slate-400 font-medium">Kas Awal</div>
                            <div class="font-mono font-bold text-slate-900 mt-0.5">Rp {{ number_format($myOpenSession->opening_cash, 0, ',', '.') }}</div>
                        </div>
                        <div>
                            <div class="text-slate-400 font-medium">Tunai Masuk</div>
                            <div class="font-mono font-bold text-emerald-700 mt-0.5">+ Rp {{ number_format($cashIn, 0, ',', '.') }}</div>
                        </div>
                        <div>
                            <div class="text-slate-400 font-medium">Kas Sistem</div>
                            <div class="font-mono font-extrabold text-indigo-700 mt-0.5">Rp {{ number_format($expectedNow, 0, ',', '.') }}</div>
                        </div>
                    </div>

                    @if ($canManageCash)
                        <form method="POST" action="{{ route('cash-sessions.close', $myOpenSession) }}" class="pt-3 border-t border-slate-100 space-y-3">
                            @csrf
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Kas Fisik Aktual di Laci (Rp) *</label>
                                <input type="number" name="actual_cash" value="{{ old('actual_cash', $expectedNow) }}" min="0" step="1" required
                                       class="w-full px-3.5 py-2 bg-white border border-slate-300 rounded-xl text-sm font-mono font-bold focus:border-indigo-500 focus:ring-indigo-500">
                                @error('actual_cash') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                            </div>
                            <button type="submit"
                                    class="w-full py-2.5 px-4 bg-rose-600 hover:bg-rose-700 text-white rounded-xl text-xs sm:text-sm font-bold shadow-sm transition">
                                Tutup Sesi Kasir &amp; Hitung Selisih
                            </button>
                        </form>
                    @endif
                </div>
            @elseif ($canManageCash)
                <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-sm space-y-4">
                    <div>
                        <h2 class="text-base font-extrabold text-slate-900">Buka Sesi Kasir Baru</h2>
                        <p class="text-xs text-slate-500 mt-0.5">Catat modal kas awal di laci sebelum menerima pembayaran tunai.</p>
                    </div>

                    <form method="POST" action="{{ route('cash-sessions.open') }}" class="space-y-4">
                        @csrf
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Kas Awal / Modal Laci (Rp) *</label>
                            <input type="number" name="opening_cash" value="{{ old('opening_cash', 0) }}" min="0" step="1" required
                                   class="w-full px-3.5 py-2.5 bg-white border border-slate-300 rounded-xl text-sm font-mono font-bold focus:border-indigo-500 focus:ring-indigo-500">
                            @error('opening_cash') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                        <button type="submit"
                                class="w-full py-2.5 px-4 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-xs sm:text-sm font-bold shadow-md shadow-indigo-600/20 transition">
                            Buka Sesi Kasir
                        </button>
                    </form>
                </div>
            @endif

            <!-- Ringkasan Sesi Terbuka di Cabang -->
            <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-sm space-y-3">
                <h2 class="text-sm font-bold uppercase tracking-wider text-slate-600">Shift Terbuka Cabang {{ $branch->code }}</h2>
                @forelse ($openSessions as $os)
                    <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200/70 flex items-center justify-between text-xs">
                        <div>
                            <div class="font-bold text-slate-900">{{ $os->user?->name ?? '-' }}</div>
                            <div class="text-slate-400">Sejak {{ $os->opened_at?->format('d/m H:i') }}</div>
                        </div>
                        <div class="text-right">
                            <div class="text-slate-400">Kas Sistem</div>
                            <div class="font-mono font-bold text-indigo-700">Rp {{ number_format($os->runningExpectedCash(), 0, ',', '.') }}</div>
                        </div>
                    </div>
                @empty
                    <p class="text-xs text-slate-400 py-4">Saat ini tidak ada sesi kasir yang sedang terbuka pada cabang ini.</p>
                @endforelse
            </div>
        </div>

        <!-- Riwayat Sesi Kasir -->
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100">
                <h2 class="text-sm font-bold text-slate-800">Riwayat Sesi Kasir</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs sm:text-sm">
                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 text-[11px] uppercase font-bold tracking-wider">
                        <tr>
                            <th class="px-6 py-3.5">Kasir</th>
                            <th class="px-6 py-3.5">Waktu Buka / Tutup</th>
                            <th class="px-6 py-3.5 text-right">Kas Awal</th>
                            <th class="px-6 py-3.5 text-right">Kas Sistem</th>
                            <th class="px-6 py-3.5 text-right">Kas Fisik</th>
                            <th class="px-6 py-3.5 text-right">Selisih</th>
                            <th class="px-6 py-3.5 text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($sessions as $s)
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-6 py-3.5 font-bold text-slate-900">{{ $s->user?->name ?? '-' }}</td>
                                <td class="px-6 py-3.5 text-xs text-slate-600">
                                    <div>Buka: {{ $s->opened_at?->format('d M Y, H:i') }}</div>
                                    @if ($s->closed_at)
                                        <div class="text-slate-400">Tutup: {{ $s->closed_at->format('d M Y, H:i') }}</div>
                                    @endif
                                </td>
                                <td class="px-6 py-3.5 text-right font-mono">Rp {{ number_format($s->opening_cash, 0, ',', '.') }}</td>
                                <td class="px-6 py-3.5 text-right font-mono">
                                    {{ $s->expected_cash !== null ? 'Rp ' . number_format($s->expected_cash, 0, ',', '.') : '—' }}
                                </td>
                                <td class="px-6 py-3.5 text-right font-mono">
                                    {{ $s->actual_cash !== null ? 'Rp ' . number_format($s->actual_cash, 0, ',', '.') : '—' }}
                                </td>
                                <td class="px-6 py-3.5 text-right font-mono font-bold">
                                    @if ($s->difference_amount !== null)
                                        <span class="{{ $s->difference_amount < 0 ? 'text-rose-600' : ($s->difference_amount > 0 ? 'text-emerald-600' : 'text-slate-700') }}">
                                            {{ $s->difference_amount > 0 ? '+' : '' }}Rp {{ number_format($s->difference_amount, 0, ',', '.') }}
                                        </span>
                                    @else
                                        —
                                    @endif
                                </td>
                                <td class="px-6 py-3.5 text-center">
                                    @if ($s->isOpen())
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">OPEN</span>
                                    @else
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-600">CLOSED</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-6 py-10 text-center text-xs text-slate-400">Belum ada sesi kasir.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($sessions->hasPages())
                <div class="p-4 border-t border-slate-100">{{ $sessions->links() }}</div>
            @endif
        </div>

        <!-- Daftar Pembayaran Terbaru -->
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100">
                <h2 class="text-sm font-bold text-slate-800">Transaksi Pembayaran Cabang {{ $branch->code }}</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs sm:text-sm">
                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 text-[11px] uppercase font-bold tracking-wider">
                        <tr>
                            <th class="px-6 py-3.5">No. Kuitansi</th>
                            <th class="px-6 py-3.5">Order &amp; Pelanggan</th>
                            <th class="px-6 py-3.5">Metode</th>
                            <th class="px-6 py-3.5 text-right">Nominal</th>
                            <th class="px-6 py-3.5 text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($recentPayments as $pay)
                            <tr>
                                <td class="px-6 py-3.5 font-mono font-bold text-slate-800">
                                    {{ $pay->payment_number }}
                                    <div class="text-[11px] font-sans font-normal text-slate-400">{{ $pay->paid_at?->format('d M Y, H:i') }}</div>
                                </td>
                                <td class="px-6 py-3.5">
                                    <a href="{{ route('orders.show', $pay->order) }}" class="font-mono font-bold text-indigo-600 hover:underline">
                                        {{ $pay->order?->order_number }}
                                    </a>
                                    <div class="text-xs text-slate-500">{{ $pay->order?->customer?->name ?? '-' }}</div>
                                </td>
                                <td class="px-6 py-3.5 text-slate-700">{{ $pay->paymentMethod?->name ?? '-' }}</td>
                                <td class="px-6 py-3.5 text-right font-mono font-bold text-slate-900">Rp {{ number_format($pay->amount, 0, ',', '.') }}</td>
                                <td class="px-6 py-3.5 text-center">
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $pay->isValid() ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }}">
                                        {{ strtoupper($pay->status) }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-6 py-10 text-center text-xs text-slate-400">Belum ada pembayaran tercatat.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($recentPayments->hasPages())
                <div class="p-4 border-t border-slate-100">{{ $recentPayments->links() }}</div>
            @endif
        </div>
    </div>
</x-app-layout>
