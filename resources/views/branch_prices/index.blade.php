<x-app-layout>
    <div class="space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-slate-800">Harga Khusus Cabang</h1>
                <p class="text-sm text-slate-500">Menetapkan penyesuaian harga khusus cabang yang menimpa harga dasar pusat.</p>
            </div>
            <div class="flex items-center gap-2">
                <form method="GET" action="{{ route('branch-prices.index') }}" class="flex items-center gap-2">
                    <label class="text-xs font-semibold uppercase text-slate-500">Cabang:</label>
                    <select name="branch_id" onchange="this.form.submit()" class="text-xs font-semibold rounded-lg border-slate-300 py-1.5 pl-3 pr-8 focus:ring-indigo-500">
                        @foreach ($branches as $b)
                            <option value="{{ $b->id }}" {{ (string) $branchId === (string) $b->id ? 'selected' : '' }}>
                                {{ $b->code }} - {{ $b->name }}
                            </option>
                        @endforeach
                    </select>
                </form>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Form Tambah / Update Harga Cabang -->
            <div class="bg-white p-6 rounded-xl border border-slate-200 shadow-sm h-fit">
                <h2 class="text-base font-bold text-slate-800 mb-4 pb-2 border-b border-slate-100 flex items-center gap-2">
                    <span>🏷️</span> Pasang Harga Cabang
                </h2>

                <form method="POST" action="{{ route('branch-prices.store') }}" class="space-y-4">
                    @csrf
                    <input type="hidden" name="branch_id" value="{{ $branchId }}">

                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">Layanan *</label>
                        <select name="service_id" required class="w-full border-slate-300 rounded-lg text-sm focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="">-- Pilih Layanan --</option>
                            @foreach ($services as $srv)
                                <option value="{{ $srv->id }}">
                                    {{ $srv->name }} (Dasar: Rp {{ number_format($srv->base_price, 0, ',', '.') }})
                                </option>
                            @endforeach
                        </select>
                        @error('service_id') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">Harga Khusus Cabang (Rp) *</label>
                        <input type="number" name="price" required min="0" step="100" placeholder="Contoh: 14000" class="w-full border-slate-300 rounded-lg text-sm focus:border-indigo-500 focus:ring-indigo-500 font-mono">
                        @error('price') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">Mulai Berlaku *</label>
                        <input type="date" name="effective_from" value="{{ date('Y-m-d') }}" required class="w-full border-slate-300 rounded-lg text-sm focus:border-indigo-500 focus:ring-indigo-500">
                        @error('effective_from') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">Selesai Berlaku (Opsional)</label>
                        <input type="date" name="effective_until" class="w-full border-slate-300 rounded-lg text-sm focus:border-indigo-500 focus:ring-indigo-500">
                        <span class="text-[11px] text-slate-400">Kosongkan jika berlaku selamanya tanpa batas waktu.</span>
                        @error('effective_until') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="inline-flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" name="is_active" value="1" checked class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                            <span class="text-xs font-medium text-slate-700">Aktifkan Harga Ini</span>
                        </label>
                    </div>

                    <button type="submit" class="w-full py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg text-sm font-semibold shadow-sm transition">
                        Simpan Harga Cabang
                    </button>
                </form>
            </div>

            <!-- Tabel Daftar Harga Khusus Cabang -->
            <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="p-4 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
                    <span class="text-xs font-bold uppercase tracking-wider text-slate-600">Daftar Harga Cabang Terdaftar</span>
                    <span class="text-xs text-slate-400">Total: {{ $branchPrices->total() }}</span>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-slate-50 border-b border-slate-200 text-slate-600 text-xs uppercase font-semibold">
                            <tr>
                                <th class="px-5 py-3">Layanan</th>
                                <th class="px-5 py-3 text-right">Harga Cabang</th>
                                <th class="px-5 py-3 text-right">Harga Pusat</th>
                                <th class="px-5 py-3">Masa Berlaku</th>
                                <th class="px-5 py-3 text-center">Status</th>
                                <th class="px-5 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-xs">
                            @forelse ($branchPrices as $bp)
                                <tr class="hover:bg-slate-50/75 transition">
                                    <td class="px-5 py-3.5">
                                        <div class="font-bold text-slate-900">{{ $bp->service?->name ?? '-' }}</div>
                                        <div class="text-[11px] text-slate-400">{{ $bp->service?->code }} ({{ $bp->service?->unit }})</div>
                                    </td>
                                    <td class="px-5 py-3.5 text-right font-mono font-bold text-amber-700">
                                        Rp {{ number_format($bp->price, 0, ',', '.') }}
                                    </td>
                                    <td class="px-5 py-3.5 text-right font-mono text-slate-400">
                                        Rp {{ number_format($bp->service?->base_price ?? 0, 0, ',', '.') }}
                                    </td>
                                    <td class="px-5 py-3.5">
                                        <div>Mulai: {{ $bp->effective_from?->format('d/m/Y') }}</div>
                                        <div class="text-[11px] text-slate-400">
                                            Selesai: {{ $bp->effective_until ? $bp->effective_until->format('d/m/Y') : 'Selamanya' }}
                                        </div>
                                    </td>
                                    <td class="px-5 py-3.5 text-center">
                                        <span class="inline-block px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $bp->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' }}">
                                            {{ $bp->is_active ? 'Aktif' : 'Nonaktif' }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-3.5 text-right">
                                        <form method="POST" action="{{ route('branch-prices.toggle', $bp) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="text-xs font-semibold {{ $bp->is_active ? 'text-rose-600 hover:text-rose-800' : 'text-emerald-600 hover:text-emerald-800' }}">
                                                {{ $bp->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-5 py-10 text-center text-slate-400">
                                        Belum ada harga khusus untuk cabang ini. Semua layanan menggunakan harga dasar pusat.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($branchPrices->hasPages())
                    <div class="p-4 border-t border-slate-100">
                        {{ $branchPrices->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
