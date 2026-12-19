<x-app-layout>
    @php
        $badgeStyles = [
            'open'          => 'bg-rose-50 text-rose-700 border-rose-200',
            'investigating' => 'bg-amber-50 text-amber-700 border-amber-200',
            'resolved'      => 'bg-emerald-50 text-emerald-700 border-emerald-200',
            'rejected'      => 'bg-slate-100 text-slate-600 border-slate-200',
        ];
        $canHandle = Auth::user()->can('orders.create');
    @endphp

    <div class="space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Komplain Pelanggan</h1>
                <p class="text-xs sm:text-sm text-slate-500 mt-0.5">
                    Cabang aktif: <strong class="text-indigo-600">{{ $branch->name }} ({{ $branch->code }})</strong>.
                    Bukti foto disimpan aman di <em>private storage</em>.
                </p>
            </div>
        </div>

        <!-- Status Tabs -->
        <div class="flex items-center gap-2 overflow-x-auto pb-1">
            <a href="{{ route('complaints.index') }}"
               class="px-4 py-2 rounded-xl text-xs font-bold whitespace-nowrap {{ $status === 'all' ? 'bg-indigo-600 text-white shadow-sm' : 'bg-white text-slate-600 border border-slate-200' }}">
                Semua
            </a>
            @foreach ($statusLabels as $key => $label)
                <a href="{{ route('complaints.index', ['status' => $key]) }}"
                   class="px-4 py-2 rounded-xl text-xs font-bold whitespace-nowrap {{ $status === $key ? 'bg-indigo-600 text-white shadow-sm' : 'bg-white text-slate-600 border border-slate-200' }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            @if ($canHandle)
                <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-sm space-y-4">
                    <h2 class="text-sm font-bold uppercase tracking-wider text-slate-700">Catat Komplain Baru</h2>
                    <form method="POST" action="{{ route('complaints.store') }}" enctype="multipart/form-data" class="space-y-3">
                        @csrf
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1">Order Terkait *</label>
                            <select name="order_id" required class="w-full px-3 py-2 bg-white border border-slate-300 rounded-xl text-xs sm:text-sm">
                                <option value="">-- Pilih Order --</option>
                                @foreach ($orders as $ord)
                                    <option value="{{ $ord->id }}" {{ (string) old('order_id') === (string) $ord->id ? 'selected' : '' }}>
                                        {{ $ord->order_number }} — {{ $ord->customer?->name ?? '-' }}
                                    </option>
                                @endforeach
                            </select>
                            @error('order_id') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1">Deskripsi Keluhan *</label>
                            <textarea name="description" rows="3" required placeholder="Jelaskan keluhan pelanggan (mis. pakaian tertukar, noda belum hilang)..."
                                      class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs sm:text-sm focus:bg-white focus:border-indigo-500">{{ old('description') }}</textarea>
                            @error('description') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1">Foto Bukti (Opsional, JPG/PNG/WEBP maks 2MB)</label>
                            <input type="file" name="photo" accept=".jpg,.jpeg,.png,.webp"
                                   class="w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:bg-indigo-50 file:text-indigo-700 file:font-bold">
                            @error('photo') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                        </div>

                        <button type="submit"
                                class="w-full py-2.5 px-4 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-xs sm:text-sm font-bold shadow-sm transition">
                            Simpan Komplain
                        </button>
                    </form>
                </div>
            @endif

            <div class="{{ $canHandle ? 'lg:col-span-2' : 'lg:col-span-3' }} space-y-4">
                @forelse ($complaints as $comp)
                    <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <a href="{{ route('orders.show', $comp->order) }}" class="font-mono font-extrabold text-indigo-600 hover:underline text-xs sm:text-sm">
                                    {{ $comp->order?->order_number }}
                                </a>
                                <span class="text-xs text-slate-500 ml-2">{{ $comp->order?->customer?->name ?? '-' }}</span>
                            </div>
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold border {{ $badgeStyles[$comp->status] ?? 'bg-slate-100' }}">
                                {{ $comp->statusLabel() }}
                            </span>
                        </div>

                        <p class="text-xs sm:text-sm text-slate-700 leading-relaxed">{{ $comp->description }}</p>

                        @if ($comp->photo_path)
                            <div>
                                <a href="{{ route('complaints.photo', $comp) }}" target="_blank"
                                   class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-xs font-bold text-slate-700">
                                    Lihat Foto Bukti (Private)
                                </a>
                            </div>
                        @endif

                        @if ($comp->resolution)
                            <div class="p-3 rounded-xl bg-emerald-50 border border-emerald-200/70 text-xs text-emerald-900">
                                <strong>Resolusi:</strong> {{ $comp->resolution }}
                            </div>
                        @endif

                        @if ($canHandle)
                            <form method="POST" action="{{ route('complaints.update', $comp) }}" class="pt-3 border-t border-slate-100 grid grid-cols-1 sm:grid-cols-12 gap-2 items-center">
                                @csrf
                                @method('PATCH')
                                <div class="sm:col-span-3">
                                    <select name="status" class="w-full px-2.5 py-1.5 bg-white border border-slate-300 rounded-lg text-xs">
                                        @foreach ($statusLabels as $key => $label)
                                            <option value="{{ $key }}" {{ $comp->status === $key ? 'selected' : '' }}>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="sm:col-span-7">
                                    <input type="text" name="resolution" value="{{ $comp->resolution }}" placeholder="Tindak lanjut / solusi..."
                                           class="w-full px-2.5 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-xs">
                                </div>
                                <div class="sm:col-span-2">
                                    <button type="submit" class="w-full px-3 py-1.5 bg-slate-900 hover:bg-slate-800 text-white rounded-lg text-xs font-bold">
                                        Update
                                    </button>
                                </div>
                            </form>
                        @endif
                    </div>
                @empty
                    <div class="bg-white p-10 rounded-2xl border border-slate-200/80 text-center text-xs text-slate-400">
                        Belum ada komplain tercatat pada cabang {{ $branch->name }}.
                    </div>
                @endforelse

                @if ($complaints->hasPages())
                    <div>{{ $complaints->links() }}</div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
