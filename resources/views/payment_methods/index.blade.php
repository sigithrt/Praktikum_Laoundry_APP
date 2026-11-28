<x-app-layout>
    <div class="space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-slate-800">Metode Pembayaran</h1>
                <p class="text-sm text-slate-500">Konfigurasi metode pembayaran kasir (Tunai, Transfer Bank, QRIS).</p>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Form Tambah Metode Bayar -->
            @if (Auth::user()->isOwner() || Auth::user()->isAdminCabang())
                <div class="bg-white p-6 rounded-xl border border-slate-200 shadow-sm h-fit">
                    <h2 class="text-base font-bold text-slate-800 mb-4 pb-2 border-b border-slate-100 flex items-center gap-2">
                        <span>➕</span> Tambah Metode Pembayaran
                    </h2>

                    <form method="POST" action="{{ route('payment-methods.store') }}" class="space-y-4">
                        @csrf

                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">Kode Unik *</label>
                            <input type="text" name="code" value="{{ old('code') }}" required placeholder="Contoh: CASH, TF-BCA, QRIS" class="w-full border-slate-300 rounded-lg text-sm uppercase focus:border-indigo-500 focus:ring-indigo-500 font-mono">
                            @error('code') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">Nama Tampilan *</label>
                            <input type="text" name="name" value="{{ old('name') }}" required placeholder="Contoh: Tunai / Cash, QRIS Statis" class="w-full border-slate-300 rounded-lg text-sm focus:border-indigo-500 focus:ring-indigo-500">
                            @error('name') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">Tipe Pembayaran *</label>
                            <select name="type" required class="w-full border-slate-300 rounded-lg text-sm focus:border-indigo-500 focus:ring-indigo-500">
                                <option value="cash" {{ old('type') === 'cash' ? 'selected' : '' }}>Tunai (Cash / Menambah Kas Fisik)</option>
                                <option value="transfer" {{ old('type') === 'transfer' ? 'selected' : '' }}>Transfer Bank (Non-Tunai)</option>
                                <option value="qris" {{ old('type') === 'qris' ? 'selected' : '' }}>QRIS (Non-Tunai)</option>
                            </select>
                            @error('type') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="inline-flex items-center gap-2 cursor-pointer">
                                <input type="checkbox" name="is_active" value="1" checked class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                                <span class="text-xs font-medium text-slate-700">Metode Aktif untuk Kasir</span>
                            </label>
                        </div>

                        <button type="submit" class="w-full py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg text-sm font-semibold shadow-sm transition">
                            Simpan Metode Bayar
                        </button>
                    </form>
                </div>
            @endif

            <!-- Daftar Metode Pembayaran -->
            <div class="{{ (Auth::user()->isOwner() || Auth::user()->isAdminCabang()) ? 'lg:col-span-2' : 'lg:col-span-3' }} bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="p-4 bg-slate-50 border-b border-slate-200">
                    <span class="text-xs font-bold uppercase tracking-wider text-slate-600">Daftar Metode Pembayaran</span>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-slate-50 border-b border-slate-200 text-slate-600 text-xs uppercase font-semibold">
                            <tr>
                                <th class="px-6 py-3.5">Kode</th>
                                <th class="px-6 py-3.5">Nama Metode</th>
                                <th class="px-6 py-3.5">Tipe Saluran</th>
                                <th class="px-6 py-3.5 text-center">Status</th>
                                @if (Auth::user()->isOwner() || Auth::user()->isAdminCabang())
                                    <th class="px-6 py-3.5 text-right">Aksi</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($methods as $m)
                                <tr class="hover:bg-slate-50/75 transition">
                                    <td class="px-6 py-4 font-mono font-bold text-xs text-slate-700">{{ $m->code }}</td>
                                    <td class="px-6 py-4 font-semibold text-slate-900">{{ $m->name }}</td>
                                    <td class="px-6 py-4">
                                        <span class="inline-block px-2.5 py-0.5 rounded-full text-xs font-medium
                                            {{ $m->type === 'cash' ? 'bg-emerald-100 text-emerald-800' : ($m->type === 'qris' ? 'bg-indigo-100 text-indigo-800' : 'bg-blue-100 text-blue-800') }}">
                                            {{ strtoupper($m->type) }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-center">
                                        <span class="inline-block px-2 py-0.5 rounded-full text-xs font-semibold {{ $m->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' }}">
                                            {{ $m->is_active ? 'Aktif' : 'Nonaktif' }}
                                        </span>
                                    </td>
                                    @if (Auth::user()->isOwner() || Auth::user()->isAdminCabang())
                                        <td class="px-6 py-4 text-right">
                                            <form method="POST" action="{{ route('payment-methods.toggle', $m) }}">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="text-xs font-semibold {{ $m->is_active ? 'text-rose-600 hover:text-rose-800' : 'text-emerald-600 hover:text-emerald-800' }}">
                                                    {{ $m->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                                </button>
                                            </form>
                                        </td>
                                    @endif
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-6 py-12 text-center text-slate-400">
                                        Belum ada metode pembayaran yang terdaftar.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
