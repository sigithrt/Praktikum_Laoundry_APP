<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-slate-50/70 antialiased">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Laundry App') }} — {{ $activeBranch->name ?? 'Sistem Multi-Cabang' }}</title>

        <!-- Google Fonts: Plus Jakarta Sans -->
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

        <!-- Scripts / CSS -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])

        <style>
            body {
                font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
            }
        </style>
    </head>
    <body class="h-full text-slate-800" x-data="{ sidebarOpen: false }">
        <div class="min-h-full flex">
            <!-- Mobile Sidebar Backdrop -->
            <div x-show="sidebarOpen" 
                 x-transition:enter="transition-opacity ease-linear duration-300"
                 x-transition:enter-start="opacity-0"
                 x-transition:enter-end="opacity-100"
                 x-transition:leave="transition-opacity ease-linear duration-300"
                 x-transition:leave-start="opacity-100"
                 x-transition:leave-end="opacity-0"
                 @click="sidebarOpen = false" 
                 class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-40 lg:hidden"></div>

            <!-- Sidebar Desktop & Mobile Drawer -->
            <aside :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
                   class="fixed inset-y-0 left-0 z-50 w-72 bg-[#0B1120] text-slate-300 flex flex-col transition-transform duration-300 ease-in-out lg:static lg:w-64 shrink-0 shadow-2xl lg:shadow-none border-r border-slate-800/80">
                
                <!-- Brand Header -->
                <div class="h-16 flex items-center justify-between px-5 border-b border-slate-800/80 bg-[#070C18]">
                    <a href="{{ route('dashboard') }}" class="flex items-center gap-3 group">
                        <div class="w-9 h-9 rounded-xl bg-gradient-to-tr from-indigo-600 via-indigo-500 to-cyan-400 flex items-center justify-center text-white shadow-md shadow-indigo-500/20 ring-1 ring-white/20 group-hover:scale-105 transition">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z" />
                            </svg>
                        </div>
                        <div class="flex flex-col">
                            <span class="text-sm font-extrabold tracking-tight text-white leading-none">
                                LAUNDRY<span class="text-indigo-400">PRO</span>
                            </span>
                            <span class="text-[9px] font-semibold text-slate-400 tracking-wider uppercase mt-0.5">
                                Multi-Cabang v1.0
                            </span>
                        </div>
                    </a>

                    <!-- Close button for mobile -->
                    <button @click="sidebarOpen = false" class="lg:hidden text-slate-400 hover:text-white p-1 rounded-md">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>

                <!-- Active Branch Card -->
                <div class="p-3.5 m-3 rounded-xl bg-gradient-to-b from-slate-800/60 to-slate-900/80 border border-slate-700/60 shadow-inner">
                    <div class="flex items-center justify-between">
                        <span class="text-[10px] font-bold tracking-wider uppercase text-slate-400">Cabang Aktif</span>
                        <span class="flex h-2 w-2 relative">
                            <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                            <span class="relative inline-flex rounded-full h-2 w-2 bg-emerald-500"></span>
                        </span>
                    </div>
                    <div class="mt-1 text-sm font-bold text-white tracking-tight truncate flex items-center gap-1.5">
                        {{ $activeBranch->name ?? 'Pusat' }}
                    </div>
                    <div class="mt-2 flex items-center justify-between text-[11px] text-slate-400 pt-2 border-t border-slate-700/50">
                        <span class="px-2 py-0.5 rounded-full font-semibold uppercase text-[9px] tracking-wider
                            {{ Auth::user()->isOwner() ? 'bg-amber-400/10 text-amber-300 ring-1 ring-amber-400/20' : 'bg-indigo-400/10 text-indigo-300 ring-1 ring-indigo-400/20' }}">
                            {{ Auth::user()->role?->name ?? 'User' }}
                        </span>
                        <span class="font-mono text-slate-400">{{ $activeBranch->code ?? 'ALL' }}</span>
                    </div>
                </div>

                <!-- Navigation Links -->
                <nav class="flex-1 px-3 py-2 space-y-1 overflow-y-auto text-xs font-medium">
                    <!-- Section: Utama -->
                    <div class="px-3 pt-2 pb-1 text-[10px] font-bold uppercase tracking-wider text-slate-500">
                        Menu Utama
                    </div>

                    <a href="{{ route('dashboard') }}" 
                       class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition group {{ request()->routeIs('dashboard') ? 'bg-indigo-600 text-white font-semibold shadow-lg shadow-indigo-600/30' : 'text-slate-400 hover:bg-slate-800/80 hover:text-slate-100' }}">
                        <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('dashboard') ? 'text-white' : 'text-slate-400 group-hover:text-indigo-400' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" />
                        </svg>
                        <span>Dashboard</span>
                    </a>

                    <!-- Section: Master Data -->
                    <div class="px-3 pt-3 pb-1 text-[10px] font-bold uppercase tracking-wider text-slate-500">
                        Master & Pelanggan
                    </div>

                    <a href="{{ route('customers.index') }}" 
                       class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition group {{ request()->routeIs('customers.*') ? 'bg-indigo-600 text-white font-semibold shadow-lg shadow-indigo-600/30' : 'text-slate-400 hover:bg-slate-800/80 hover:text-slate-100' }}">
                        <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('customers.*') ? 'text-white' : 'text-slate-400 group-hover:text-indigo-400' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                        </svg>
                        <span>Data Pelanggan</span>
                    </a>

                    <a href="{{ route('services.index') }}" 
                       class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition group {{ request()->routeIs('services.*') ? 'bg-indigo-600 text-white font-semibold shadow-lg shadow-indigo-600/30' : 'text-slate-400 hover:bg-slate-800/80 hover:text-slate-100' }}">
                        <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('services.*') ? 'text-white' : 'text-slate-400 group-hover:text-indigo-400' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z" />
                        </svg>
                        <span>Layanan & Harga</span>
                    </a>

                    <a href="{{ route('branch-prices.index') }}" 
                       class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition group {{ request()->routeIs('branch-prices.*') ? 'bg-indigo-600 text-white font-semibold shadow-lg shadow-indigo-600/30' : 'text-slate-400 hover:bg-slate-800/80 hover:text-slate-100' }}">
                        <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('branch-prices.*') ? 'text-white' : 'text-slate-400 group-hover:text-indigo-400' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                        </svg>
                        <span>Harga Cabang</span>
                    </a>

                    <a href="{{ route('payment-methods.index') }}" 
                       class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition group {{ request()->routeIs('payment-methods.*') ? 'bg-indigo-600 text-white font-semibold shadow-lg shadow-indigo-600/30' : 'text-slate-400 hover:bg-slate-800/80 hover:text-slate-100' }}">
                        <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('payment-methods.*') ? 'text-white' : 'text-slate-400 group-hover:text-indigo-400' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" />
                        </svg>
                        <span>Metode Bayar</span>
                    </a>

                    <!-- Section: Operasional -->
                    <div class="px-3 pt-3 pb-1 text-[10px] font-bold uppercase tracking-wider text-slate-500">
                        Operasional Laundry
                    </div>

                    <a href="{{ route('orders.index') }}"
                       class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition group {{ request()->routeIs('orders.*') ? 'bg-indigo-600 text-white font-semibold shadow-lg shadow-indigo-600/30' : 'text-slate-400 hover:bg-slate-800/80 hover:text-slate-100' }}">
                        <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('orders.*') ? 'text-white' : 'text-slate-400 group-hover:text-indigo-400' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                        <span>Order &amp; POS</span>
                    </a>

                    <a href="{{ route('production.index') }}"
                       class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition group {{ request()->routeIs('production.*') ? 'bg-indigo-600 text-white font-semibold shadow-lg shadow-indigo-600/30' : 'text-slate-400 hover:bg-slate-800/80 hover:text-slate-100' }}">
                        <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('production.*') ? 'text-white' : 'text-slate-400 group-hover:text-indigo-400' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z" />
                        </svg>
                        <span>Antrean Produksi</span>
                    </a>

                    <a href="{{ route('cash-sessions.index') }}"
                       class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition group {{ request()->routeIs('cash-sessions.*') ? 'bg-indigo-600 text-white font-semibold shadow-lg shadow-indigo-600/30' : 'text-slate-400 hover:bg-slate-800/80 hover:text-slate-100' }}">
                        <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('cash-sessions.*') ? 'text-white' : 'text-slate-400 group-hover:text-indigo-400' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <span>Kas &amp; Kasir</span>
                    </a>

                    <a href="{{ route('complaints.index') }}"
                       class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition group {{ request()->routeIs('complaints.*') ? 'bg-indigo-600 text-white font-semibold shadow-lg shadow-indigo-600/30' : 'text-slate-400 hover:bg-slate-800/80 hover:text-slate-100' }}">
                        <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('complaints.*') ? 'text-white' : 'text-slate-400 group-hover:text-indigo-400' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                        </svg>
                        <span>Komplain</span>
                    </a>

                    @if (Auth::user()->isOwner() || Auth::user()->isAdminCabang())
                        <a href="{{ route('reports.index') }}"
                           class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition group {{ request()->routeIs('reports.*') ? 'bg-indigo-600 text-white font-semibold shadow-lg shadow-indigo-600/30' : 'text-slate-400 hover:bg-slate-800/80 hover:text-slate-100' }}">
                            <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('reports.*') ? 'text-white' : 'text-slate-400 group-hover:text-indigo-400' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                            </svg>
                            <span>Laporan &amp; Omzet</span>
                        </a>

                        <div class="px-3 pt-3 pb-1 text-[10px] font-bold uppercase tracking-wider text-slate-500">
                            Keamanan &amp; Audit
                        </div>

                        <a href="{{ route('audit-logs.index') }}"
                           class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition group {{ request()->routeIs('audit-logs.*') ? 'bg-indigo-600 text-white font-semibold shadow-lg shadow-indigo-600/30' : 'text-slate-400 hover:bg-slate-800/80 hover:text-slate-100' }}">
                            <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('audit-logs.*') ? 'text-white' : 'text-slate-400 group-hover:text-indigo-400' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                            </svg>
                            <span>Log Audit</span>
                        </a>

                        <a href="{{ route('users.index') }}"
                           class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition group {{ request()->routeIs('users.*') ? 'bg-indigo-600 text-white font-semibold shadow-lg shadow-indigo-600/30' : 'text-slate-400 hover:bg-slate-800/80 hover:text-slate-100' }}">
                            <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('users.*') ? 'text-white' : 'text-slate-400 group-hover:text-indigo-400' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                            </svg>
                            <span>Pengguna &amp; Akses</span>
                        </a>
                    @endif
                </nav>

                <!-- Footer User Info -->
                <div class="p-3 border-t border-slate-800/80 bg-[#070C18] text-xs">
                    <div class="flex items-center gap-3 p-2 rounded-xl bg-slate-800/40 border border-slate-700/40">
                        <div class="w-8 h-8 rounded-lg bg-gradient-to-tr from-indigo-500 to-purple-600 flex items-center justify-center text-white font-bold text-xs shrink-0 shadow-inner">
                            {{ substr(Auth::user()->name, 0, 1) }}
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="text-xs font-bold text-white truncate">{{ Auth::user()->name }}</div>
                            <div class="text-[10px] text-slate-400 truncate">{{ Auth::user()->email }}</div>
                        </div>
                    </div>
                </div>
            </aside>

            <!-- Main Workspace Area -->
            <div class="flex-1 flex flex-col min-w-0 overflow-hidden">
                <!-- Top Header Glassmorphic -->
                <header class="sticky top-0 z-30 h-16 bg-white/80 backdrop-blur-md border-b border-slate-200/80 flex items-center justify-between px-4 sm:px-6 lg:px-8 transition">
                    <!-- Mobile Hamburger -->
                    <div class="flex items-center gap-2 lg:hidden">
                        <button @click="sidebarOpen = true" class="p-2 -ml-2 rounded-xl text-slate-600 hover:text-slate-900 hover:bg-slate-100 transition focus:outline-none">
                            <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h7"/>
                            </svg>
                        </button>
                    </div>

                    <!-- Branch Switcher Component -->
                    <div class="flex items-center gap-3">
                        <div class="relative inline-flex items-center">
                            <form method="POST" action="{{ route('branch.switch') }}" class="flex items-center">
                                @csrf
                                <div class="relative group">
                                    <div class="flex items-center gap-2 px-3 py-1.5 rounded-xl bg-slate-100/80 hover:bg-slate-100 border border-slate-200/80 text-xs font-semibold text-slate-700 shadow-sm transition">
                                        <span class="flex h-2 w-2 relative">
                                            <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                                            <span class="relative inline-flex rounded-full h-2 w-2 bg-emerald-500"></span>
                                        </span>
                                        <span class="hidden sm:inline text-slate-400 uppercase text-[10px] tracking-wider">Cabang:</span>
                                        <select name="branch_id" onchange="this.form.submit()" 
                                                class="bg-transparent border-0 p-0 pr-6 text-xs font-bold text-slate-800 focus:ring-0 cursor-pointer">
                                            @foreach ($accessibleBranches ?? [] as $b)
                                                <option value="{{ $b->id }}" {{ (isset($activeBranch) && $activeBranch->id === $b->id) ? 'selected' : '' }}>
                                                    {{ $b->code }} — {{ $b->name }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                            </form>
                        </div>

                        <!-- Timezone & Clock Display -->
                        <div class="hidden md:flex items-center gap-1.5 px-3 py-1 rounded-xl bg-slate-50 border border-slate-200/60 text-[11px] font-medium text-slate-500">
                            <svg class="w-3.5 h-3.5 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                            <span>{{ now($activeBranch->timezone ?? 'Asia/Makassar')->format('H:i') }} WITA</span>
                        </div>
                    </div>

                    <!-- User Actions & Profile -->
                    <div class="flex items-center gap-3 sm:gap-4">
                        <div class="hidden sm:flex flex-col text-right">
                            <span class="text-xs font-bold text-slate-800 leading-tight">{{ Auth::user()->name }}</span>
                            <span class="text-[10px] font-medium text-indigo-600 capitalize">{{ Auth::user()->role?->name ?? 'User' }}</span>
                        </div>

                        <!-- Logout Action -->
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" 
                                    title="Keluar dari Aplikasi"
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-rose-600 bg-rose-50 hover:bg-rose-100 hover:text-rose-700 rounded-xl border border-rose-200/70 transition shadow-sm">
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                                </svg>
                                <span class="hidden sm:inline">Keluar</span>
                            </button>
                        </form>
                    </div>
                </header>

                <!-- Floating Flash Notification -->
                @if (session('status'))
                    <div class="mx-4 sm:mx-6 lg:mx-8 mt-4 p-4 bg-emerald-50/90 backdrop-blur-sm border border-emerald-200/80 text-emerald-900 rounded-2xl text-xs sm:text-sm flex items-center justify-between shadow-sm"
                         x-data="{ show: true }" x-show="show" x-transition>
                        <div class="flex items-center gap-2.5">
                            <div class="w-6 h-6 rounded-lg bg-emerald-100 flex items-center justify-center text-emerald-700 shrink-0">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                                </svg>
                            </div>
                            <span class="font-medium">{{ session('status') }}</span>
                        </div>
                        <button @click="show = false" class="text-emerald-600 hover:text-emerald-800 p-1 rounded-md text-xs">&times;</button>
                    </div>
                @endif

                @if (session('error'))
                    <div class="mx-4 sm:mx-6 lg:mx-8 mt-4 p-4 bg-rose-50/90 backdrop-blur-sm border border-rose-200/80 text-rose-900 rounded-2xl text-xs sm:text-sm flex items-center justify-between shadow-sm"
                         x-data="{ show: true }" x-show="show" x-transition>
                        <div class="flex items-center gap-2.5">
                            <div class="w-6 h-6 rounded-lg bg-rose-100 flex items-center justify-center text-rose-700 shrink-0">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                                </svg>
                            </div>
                            <span class="font-medium">{{ session('error') }}</span>
                        </div>
                        <button @click="show = false" class="text-rose-600 hover:text-rose-800 p-1 rounded-md text-xs">&times;</button>
                    </div>
                @endif

                <!-- Content Area -->
                <main class="flex-1 p-4 sm:p-6 lg:p-8 overflow-y-auto">
                    {{ $slot }}
                </main>
            </div>
        </div>
    </body>
</html>
