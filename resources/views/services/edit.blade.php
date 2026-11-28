<x-app-layout>
    <div class="max-w-3xl mx-auto space-y-6">
        <div class="flex items-center justify-between">
            <h1 class="text-2xl font-bold text-slate-800">Edit Layanan Laundry</h1>
            <a href="{{ route('services.index') }}" class="text-sm text-slate-500 hover:text-slate-800">
                &larr; Kembali
            </a>
        </div>

        <div class="bg-white p-6 rounded-xl border border-slate-200 shadow-sm">
            <form method="POST" action="{{ route('services.update', $service) }}" class="space-y-5">
                @csrf
                @method('PUT')

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">Kategori Layanan *</label>
                        <select name="category_id" required class="w-full border-slate-300 rounded-lg text-sm focus:border-indigo-500 focus:ring-indigo-500">
                            @foreach ($categories as $cat)
                                <option value="{{ $cat->id }}" {{ old('category_id', $service->category_id) == $cat->id ? 'selected' : '' }}>
                                    {{ $cat->name }}
                                </option>
                            @endforeach
                        </select>
                        @error('category_id') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">Kode Layanan (Unik) *</label>
                        <input type="text" name="code" value="{{ old('code', $service->code) }}" required class="w-full border-slate-300 rounded-lg text-sm uppercase focus:border-indigo-500 focus:ring-indigo-500 font-mono">
                        @error('code') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">Nama Layanan *</label>
                    <input type="text" name="name" value="{{ old('name', $service->name) }}" required class="w-full border-slate-300 rounded-lg text-sm focus:border-indigo-500 focus:ring-indigo-500">
                    @error('name') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">Satuan Hitung *</label>
                        <input type="text" name="unit" value="{{ old('unit', $service->unit) }}" required class="w-full border-slate-300 rounded-lg text-sm focus:border-indigo-500 focus:ring-indigo-500">
                        @error('unit') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">Harga Dasar Pusat (Rp) *</label>
                        <input type="number" name="base_price" value="{{ old('base_price', $service->base_price) }}" min="0" step="100" required class="w-full border-slate-300 rounded-lg text-sm focus:border-indigo-500 focus:ring-indigo-500 font-mono">
                        @error('base_price') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">Minimal Kuantitas *</label>
                        <input type="number" name="minimum_quantity" value="{{ old('minimum_quantity', $service->minimum_quantity) }}" min="0.1" step="0.1" required class="w-full border-slate-300 rounded-lg text-sm focus:border-indigo-500 focus:ring-indigo-500 font-mono">
                        @error('minimum_quantity') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">Kelipatan Kuantitas *</label>
                        <input type="number" name="quantity_step" value="{{ old('quantity_step', $service->quantity_step) }}" min="0.1" step="0.1" required class="w-full border-slate-300 rounded-lg text-sm focus:border-indigo-500 focus:ring-indigo-500 font-mono">
                        @error('quantity_step') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">Estimasi Pengerjaan (Jam) *</label>
                        <input type="number" name="estimated_hours" value="{{ old('estimated_hours', $service->estimated_hours) }}" min="1" required class="w-full border-slate-300 rounded-lg text-sm focus:border-indigo-500 focus:ring-indigo-500 font-mono">
                        @error('estimated_hours') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div>
                    <label class="inline-flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="is_active" value="1" {{ old('is_active', $service->is_active) ? 'checked' : '' }} class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                        <span class="text-sm font-medium text-slate-700">Layanan Aktif dan Dapat Dipilih Kasir</span>
                    </label>
                </div>

                <div class="pt-4 border-t border-slate-100 flex justify-end gap-3">
                    <a href="{{ route('services.index') }}" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg text-sm font-semibold transition">
                        Batal
                    </a>
                    <button type="submit" class="px-5 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg text-sm font-semibold shadow-sm transition">
                        Perbarui Layanan
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
