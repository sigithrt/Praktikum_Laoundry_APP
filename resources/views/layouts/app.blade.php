<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-slate-50">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Laundry App') }} - {{ $activeBranch->name ?? 'Sistem Laundry' }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="h-full font-sans antialiased text-slate-800" x-data="{ sidebarOpen: false }">
        <div class="min-h-full flex">
            <!-- Sidebar Desktop -->
            <aside class="hidden lg:flex lg:flex-col lg:w-64 bg-slate-900 text-white shrink-0 shadow-xl">
                <div class="h-16 flex items-center px-6 bg-slate-950 font-bold text-lg tracking-wide border-b border-slate-800">
                    <span class="text-indigo-400 mr-2 font-black">🧺</span> {{ config('app.name', 'Laundry App') }}
                </div>

                <!-- Cabang Aktif Badge -->
                <div class="p-4 bg-slate-800/60 border-b border-slate-800">
                    <div class="text-xs uppercase font-semibold text-slate-400 tracking-wider">Cabang Aktif</div>
                    <div class="text-sm font-bold text-white mt-0.5 truncate flex items-center gap-1.5">
                        <span class="inline-block w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                        {{ $activeBranch->name ?? '-' }} ({{ $activeBranch->code ?? '-' }})
                    </div>
                    <div class="mt-2 flex items-center justify-between text-xs text-slate-400">
                        <span class="px-2 py-0.5 rounded bg-slate-700 text-slate-300 font-medium uppercase text-[10px]">
                            {{ Auth::user()->role?->name ?? 'User' }}
                        </span>
                        <span>{{ $activeBranch->timezone ?? 'Asia/Makassar' }}</span>
                    </div>
                </div>

                <!-- Navigasi Menu -->
                <nav class="flex-1 px-3 py-4 space-y-1.5 overflow-y-auto text-sm">
                    <a href="{{ route('dashboard') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg transition {{ request()->routeIs('dashboard') ? 'bg-indigo-600 text-white font-semibold shadow' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        <span>📊</span> Dashboard
                    </a>

                    <div class="pt-2 pb-1 px-3 text-[11px] font-bold uppercase tracking-wider text-slate-400">Master & Data</div>

                    <a href="{{ route('customers.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg transition {{ request()->routeIs('customers.*') ? 'bg-indigo-600 text-white font-semibold shadow' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        <span>👥</span> Pelanggan
                    </a>

                    <a href="{{ route('services.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg transition {{ request()->routeIs('services.*') ? 'bg-indigo-600 text-white font-semibold shadow' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        <span>🏷️</span> Layanan & Harga
                    </a>

                    <a href="{{ route('branch-prices.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg transition {{ request()->routeIs('branch-prices.*') ? 'bg-indigo-600 text-white font-semibold shadow' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        <span>🏢</span> Harga Khusus Cabang
                    </a>

                    <a href="{{ route('payment-methods.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg transition {{ request()->routeIs('payment-methods.*') ? 'bg-indigo-600 text-white font-semibold shadow' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        <span>💳</span> Metode Pembayaran
                    </a>

                    <div class="pt-2 pb-1 px-3 text-[11px] font-bold uppercase tracking-wider text-slate-400">Operasional</div>

                    <a href="#" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-slate-400 hover:bg-slate-800 hover:text-slate-200 transition opacity-70">
                        <span>🧾</span> Order / POS <span class="text-[10px] bg-slate-800 px-1.5 py-0.5 rounded ml-auto text-slate-400">T3</span>
                    </a>
                    <a href="#" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-slate-400 hover:bg-slate-800 hover:text-slate-200 transition opacity-70">
                        <span>🧺</span> Antrean Produksi <span class="text-[10px] bg-slate-800 px-1.5 py-0.5 rounded ml-auto text-slate-400">T4</span>
                    </a>
                    <a href="#" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-slate-400 hover:bg-slate-800 hover:text-slate-200 transition opacity-70">
                        <span>💵</span> Kas & Pembayaran <span class="text-[10px] bg-slate-800 px-1.5 py-0.5 rounded ml-auto text-slate-400">T5</span>
                    </a>
                    <a href="#" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-slate-400 hover:bg-slate-800 hover:text-slate-200 transition opacity-70">
                        <span>📈</span> Laporan <span class="text-[10px] bg-slate-800 px-1.5 py-0.5 rounded ml-auto text-slate-400">T6</span>
                    </a>
                </nav>

                <div class="p-4 border-t border-slate-800 text-xs text-slate-400 text-center">
                    Multi-Branch System &copy; {{ date('Y') }}
                </div>
            </aside>

            <!-- Main Content Area -->
            <div class="flex-1 flex flex-col min-w-0">
                <!-- Top Header -->
                <header class="bg-white border-b border-slate-200 h-16 flex items-center justify-between px-4 sm:px-6 lg:px-8 shadow-sm">
                    <!-- Mobile Hamburger -->
                    <div class="flex items-center lg:hidden">
                        <button @click="sidebarOpen = !sidebarOpen" class="text-slate-600 hover:text-slate-900 p-2 rounded-md focus:outline-none">
                            <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path>
                            </svg>
                        </button>
                    </div>

                    <!-- Branch Selector -->
                    <div class="flex items-center gap-3">
                        <div class="hidden sm:flex items-center text-xs font-semibold uppercase tracking-wider text-slate-500">
                            🏢 Cabang Aktif:
                        </div>
                        <form method="POST" action="{{ route('branch.switch') }}" class="flex items-center">
                            @csrf
                            <select name="branch_id" onchange="this.form.submit()" class="text-xs sm:text-sm font-semibold rounded-lg border-slate-300 bg-slate-50 text-slate-800 py-1.5 pl-3 pr-8 focus:border-indigo-500 focus:ring-indigo-500 cursor-pointer shadow-sm">
                                @foreach ($accessibleBranches ?? [] as $b)
                                    <option value="{{ $b->id }}" {{ (isset($activeBranch) && $activeBranch->id === $b->id) ? 'selected' : '' }}>
                                        {{ $b->code }} - {{ $b->name }}
                                    </option>
                                @endforeach
                            </select>
                        </form>
                    </div>

                    <!-- User Profile & Logout -->
                    <div class="flex items-center gap-4">
                        <div class="text-right hidden sm:block">
                            <div class="text-sm font-bold text-slate-800 leading-tight">{{ Auth::user()->name }}</div>
                            <div class="text-xs text-slate-500">{{ Auth::user()->email }} ({{ Auth::user()->role?->name }})</div>
                        </div>

                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="px-3 py-1.5 text-xs font-semibold text-rose-600 bg-rose-50 hover:bg-rose-100 rounded-lg border border-rose-200 transition">
                                Keluar
                            </button>
                        </form>
                    </div>
                </header>

                <!-- Flash Status Alert -->
                @if (session('status'))
                    <div class="mx-4 sm:mx-6 lg:mx-8 mt-4 p-3.5 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-lg text-sm flex items-center justify-between">
                        <span class="flex items-center gap-2"><span>✅</span> {{ session('status') }}</span>
                    </div>
                @endif
                @if (session('error'))
                    <div class="mx-4 sm:mx-6 lg:mx-8 mt-4 p-3.5 bg-rose-50 border border-rose-200 text-rose-800 rounded-lg text-sm flex items-center justify-between">
                        <span class="flex items-center gap-2"><span>⚠️</span> {{ session('error') }}</span>
                    </div>
                @endif

                <!-- Page Content Slot -->
                <main class="flex-1 p-4 sm:p-6 lg:p-8">
                    {{ $slot }}
                </main>
            </div>
        </div>
    </body>
</html>
