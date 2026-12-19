<x-app-layout>
    <div class="max-w-2xl mx-auto space-y-6">
        <div class="flex items-center justify-between">
            <h1 class="text-2xl font-bold text-slate-800">Edit Pengguna: {{ $user->name }}</h1>
            <a href="{{ route('users.index') }}" class="text-sm text-slate-500 hover:text-slate-800">&larr; Kembali</a>
        </div>

        <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm">
            <form method="POST" action="{{ route('users.update', $user) }}" class="space-y-4">
                @csrf
                @method('PUT')
                <div>
                    <label class="block text-xs font-semibold uppercase text-slate-700 mb-1">Nama Lengkap *</label>
                    <input type="text" name="name" value="{{ old('name', $user->name) }}" required class="w-full border-slate-300 rounded-xl text-sm">
                    @error('name') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-semibold uppercase text-slate-700 mb-1">Email Login *</label>
                    <input type="email" name="email" value="{{ old('email', $user->email) }}" required class="w-full border-slate-300 rounded-xl text-sm">
                    @error('email') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold uppercase text-slate-700 mb-1">Password Baru (Opsional)</label>
                        <input type="password" name="password" class="w-full border-slate-300 rounded-xl text-sm" placeholder="Kosongkan jika tetap">
                        @error('password') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase text-slate-700 mb-1">Konfirmasi Password</label>
                        <input type="password" name="password_confirmation" class="w-full border-slate-300 rounded-xl text-sm">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold uppercase text-slate-700 mb-1">Role *</label>
                    <select name="role_id" required class="w-full border-slate-300 rounded-xl text-sm">
                        @foreach ($roles as $r)
                            <option value="{{ $r->id }}" {{ (string) old('role_id', $user->role_id) === (string) $r->id ? 'selected' : '' }}>
                                {{ strtoupper($r->name) }} — {{ $r->description }}
                            </option>
                        @endforeach
                    </select>
                    @error('role_id') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>

                @php
                    $userBranchIds = old('branch_ids', $user->branches->pluck('id')->all());
                @endphp
                <div>
                    <label class="block text-xs font-semibold uppercase text-slate-700 mb-1">Akses Cabang *</label>
                    <div class="space-y-2 p-3 rounded-xl bg-slate-50 border border-slate-200">
                        @foreach ($branches as $b)
                            <label class="flex items-center gap-2 text-xs sm:text-sm text-slate-700">
                                <input type="checkbox" name="branch_ids[]" value="{{ $b->id }}"
                                       {{ in_array($b->id, (array) $userBranchIds) ? 'checked' : '' }}
                                       class="rounded border-slate-300 text-indigo-600">
                                <span>{{ $b->code }} — {{ $b->name }}</span>
                            </label>
                        @endforeach
                    </div>
                    @error('branch_ids') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="inline-flex items-center gap-2 text-xs sm:text-sm font-semibold text-slate-700">
                        <input type="hidden" name="is_active" value="0">
                        <input type="checkbox" name="is_active" value="1" {{ old('is_active', $user->is_active ? '1' : '0') == '1' ? 'checked' : '' }} class="rounded border-slate-300 text-indigo-600">
                        <span>Akun Aktif (dapat login)</span>
                    </label>
                </div>

                <div class="pt-4 border-t border-slate-100 flex justify-end gap-3">
                    <a href="{{ route('users.index') }}" class="px-4 py-2 bg-slate-100 rounded-xl text-sm font-semibold text-slate-700">Batal</a>
                    <button type="submit" class="px-5 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-sm font-semibold">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
