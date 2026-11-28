<x-app-layout>
    <div class="space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-slate-800">Data Pelanggan</h1>
                <p class="text-sm text-slate-500">Kelola master pelanggan lintas cabang (pencarian cepat nomor HP).</p>
            </div>
            <a href="{{ route('customers.create') }}" class="inline-flex items-center gap-2 px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg text-sm font-semibold shadow-sm transition">
                <span>➕</span> Tambah Pelanggan
            </a>
        </div>

        <!-- Filter & Search Box -->
        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
            <form method="GET" action="{{ route('customers.index') }}" class="flex flex-col sm:flex-row gap-3">
                <div class="relative flex-1">
                    <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-slate-400">🔍</span>
                    <input type="text" name="q" value="{{ $search ?? '' }}" placeholder="Cari nama atau nomor WhatsApp/HP..." class="w-full pl-9 pr-4 py-2 border border-slate-300 rounded-lg text-sm focus:border-indigo-500 focus:ring-indigo-500">
                </div>
                <button type="submit" class="px-4 py-2 bg-slate-800 hover:bg-slate-900 text-white rounded-lg text-sm font-medium transition">
                    Cari
                </button>
                @if ($search)
                    <a href="{{ route('customers.index') }}" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg text-sm font-medium transition text-center">
                        Reset
                    </a>
                @endif
            </form>
        </div>

        <!-- Tabel Pelanggan -->
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-600 text-xs uppercase font-semibold">
                        <tr>
                            <th class="px-6 py-3.5">Nama Pelanggan</th>
                            <th class="px-6 py-3.5">No. Telepon / WA</th>
                            <th class="px-6 py-3.5">Tipe</th>
                            <th class="px-6 py-3.5">Alamat</th>
                            <th class="px-6 py-3.5">Catatan</th>
                            <th class="px-6 py-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($customers as $c)
                            <tr class="hover:bg-slate-50/75 transition">
                                <td class="px-6 py-4 font-semibold text-slate-900">{{ $c->name }}</td>
                                <td class="px-6 py-4 font-mono text-slate-700">{{ $c->phone }}</td>
                                <td class="px-6 py-4">
                                    <span class="inline-block px-2.5 py-0.5 rounded-full text-xs font-semibold
                                        {{ $c->type === 'member' ? 'bg-amber-100 text-amber-800' : ($c->type === 'korporat' ? 'bg-purple-100 text-purple-800' : 'bg-slate-100 text-slate-700') }}">
                                        {{ ucfirst($c->type) }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-slate-600 max-w-xs truncate">{{ $c->address ?? '-' }}</td>
                                <td class="px-6 py-4 text-slate-500 text-xs max-w-xs truncate">{{ $c->notes ?? '-' }}</td>
                                <td class="px-6 py-4 text-right">
                                    <a href="{{ route('customers.edit', $c) }}" class="text-indigo-600 hover:text-indigo-900 font-semibold text-xs">
                                        Edit
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-6 py-12 text-center text-slate-400">
                                    Tidak ada data pelanggan yang ditemukan.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($customers->hasPages())
                <div class="p-4 border-t border-slate-100">
                    {{ $customers->links() }}
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
