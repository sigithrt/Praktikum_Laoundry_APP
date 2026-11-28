<x-app-layout>
    <div class="space-y-6">
        <!-- Welcome Banner -->
        <div class="bg-gradient-to-r from-indigo-700 via-indigo-800 to-slate-900 rounded-2xl p-6 sm:p-8 text-white shadow-lg">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div>
                    <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-indigo-500/30 text-indigo-200 text-xs font-semibold mb-3">
                        <span>🏢</span> {{ $activeBranch->name ?? 'Cabang' }} (Kode: {{ $activeBranch->code ?? '-' }})
                    </div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight">
                        Selamat Datang, {{ Auth::user()->name }}! 👋
                    </h1>
                    <p class="mt-2 text-indigo-100 text-sm max-w-2xl leading-relaxed">
                        Anda saat ini login sebagai <strong class="underline decoration-indigo-400">{{ strtoupper(Auth::user()->role?->name ?? 'User') }}</strong>. Seluruh data operasional, pesanan, dan produksi yang ditampilkan secara otomatis terisolasi pada cabang aktif ini.
                    </p>
                </div>
                <div class="bg-white/10 backdrop-blur-md rounded-xl p-4 border border-white/10 text-xs space-y-1.5 shrink-0">
                    <div class="text-slate-300">Waktu Operasional:</div>
                    <div class="font-mono text-sm font-bold text-white">{{ now($activeBranch->timezone ?? 'Asia/Makassar')->format('d M Y, H:i') }} WITA</div>
                    <div class="text-[11px] text-indigo-200">Zona Waktu: {{ $activeBranch->timezone ?? 'Asia/Makassar' }}</div>
                </div>
            </div>
        </div>

        <!-- Info Grid -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <!-- Profil Cabang -->
            <div class="bg-white rounded-xl p-6 border border-slate-200 shadow-sm">
                <div class="flex items-center gap-3 text-slate-500 mb-3">
                    <span class="text-xl">📍</span>
                    <h3 class="font-bold text-slate-800">Detail Cabang Aktif</h3>
                </div>
                <dl class="space-y-2 text-xs">
                    <div>
                        <dt class="text-slate-400 font-medium">Alamat</dt>
                        <dd class="text-slate-700 font-semibold">{{ $activeBranch->address ?? '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-slate-400 font-medium">No. Telepon / WhatsApp</dt>
                        <dd class="text-slate-700 font-semibold">{{ $activeBranch->phone ?? '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-slate-400 font-medium">Email Cabang</dt>
                        <dd class="text-slate-700 font-semibold">{{ $activeBranch->email ?? '-' }}</dd>
                    </div>
                </dl>
            </div>

            <!-- Hak Akses User -->
            <div class="bg-white rounded-xl p-6 border border-slate-200 shadow-sm">
                <div class="flex items-center gap-3 text-slate-500 mb-3">
                    <span class="text-xl">🔐</span>
                    <h3 class="font-bold text-slate-800">Hak Akses & Otorisasi</h3>
                </div>
                <p class="text-xs text-slate-600 mb-3 leading-relaxed">
                    {{ Auth::user()->role?->description ?? 'Tidak ada deskripsi peran.' }}
                </p>
                <div class="pt-3 border-t border-slate-100 text-xs">
                    <div class="text-slate-400 font-medium mb-1.5">Cabang yang Dapat Anda Akses:</div>
                    <div class="flex flex-wrap gap-1.5">
                        @foreach ($accessibleBranches as $branch)
                            <span class="px-2 py-0.5 rounded-md text-[11px] font-semibold {{ $branch->id === $activeBranch->id ? 'bg-indigo-100 text-indigo-700 border border-indigo-200' : 'bg-slate-100 text-slate-600' }}">
                                {{ $branch->code }} ({{ $branch->name }})
                            </span>
                        @endforeach
                    </div>
                </div>
            </div>

            <!-- Status Sistem MVP -->
            <div class="bg-white rounded-xl p-6 border border-slate-200 shadow-sm">
                <div class="flex items-center gap-3 text-slate-500 mb-3">
                    <span class="text-xl">🚀</span>
                    <h3 class="font-bold text-slate-800">Kesiapan Tahap MVP</h3>
                </div>
                <ul class="text-xs space-y-2 text-slate-600">
                    <li class="flex items-center gap-2 text-emerald-700 font-semibold">
                        <span>✓</span> Tahap 0: Verifikasi Lingkungan (Selesai)
                    </li>
                    <li class="flex items-center gap-2 text-emerald-700 font-semibold">
                        <span>✓</span> Tahap 1: Auth, Role & Branch Scope (Aktif)
                    </li>
                    <li class="flex items-center gap-2 text-slate-400">
                        <span>○</span> Tahap 2: Master Data & Pelanggan
                    </li>
                    <li class="flex items-center gap-2 text-slate-400">
                        <span>○</span> Tahap 3: Order POS & Nota 58mm
                    </li>
                </ul>
            </div>
        </div>
    </div>
</x-app-layout>
