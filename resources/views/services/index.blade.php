<x-app-layout>
    <div class="space-y-6">
        <!-- Header -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Katalog Layanan & Harga</h1>
                <p class="text-xs sm:text-sm text-slate-500 mt-0.5">
                    Daftar layanan pusat dan harga efektif cabang: <strong class="text-indigo-600 font-bold">{{ $activeBranch->name ?? 'Balikpapan' }} ({{ $activeBranch->code ?? 'BPN' }})</strong>.
                </p>
            </div>
            @if (Auth::user()->isOwner() || Auth::user()->isAdminCabang())
                <div class="flex items-center gap-2.5">
                    <a href="{{ route('branch-prices.index') }}" 
                       class="inline-flex items-center gap-2 px-3.5 py-2.5 bg-white hover:bg-slate-50 text-slate-700 border border-slate-200/90 rounded-xl text-xs sm:text-sm font-bold shadow-xs transition">
                        <svg class="w-4 h-4 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                        </svg>
                        <span>Atur Harga Cabang</span>
                    </a>
                    <a href="{{ route('services.create') }}" 
                       class="inline-flex items-center gap-2 px-4 py-2.5 bg-gradient-to-r from-indigo-600 to-indigo-700 hover:from-indigo-700 hover:to-indigo-800 text-white rounded-xl text-xs sm:text-sm font-bold shadow-md shadow-indigo-600/25 transition">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                        </svg>
                        <span>Tambah Layanan</span>
                    </a>
                </div>
            @endif
        </div>

        <!-- Filter Kategori Tabs -->
        <div class="flex items-center gap-2 overflow-x-auto pb-1 scrollbar-none">
            <a href="{{ route('services.index') }}" 
               class="px-4 py-2 rounded-xl text-xs font-bold whitespace-nowrap transition {{ ! $categoryId ? 'bg-indigo-600 text-white shadow-md shadow-indigo-600/25' : 'bg-white text-slate-600 hover:bg-slate-100 border border-slate-200/80 shadow-xs' }}">
                Semua Kategori
            </a>
            @foreach ($categories as $cat)
                <a href="{{ route('services.index', ['category_id' => $cat->id]) }}" 
                   class="px-4 py-2 rounded-xl text-xs font-bold whitespace-nowrap transition {{ (string) $categoryId === (string) $cat->id ? 'bg-indigo-600 text-white shadow-md shadow-indigo-600/25' : 'bg-white text-slate-600 hover:bg-slate-100 border border-slate-200/80 shadow-xs' }}">
                    {{ $cat->name }}
                </a>
            @endforeach
        </div>

        <!-- Tabel Layanan Modern -->
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs sm:text-sm">
                    <thead class="bg-slate-50/90 border-b border-slate-200 text-slate-500 text-[11px] uppercase font-bold tracking-wider">
                        <tr>
                            <th class="px-6 py-4">Kode</th>
                            <th class="px-6 py-4">Layanan & Spesifikasi</th>
                            <th class="px-6 py-4">Kategori</th>
                            <th class="px-6 py-4">Satuan</th>
                            <th class="px-6 py-4 text-right">Harga Dasar Pusat</th>
                            <th class="px-6 py-4 text-right">Harga Cabang ({{ $activeBranch->code ?? 'ALL' }})</th>
                            <th class="px-6 py-4 text-center">Durasi</th>
                            <th class="px-6 py-4 text-center">Status</th>
                            @if (Auth::user()->isOwner() || Auth::user()->isAdminCabang())
                                <th class="px-6 py-4 text-right">Aksi</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($services as $s)
                            <tr class="hover:bg-slate-50/80 transition">
                                <td class="px-6 py-4 font-mono font-bold text-xs text-slate-600">
                                    <span class="px-2 py-1 rounded-md bg-slate-100 border border-slate-200/60">{{ $s->code }}</span>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="font-extrabold text-slate-900">{{ $s->name }}</div>
                                    <div class="text-[11px] text-slate-400 mt-0.5">
                                        Min. kuantitas: <span class="font-semibold text-slate-600">{{ number_format($s->minimum_quantity, 1) }} {{ $s->unit }}</span> | Kelipatan: <span class="font-semibold text-slate-600">{{ number_format($s->quantity_step, 1) }}</span>
                                    </div>
                                </td>
                                <td class="px-6 py-4">
                                    <span class="px-2.5 py-1 rounded-full text-[11px] font-semibold bg-slate-100 text-slate-700">
                                        {{ $s->category?->name ?? '—' }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 font-medium text-slate-600 uppercase text-xs">{{ $s->unit }}</td>
                                <td class="px-6 py-4 text-right font-mono text-slate-400">
                                    Rp {{ number_format($s->base_price, 0, ',', '.') }}
                                </td>
                                <td class="px-6 py-4 text-right font-mono">
                                    <div class="font-extrabold text-sm {{ $s->has_special_price ? 'text-amber-600' : 'text-slate-900' }}">
                                        Rp {{ number_format($s->effective_price ?? $s->base_price, 0, ',', '.') }}
                                    </div>
                                    @if ($s->has_special_price)
                                        <div class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[9px] font-bold bg-amber-50 text-amber-700 border border-amber-200/60 mt-0.5 font-sans">
                                            <span>★</span> Khusus {{ $activeBranch->code }}
                                        </div>
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-center">
                                    <span class="font-mono text-xs font-semibold text-slate-700">{{ $s->estimated_hours }} Jam</span>
                                </td>
                                <td class="px-6 py-4 text-center">
                                    @if ($s->is_active)
                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200/60">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Aktif
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-rose-50 text-rose-700 border border-rose-200/60">
                                            Nonaktif
                                        </span>
                                    @endif
                                </td>
                                @if (Auth::user()->isOwner() || Auth::user()->isAdminCabang())
                                    <td class="px-6 py-4 text-right">
                                        <a href="{{ route('services.edit', $s) }}" 
                                           class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg text-xs font-bold text-indigo-600 bg-indigo-50/80 hover:bg-indigo-100 transition">
                                            Edit
                                        </a>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="px-6 py-12 text-center text-slate-400">
                                    Belum ada layanan pada kategori ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($services->hasPages())
                <div class="p-4 border-t border-slate-100 bg-slate-50/50">
                    {{ $services->links() }}
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
