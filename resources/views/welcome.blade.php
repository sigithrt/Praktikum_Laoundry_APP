<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-slate-950 text-white antialiased">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ config('app.name', 'Laundry App') }} — Sistem Laundry Multi-Cabang</title>

        <!-- Google Fonts: Plus Jakarta Sans -->
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">

        @vite(['resources/css/app.css', 'resources/js/app.js'])

        <style>
            body {
                font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
            }
        </style>
    </head>
    <body class="h-full flex flex-col justify-between overflow-x-hidden selection:bg-indigo-500 selection:text-white relative">
        <!-- Ambient Background Glows -->
        <div class="absolute top-0 left-1/2 -translate-x-1/2 w-[1000px] h-[500px] bg-gradient-to-b from-indigo-600/25 via-indigo-900/10 to-transparent blur-[120px] pointer-events-none -z-10"></div>
        <div class="absolute bottom-0 right-0 w-[500px] h-[500px] bg-cyan-600/10 blur-[140px] pointer-events-none -z-10"></div>

        <!-- Top Header Navigation -->
        <header class="w-full border-b border-slate-800/80 bg-slate-950/70 backdrop-blur-md sticky top-0 z-50">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-20 flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-gradient-to-tr from-indigo-600 via-indigo-500 to-cyan-400 flex items-center justify-center text-white shadow-lg shadow-indigo-500/25 ring-1 ring-white/20">
                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z" />
                        </svg>
                    </div>
                    <div>
                        <span class="text-lg font-black tracking-tight text-white leading-none">
                            LAUNDRY<span class="text-indigo-400">PRO</span>
                        </span>
                        <div class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mt-0.5">
                            Enterprise Multi-Outlet
                        </div>
                    </div>
                </div>

                <div>
                    @auth
                        <a href="{{ route('dashboard') }}" 
                           class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-xs sm:text-sm font-bold shadow-lg shadow-indigo-600/30 transition">
                            <span>Buka Dashboard &rarr;</span>
                        </a>
                    @else
                        <a href="{{ route('login') }}" 
                           class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-white text-slate-950 hover:bg-slate-100 text-xs sm:text-sm font-bold shadow-lg shadow-white/10 transition">
                            <span>Masuk ke Sistem</span>
                        </a>
                    @endauth
                </div>
            </div>
        </header>

        <!-- Hero Section -->
        <main class="flex-1 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16 sm:py-24 flex flex-col items-center text-center justify-center">
            <!-- Badge -->
            <div class="inline-flex items-center gap-2 px-4 py-1.5 rounded-full bg-indigo-500/10 border border-indigo-500/20 text-xs font-bold text-indigo-300 mb-8 backdrop-blur-sm shadow-sm">
                <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                <span>MVP Operasional Multi-Cabang Siap Pakai</span>
            </div>

            <!-- Headline -->
            <h1 class="text-4xl sm:text-6xl font-black tracking-tight text-white max-w-4xl leading-[1.15]">
                Sistem Manajemen Laundry Terpusat untuk <span class="bg-gradient-to-r from-indigo-400 via-indigo-300 to-cyan-400 bg-clip-text text-transparent">Banyak Cabang</span>
            </h1>

            <p class="mt-6 text-base sm:text-lg text-slate-400 max-w-2xl leading-relaxed">
                Kelola lini Kiloan, Satuan, Sepatu, dan Karpet dengan isolasi data aman per cabang, penentuan harga server dinamis, serta sistem kasir POS yang akurat.
            </p>

            <!-- CTA Buttons -->
            <div class="mt-10 flex flex-col sm:flex-row items-center gap-4">
                <a href="{{ route('login') }}" 
                   class="w-full sm:w-auto px-8 py-4 rounded-2xl bg-gradient-to-r from-indigo-600 to-indigo-500 hover:from-indigo-500 hover:to-indigo-600 text-white text-sm font-extrabold shadow-xl shadow-indigo-600/30 transition transform hover:-translate-y-0.5">
                    Mulai Masuk & Demo Akun &rarr;
                </a>
                <a href="#fitur" 
                   class="w-full sm:w-auto px-7 py-4 rounded-2xl bg-slate-900/80 hover:bg-slate-800 text-slate-300 hover:text-white border border-slate-800 text-sm font-bold transition">
                    Pelajari Fitur Arsitektur
                </a>
            </div>

            <!-- 4 Grid Highlight Features -->
            <div id="fitur" class="mt-20 grid grid-cols-1 md:grid-cols-4 gap-4 text-left w-full">
                <div class="p-5 rounded-2xl bg-slate-900/60 border border-slate-800 backdrop-blur-sm">
                    <div class="text-2xl mb-2">🏢</div>
                    <div class="text-sm font-bold text-white">Isolasi Multi-Cabang</div>
                    <div class="text-xs text-slate-400 mt-1">Data cabang dibatasi 2 lapis via middleware dan global scope Eloquent.</div>
                </div>

                <div class="p-5 rounded-2xl bg-slate-900/60 border border-slate-800 backdrop-blur-sm">
                    <div class="text-2xl mb-2">💰</div>
                    <div class="text-sm font-bold text-white">PricingService Cerdas</div>
                    <div class="text-xs text-slate-400 mt-1">Harga khusus cabang otomatis menimpa harga pusat berdasarkan tanggal berlaku.</div>
                </div>

                <div class="p-5 rounded-2xl bg-slate-900/60 border border-slate-800 backdrop-blur-sm">
                    <div class="text-2xl mb-2">⚡</div>
                    <div class="text-sm font-bold text-white">Cari Pelanggan Instan</div>
                    <div class="text-xs text-slate-400 mt-1">Deteksi cepat no HP / WhatsApp di kasir tanpa memperlambat antrean order.</div>
                </div>

                <div class="p-5 rounded-2xl bg-slate-900/60 border border-slate-800 backdrop-blur-sm">
                    <div class="text-2xl mb-2">🧾</div>
                    <div class="text-sm font-bold text-white">Snapshot Nota & Lock</div>
                    <div class="text-xs text-slate-400 mt-1">Nomor nota urut harian dengan lockForUpdate anti-duplikasi.</div>
                </div>
            </div>
        </main>

        <!-- Footer -->
        <footer class="border-t border-slate-900 py-6 text-center text-xs text-slate-500">
            <div class="max-w-7xl mx-auto px-4">
                Laundry Multi-Cabang System &copy; {{ date('Y') }} — Dikembangkan dengan Laravel 12 & Laragon.
            </div>
        </footer>
    </body>
</html>
