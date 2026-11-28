<x-app-layout>
    <div class="max-w-2xl mx-auto space-y-6">
        <div class="flex items-center justify-between">
            <h1 class="text-2xl font-bold text-slate-800">Tambah Pelanggan Baru</h1>
            <a href="{{ route('customers.index') }}" class="text-sm text-slate-500 hover:text-slate-800">
                &larr; Kembali
            </a>
        </div>

        <div class="bg-white p-6 rounded-xl border border-slate-200 shadow-sm">
            <form method="POST" action="{{ route('customers.store') }}" class="space-y-4">
                @csrf

                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">Nama Lengkap *</label>
                    <input type="text" name="name" value="{{ old('name') }}" required class="w-full border-slate-300 rounded-lg text-sm focus:border-indigo-500 focus:ring-indigo-500" placeholder="Contoh: Budi Santoso">
                    @error('name') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">Nomor Telepon / WhatsApp *</label>
                    <input type="text" name="phone" value="{{ old('phone') }}" required class="w-full border-slate-300 rounded-lg text-sm focus:border-indigo-500 focus:ring-indigo-500" placeholder="Contoh: 081234567890">
                    @error('phone') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">Tipe Pelanggan *</label>
                    <select name="type" required class="w-full border-slate-300 rounded-lg text-sm focus:border-indigo-500 focus:ring-indigo-500">
                        <option value="umum" {{ old('type') === 'umum' ? 'selected' : '' }}>Umum (Reguler)</option>
                        <option value="member" {{ old('type') === 'member' ? 'selected' : '' }}>Member</option>
                        <option value="korporat" {{ old('type') === 'korporat' ? 'selected' : '' }}>Korporat / Hotel / Usaha</option>
                    </select>
                    @error('type') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">Alamat Lengkap</label>
                    <textarea name="address" rows="3" class="w-full border-slate-300 rounded-lg text-sm focus:border-indigo-500 focus:ring-indigo-500" placeholder="Alamat penjemputan / domisili...">{{ old('address') }}</textarea>
                    @error('address') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">Catatan Tambahan</label>
                    <textarea name="notes" rows="2" class="w-full border-slate-300 rounded-lg text-sm focus:border-indigo-500 focus:ring-indigo-500" placeholder="Preferensi wangi, alergi deterjen tertentu, dll.">{{ old('notes') }}</textarea>
                    @error('notes') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <div class="pt-4 border-t border-slate-100 flex justify-end gap-3">
                    <a href="{{ route('customers.index') }}" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg text-sm font-semibold transition">
                        Batal
                    </a>
                    <button type="submit" class="px-5 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg text-sm font-semibold shadow-sm transition">
                        Simpan Pelanggan
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
