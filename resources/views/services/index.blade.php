<x-app-layout>
    <div class="space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-slate-800">Master Layanan Laundry</h1>
                <p class="text-sm text-slate-500">Daftar layanan pusat dan harga efektif cabang aktif: <strong class="text-indigo-600">{{ $activeBranch->name ?? '-' }} ({{ $activeBranch->code ?? '-' }})</strong>.</p>
            </div>
            @if (Auth::user()->isOwner() || Auth::user()->isAdminCabang())
                <div class="flex items-center gap-2">
                    <a href="{{ route('branch-prices.index') }}" class="inline-flex items-center gap-2 px-3.5 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg text-sm font-semibold transition">
                        <span>🏢</span> Kelola Harga Cabang
                    </a>
                    <a href="{{ route('services.create') }}" class="inline-flex items-center gap-2 px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg text-sm font-semibold shadow-sm transition">
                        <span>➕</span> Tambah Layanan
                    </a>
                </div>
            @endif
        </div>

        <!-- Filter Kategori Tabs -->
        <div class="flex items-center gap-2 overflow-x-auto pb-1">
            <a href="{{ route('services.index') }}" class="px-3.5 py-1.5 rounded-lg text-xs font-semibold whitespace-nowrap transition {{ ! $categoryId ? 'bg-indigo-600 text-white shadow-sm' : 'bg-white text-slate-600 hover:bg-slate-100 border border-slate-200' }}">
                Semua Kategori
            </a>
            @foreach ($categories as $cat)
                <a href="{{ route('services.index', ['category_id' => $cat->id]) }}" class="px-3.5 py-1.5 rounded-lg text-xs font-semibold whitespace-nowrap transition {{ (string) $categoryId === (string) $cat->id ? 'bg-indigo-600 text-white shadow-sm' : 'bg-white text-slate-600 hover:bg-slate-100 border border-slate-200' }}">
                    {{ $cat->name }}
                </a>
            @endforeach
        </div>

        <!-- Tabel Layanan -->
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-600 text-xs uppercase font-semibold">
                        <tr>
                            <th class="px-6 py-3.5">Kode</th>
                            <th class="px-6 py-3.5">Nama Layanan</th>
                            <th class="px-6 py-3.5">Kategori</th>
                            <th class="px-6 py-3.5">Satuan</th>
                            <th class="px-6 py-3.5 text-right">Harga Dasar Pusat</th>
                            <th class="px-6 py-3.5 text-right">Harga Efektif Cabang ({{ $activeBranch->code ?? '-' }})</th>
                            <th class="px-6 py-3.5 text-center">Estimasi</th>
                            <th class="px-6 py-3.5 text-center">Status</th>
                            @if (Auth::user()->isOwner() || Auth::user()->isAdminCabang())
                                <th class="px-6 py-3.5 text-right">Aksi</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($services as $s)
                            <tr class="hover:bg-slate-50/75 transition">
                                <td class="px-6 py-4 font-mono text-xs font-bold text-slate-600">{{ $s->code }}</td>
                                <td class="px-6 py-4">
                                    <div class="font-bold text-slate-900">{{ $s->name }}</div>
                                    <div class="text-[11px] text-slate-400">Min. {{ number_format($s->minimum_quantity, 1) }} {{ $s->unit }} | Kelipatan {{ number_format($s->quantity_step, 1) }}</div>
                                </td>
                                <td class="px-6 py-4 text-xs font-medium text-slate-600">
                                    <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700">
                                        {{ $s->category?->name ?? '-' }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-xs text-slate-600">{{ $s->unit }}</td>
                                <td class="px-6 py-4 text-right font-mono text-slate-500">
                                    Rp {{ number_format($s->base_price, 0, ',', '.') }}
                                </td>
                                <td class="px-6 py-4 text-right font-mono">
                                    <span class="font-bold {{ $s->has_special_price ? 'text-amber-600' : 'text-slate-900' }}">
                                        Rp {{ number_format($s->effective_price ?? $s->base_price, 0, ',', '.') }}
                                    </span>
                                    @if ($s->has_special_price)
                                        <div class="text-[10px] text-amber-600 font-sans font-medium">★ Harga Khusus Cabang</div>
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-center text-xs text-slate-600">
                                    {{ $s->estimated_hours }} Jam
                                </td>
                                <td class="px-6 py-4 text-center">
                                    <span class="inline-block px-2 py-0.5 rounded-full text-xs font-semibold {{ $s->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' }}">
                                        {{ $s->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </td>
                                @if (Auth::user()->isOwner() || Auth::user()->isAdminCabang())
                                    <td class="px-6 py-4 text-right">
                                        <a href="{{ route('services.edit', $s) }}" class="text-indigo-600 hover:text-indigo-900 font-semibold text-xs">
                                            Edit
                                        </a>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="px-6 py-12 text-center text-slate-400">
                                    Belum ada layanan yang terdaftar.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($services->hasPages())
                <div class="p-4 border-t border-slate-100">
                    {{ $services->links() }}
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
