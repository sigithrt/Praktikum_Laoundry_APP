<x-app-layout>
    <div class="space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Audit Log Aktivitas</h1>
                <p class="text-xs sm:text-sm text-slate-500 mt-0.5">
                    Rekaman perubahan harga, diskon, pembatalan, pembayaran, status penting, komplain, dan cetak ulang nota.
                </p>
            </div>
        </div>

        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs">
            <form method="GET" action="{{ route('audit-logs.index') }}" class="flex flex-col sm:flex-row gap-3">
                <input type="text" name="action" value="{{ $actionFilter }}" placeholder="Filter aksi (mis. payment, price, cancel, receipt)..."
                       class="flex-1 px-3.5 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs sm:text-sm focus:bg-white focus:border-indigo-500">
                @if (Auth::user()->isOwner())
                    <select name="scope" class="px-3.5 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs sm:text-sm">
                        <option value="branch" {{ request('scope') !== 'all' ? 'selected' : '' }}>Cabang Aktif ({{ $branch->code }})</option>
                        <option value="all" {{ request('scope') === 'all' ? 'selected' : '' }}>Semua Cabang</option>
                    </select>
                @endif
                <button type="submit" class="px-5 py-2 bg-slate-900 hover:bg-slate-800 text-white rounded-xl text-xs sm:text-sm font-bold">
                    Filter
                </button>
            </form>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 text-[11px] uppercase font-bold tracking-wider">
                        <tr>
                            <th class="px-5 py-3.5">Waktu</th>
                            <th class="px-5 py-3.5">Pengguna &amp; Cabang</th>
                            <th class="px-5 py-3.5">Aksi</th>
                            <th class="px-5 py-3.5">Subjek</th>
                            <th class="px-5 py-3.5">Detail Perubahan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($logs as $log)
                            <tr class="hover:bg-slate-50/70 align-top">
                                <td class="px-5 py-3.5 whitespace-nowrap font-mono text-slate-600">
                                    {{ $log->created_at?->format('d/m/Y H:i:s') }}
                                    <div class="text-[10px] text-slate-400">IP: {{ $log->ip_address ?? '-' }}</div>
                                </td>
                                <td class="px-5 py-3.5">
                                    <div class="font-bold text-slate-900">{{ $log->user?->name ?? 'System' }}</div>
                                    <div class="text-[11px] text-slate-400">{{ $log->branch?->code ?? 'GLOBAL' }}</div>
                                </td>
                                <td class="px-5 py-3.5">
                                    <span class="px-2.5 py-0.5 rounded-full font-mono font-bold text-[11px] bg-indigo-50 text-indigo-700 border border-indigo-200/70">
                                        {{ $log->action }}
                                    </span>
                                </td>
                                <td class="px-5 py-3.5 font-mono text-slate-600">
                                    {{ class_basename($log->subject_type) }} #{{ $log->subject_id }}
                                </td>
                                <td class="px-5 py-3.5 font-mono text-[11px] text-slate-600 max-w-md break-all">
                                    @if ($log->old_values)
                                        <div class="text-rose-700">Old: {{ json_encode($log->old_values) }}</div>
                                    @endif
                                    @if ($log->new_values)
                                        <div class="text-emerald-700">New: {{ json_encode($log->new_values) }}</div>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-6 py-10 text-center text-slate-400">Belum ada catatan audit.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($logs->hasPages())
                <div class="p-4 border-t border-slate-100">{{ $logs->links() }}</div>
            @endif
        </div>
    </div>
</x-app-layout>
