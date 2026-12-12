<x-app-layout>
    @php
        $totalServices = \App\Models\Service::where('is_active', true)->count();
        $totalCustomers = \App\Models\Customer::count();
        $totalPaymentMethods = \App\Models\PaymentMethod::where('is_active', true)->count();
        $totalBranches = \App\Models\Branch::where('is_active', true)->count();
    @endphp

    <div class="space-y-6">
        <!-- Hero Banner with Mesh Gradient -->
        <div class="relative overflow-hidden rounded-3xl bg-gradient-to-r from-indigo-900 via-indigo-800 to-slate-900 p-6 sm:p-8 text-white shadow-xl shadow-indigo-950/20">
            <!-- Decorative Glow Elements -->
            <div class="absolute -right-16 -top-16 w-64 h-64 rounded-full bg-indigo-500/20 blur-3xl pointer-events-none"></div>
            <div class="absolute -left-16 -bottom-16 w-64 h-64 rounded-full bg-cyan-500/10 blur-3xl pointer-events-none"></div>

            <div class="relative flex flex-col lg:flex-row lg:items-center justify-between gap-6">
                <div class="space-y-2">
                    <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/10 backdrop-blur-md border border-white/15 text-[11px] font-semibold text-indigo-200">
                        <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                        Sistem Aktif — Cabang {{ $activeBranch->name ?? 'Balikpapan' }} ({{ $activeBranch->code ?? 'BPN' }})
                    </div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight">
                        Halo, {{ Auth::user()->name }}! 👋
                    </h1>
                    <p class="text-sm text-indigo-100/90 max-w-2xl leading-relaxed">
                        Anda masuk dengan wewenang <strong class="text-white underline decoration-indigo-400 decoration-2 underline-offset-2">{{ strtoupper(Auth::user()->role?->name ?? 'User') }}</strong>. Seluruh proses pesanan, katalog harga, dan antrean kerja terisolasi secara otomatis pada cabang aktif ini.
                    </p>
                </div>

                <!-- Clock & Quick Info Box -->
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

        <!-- Metric Stat Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <!-- Card 1: Layanan -->
            <div class="p-5 rounded-2xl bg-white border border-slate-200/80 shadow-sm hover:shadow-md transition">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold uppercase tracking-wider text-slate-400">Total Layanan</span>
                    <div class="w-9 h-9 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z" />
                        </svg>
                    </div>
                </div>
                <div class="mt-3 text-2xl font-black text-slate-800 tracking-tight">{{ $totalServices }}</div>
                <div class="mt-1 text-[11px] text-slate-500 flex items-center gap-1">
                    <span class="text-emerald-600 font-semibold">Aktif</span> di 4 lini kategori
                </div>
            </div>

            <!-- Card 2: Pelanggan -->
            <div class="p-5 rounded-2xl bg-white border border-slate-200/80 shadow-sm hover:shadow-md transition">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold uppercase tracking-wider text-slate-400">Pelanggan</span>
                    <div class="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                        </svg>
                    </div>
                </div>
                <div class="mt-3 text-2xl font-black text-slate-800 tracking-tight">{{ $totalCustomers }}</div>
                <div class="mt-1 text-[11px] text-slate-500">
                    Terdaftar dalam database
                </div>
            </div>

            <!-- Card 3: Metode Pembayaran -->
            <div class="p-5 rounded-2xl bg-white border border-slate-200/80 shadow-sm hover:shadow-md transition">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold uppercase tracking-wider text-slate-400">Metode Bayar</span>
                    <div class="w-9 h-9 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" />
                        </svg>
                    </div>
                </div>
                <div class="mt-3 text-2xl font-black text-slate-800 tracking-tight">{{ $totalPaymentMethods }}</div>
                <div class="mt-1 text-[11px] text-slate-500">
                    Tunai, Transfer, & QRIS
                </div>
            </div>

            <!-- Card 4: Cabang -->
            <div class="p-5 rounded-2xl bg-white border border-slate-200/80 shadow-sm hover:shadow-md transition">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold uppercase tracking-wider text-slate-400">Total Cabang</span>
                    <div class="w-9 h-9 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                        </svg>
                    </div>
                </div>
                <div class="mt-3 text-2xl font-black text-slate-800 tracking-tight">{{ $totalBranches }}</div>
                <div class="mt-1 text-[11px] text-slate-500">
                    Balikpapan, Samarinda, Banjarmasin
                </div>
            </div>
        </div>

        <!-- Quick Actions & Branch Details -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Left 2 Cols: Quick Action Shortcuts & Tahap Roadmap -->
            <div class="lg:col-span-2 space-y-6">
                <!-- Action Shortcuts -->
                <div class="p-6 rounded-2xl bg-white border border-slate-200/80 shadow-sm">
                    <h2 class="text-sm font-bold uppercase tracking-wider text-slate-600 mb-4 flex items-center gap-2">
                        <span>⚡</span> Aksi Cepat Master Data
                    </h2>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <a href="{{ route('customers.create') }}" class="group p-4 rounded-xl border border-slate-200 hover:border-indigo-400 hover:bg-indigo-50/50 transition">
                            <div class="w-8 h-8 rounded-lg bg-indigo-100 text-indigo-700 flex items-center justify-center mb-2 group-hover:scale-110 transition">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z" />
                                </svg>
                            </div>
                            <div class="text-xs font-bold text-slate-800">Daftar Pelanggan</div>
                            <div class="text-[11px] text-slate-400 mt-0.5">Tambah data pelanggan baru</div>
                        </a>

                        <a href="{{ route('services.index') }}" class="group p-4 rounded-xl border border-slate-200 hover:border-indigo-400 hover:bg-indigo-50/50 transition">
                            <div class="w-8 h-8 rounded-lg bg-emerald-100 text-emerald-700 flex items-center justify-center mb-2 group-hover:scale-110 transition">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z" />
                                </svg>
                            </div>
                            <div class="text-xs font-bold text-slate-800">Katalog Layanan</div>
                            <div class="text-[11px] text-slate-400 mt-0.5">Lihat harga dasar & cabang</div>
                        </a>

                        <a href="{{ route('branch-prices.index') }}" class="group p-4 rounded-xl border border-slate-200 hover:border-indigo-400 hover:bg-indigo-50/50 transition">
                            <div class="w-8 h-8 rounded-lg bg-amber-100 text-amber-700 flex items-center justify-center mb-2 group-hover:scale-110 transition">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                            </div>
                            <div class="text-xs font-bold text-slate-800">Harga Khusus</div>
                            <div class="text-[11px] text-slate-400 mt-0.5">Atur harga promo/khusus cabang</div>
                        </a>
                    </div>
                </div>

                <!-- Progress Roadmap -->
                <div class="p-6 rounded-2xl bg-white border border-slate-200/80 shadow-sm">
                    <h2 class="text-sm font-bold uppercase tracking-wider text-slate-600 mb-4 flex items-center gap-2">
                        <span>🎯</span> Tahapan Pengembangan MVP
                    </h2>
                    <div class="space-y-3">
                        <div class="flex items-center gap-3 p-3 rounded-xl bg-emerald-50/60 border border-emerald-200/80">
                            <div class="w-7 h-7 rounded-lg bg-emerald-600 text-white flex items-center justify-center text-xs font-bold shrink-0">
                                ✓
                            </div>
                            <div class="flex-1 min-w-0">
                                <div class="text-xs font-bold text-emerald-950">Tahap 0: Verifikasi Laragon & Database</div>
                                <div class="text-[11px] text-emerald-800">Database laundry_app & laundry_app_test siap</div>
                            </div>
                            <span class="text-[10px] font-bold uppercase tracking-wider text-emerald-700 bg-emerald-200/60 px-2 py-0.5 rounded-md">Selesai</span>
                        </div>

                        <div class="flex items-center gap-3 p-3 rounded-xl bg-emerald-50/60 border border-emerald-200/80">
                            <div class="w-7 h-7 rounded-lg bg-emerald-600 text-white flex items-center justify-center text-xs font-bold shrink-0">
                                ✓
                            </div>
                            <div class="flex-1 min-w-0">
                                <div class="text-xs font-bold text-emerald-950">Tahap 1: Auth Breeze, Multi-Cabang & Branch Scope</div>
                                <div class="text-[11px] text-emerald-800">Otorisasi role, global scope Eloquent, penolakan user nonaktif</div>
                            </div>
                            <span class="text-[10px] font-bold uppercase tracking-wider text-emerald-700 bg-emerald-200/60 px-2 py-0.5 rounded-md">Selesai</span>
                        </div>

                        <div class="flex items-center gap-3 p-3 rounded-xl bg-emerald-50/60 border border-emerald-200/80">
                            <div class="w-7 h-7 rounded-lg bg-emerald-600 text-white flex items-center justify-center text-xs font-bold shrink-0">
                                ✓
                            </div>
                            <div class="flex-1 min-w-0">
                                <div class="text-xs font-bold text-emerald-950">Tahap 2: Master Layanan, Pelanggan & PricingService</div>
                                <div class="text-[11px] text-emerald-800">Penetapan harga cabang, kategori layanan, dan metode bayar</div>
                            </div>
                            <span class="text-[10px] font-bold uppercase tracking-wider text-emerald-700 bg-emerald-200/60 px-2 py-0.5 rounded-md">Selesai</span>
                        </div>

                        <div class="flex items-center gap-3 p-3 rounded-xl bg-emerald-50/60 border border-emerald-200/80">
                            <div class="w-7 h-7 rounded-lg bg-emerald-600 text-white flex items-center justify-center text-xs font-bold shrink-0">
                                ✓
                            </div>
                            <div class="flex-1 min-w-0">
                                <div class="text-xs font-bold text-emerald-950">Tahap 3: Order/POS &amp; Cetak Nota Thermal 58mm</div>
                                <div class="text-[11px] text-emerald-800">Nomor nota lockForUpdate, snapshot harga, form Alpine.js, cetak nota 58mm/80mm</div>
                            </div>
                            <span class="text-[10px] font-bold uppercase tracking-wider text-emerald-700 bg-emerald-200/60 px-2 py-0.5 rounded-md">Selesai</span>
                        </div>

                        <div class="flex items-center gap-3 p-3 rounded-xl bg-emerald-50/60 border border-emerald-200/80">
                            <div class="w-7 h-7 rounded-lg bg-emerald-600 text-white flex items-center justify-center text-xs font-bold shrink-0">
                                ✓
                            </div>
                            <div class="flex-1 min-w-0">
                                <div class="text-xs font-bold text-emerald-950">Tahap 4: Antrean Produksi &amp; QC Item</div>
                                <div class="text-[11px] text-emerald-800">Action ChangeItemStatus, riwayat status item, QC, dan serah terima order</div>
                            </div>
                            <span class="text-[10px] font-bold uppercase tracking-wider text-emerald-700 bg-emerald-200/60 px-2 py-0.5 rounded-md">Selesai</span>
                        </div>

                        <div class="flex items-center gap-3 p-3 rounded-xl bg-emerald-50/60 border border-emerald-200/80">
                            <div class="w-7 h-7 rounded-lg bg-emerald-600 text-white flex items-center justify-center text-xs font-bold shrink-0">
                                ✓
                            </div>
                            <div class="flex-1 min-w-0">
                                <div class="text-xs font-bold text-emerald-950">Tahap 5: Pembayaran &amp; Sesi Kasir</div>
                                <div class="text-[11px] text-emerald-800">RecordPayment idempotent, DP/pelunasan, buka &amp; tutup kasir</div>
                            </div>
                            <span class="text-[10px] font-bold uppercase tracking-wider text-emerald-700 bg-emerald-200/60 px-2 py-0.5 rounded-md">Selesai</span>
                        </div>

                        <div class="flex items-center gap-3 p-3 rounded-xl bg-indigo-50/60 border border-indigo-200/80">
                            <div class="w-7 h-7 rounded-lg bg-indigo-600 text-white flex items-center justify-center text-xs font-bold shrink-0">
                                6
                            </div>
                            <div class="flex-1 min-w-0">
                                <div class="text-xs font-bold text-indigo-950">Tahap 6: Laporan &amp; Dashboard Konsolidasi</div>
                                <div class="text-[11px] text-indigo-700">Omzet order vs kas diterima, piutang, ekspor CSV</div>
                            </div>
                            <span class="text-[10px] font-bold uppercase tracking-wider text-indigo-700 bg-indigo-200/60 px-2 py-0.5 rounded-md animate-pulse">Berikutnya</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right 1 Col: Active Branch Details & User Authorization -->
            <div class="space-y-6">
                <!-- Info Cabang -->
                <div class="p-6 rounded-2xl bg-white border border-slate-200/80 shadow-sm">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-3 flex items-center gap-1.5">
                        <svg class="w-4 h-4 text-indigo-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                        </svg>
                        Detail Cabang Aktif
                    </h3>
                    <div class="space-y-3 text-xs">
                        <div>
                            <span class="text-slate-400 font-medium">Nama Outlet</span>
                            <div class="font-bold text-slate-800 text-sm mt-0.5">{{ $activeBranch->name ?? '-' }}</div>
                        </div>
                        <div>
                            <span class="text-slate-400 font-medium">Alamat</span>
                            <div class="font-semibold text-slate-700 mt-0.5 leading-relaxed">{{ $activeBranch->address ?? '-' }}</div>
                        </div>
                        <div>
                            <span class="text-slate-400 font-medium">Kontak & WhatsApp</span>
                            <div class="font-mono font-semibold text-slate-700 mt-0.5">{{ $activeBranch->phone ?? '-' }}</div>
                        </div>
                        <div>
                            <span class="text-slate-400 font-medium">Zona Waktu</span>
                            <div class="font-semibold text-slate-700 mt-0.5">{{ $activeBranch->timezone ?? 'Asia/Makassar' }}</div>
                        </div>
                    </div>
                </div>

                <!-- Hak Akses Cabang -->
                <div class="p-6 rounded-2xl bg-white border border-slate-200/80 shadow-sm">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-3 flex items-center gap-1.5">
                        <svg class="w-4 h-4 text-indigo-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                        </svg>
                        Akses Cabang Akun Ini
                    </h3>
                    <p class="text-xs text-slate-600 mb-3 leading-relaxed">
                        {{ Auth::user()->role?->description }}
                    </p>
                    <div class="space-y-2 text-xs">
                        <span class="text-slate-400 font-medium block">Cabang Diizinkan:</span>
                        <div class="flex flex-wrap gap-1.5">
                            @foreach ($accessibleBranches as $b)
                                <span class="px-2.5 py-1 rounded-lg text-[11px] font-bold {{ $b->id === $activeBranch->id ? 'bg-indigo-600 text-white shadow-sm' : 'bg-slate-100 text-slate-700 border border-slate-200' }}">
                                    {{ $b->code }} — {{ $b->name }}
                                </span>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
