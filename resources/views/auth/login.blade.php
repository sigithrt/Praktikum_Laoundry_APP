<x-guest-layout>
    <!-- Session Status -->
    <x-auth-session-status class="mb-4" :status="session('status')" />

    <div class="mb-6 text-center" x-data="{
        fillCredentials(email) {
            document.getElementById('email').value = email;
            document.getElementById('password').value = 'password';
        }
    }">
        <h2 class="text-xl font-extrabold text-slate-900 tracking-tight">Masuk ke Sistem</h2>
        <p class="text-xs text-slate-500 mt-1">Gunakan akun terdaftar atau klik salah satu akun demo di bawah.</p>

        <!-- Demo Accounts Quick Click Pills -->
        <div class="mt-4 p-3 bg-slate-50 rounded-2xl border border-slate-200/80 text-left">
            <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-2 flex items-center gap-1.5">
                <span>🔑</span> Pilih Cepat Akun Demo (Password: password)
            </div>
            <div class="grid grid-cols-2 gap-1.5 text-xs font-semibold">
                <button type="button" @click="fillCredentials('owner@laundry.test')" class="px-2.5 py-1.5 rounded-xl bg-white hover:bg-indigo-50 border border-slate-200 hover:border-indigo-300 text-slate-700 text-left transition flex flex-col shadow-xs">
                    <span class="text-indigo-600 font-bold">Owner Laundry</span>
                    <span class="text-[10px] text-slate-400">Semua Cabang</span>
                </button>
                <button type="button" @click="fillCredentials('kasir.bpn@laundry.test')" class="px-2.5 py-1.5 rounded-xl bg-white hover:bg-indigo-50 border border-slate-200 hover:border-indigo-300 text-slate-700 text-left transition flex flex-col shadow-xs">
                    <span class="text-slate-800 font-bold">Kasir Balikpapan</span>
                    <span class="text-[10px] text-slate-400">Cabang BPN</span>
                </button>
                <button type="button" @click="fillCredentials('kasir.smd@laundry.test')" class="px-2.5 py-1.5 rounded-xl bg-white hover:bg-indigo-50 border border-slate-200 hover:border-indigo-300 text-slate-700 text-left transition flex flex-col shadow-xs">
                    <span class="text-slate-800 font-bold">Kasir Samarinda</span>
                    <span class="text-[10px] text-slate-400">Cabang SMD</span>
                </button>
                <button type="button" @click="fillCredentials('admin.bjm@laundry.test')" class="px-2.5 py-1.5 rounded-xl bg-white hover:bg-indigo-50 border border-slate-200 hover:border-indigo-300 text-slate-700 text-left transition flex flex-col shadow-xs">
                    <span class="text-slate-800 font-bold">Admin Banjarmasin</span>
                    <span class="text-[10px] text-slate-400">Cabang BJM</span>
                </button>
            </div>
        </div>
    </div>

    <form method="POST" action="{{ route('login') }}" class="space-y-4">
        @csrf

        <!-- Email Address -->
        <div>
            <label for="email" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">
                Alamat Email
            </label>
            <div class="relative">
                <input id="email" 
                       type="email" 
                       name="email" 
                       value="{{ old('email', 'owner@laundry.test') }}" 
                       required 
                       autofocus 
                       autocomplete="username" 
                       placeholder="nama@laundry.test"
                       class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 transition">
            </div>
            <x-input-error :messages="$errors->get('email')" class="mt-1.5 text-xs text-rose-600 font-medium" />
        </div>

        <!-- Password -->
        <div>
            <label for="password" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">
                Kata Sandi
            </label>
            <div class="relative">
                <input id="password" 
                       type="password" 
                       name="password" 
                       value="password"
                       required 
                       autocomplete="current-password" 
                       placeholder="••••••••"
                       class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 transition">
            </div>
            <x-input-error :messages="$errors->get('password')" class="mt-1.5 text-xs text-rose-600 font-medium" />
        </div>

        <!-- Remember Me & Forgot Password -->
        <div class="flex items-center justify-between text-xs pt-1">
            <label for="remember_me" class="inline-flex items-center cursor-pointer select-none">
                <input id="remember_me" type="checkbox" class="rounded-md border-slate-300 text-indigo-600 shadow-sm focus:ring-indigo-500" name="remember">
                <span class="ms-2 text-slate-600 font-medium">Ingat Saya</span>
            </label>

            @if (Route::has('password.request'))
                <a class="text-indigo-600 hover:text-indigo-800 font-semibold" href="{{ route('password.request') }}">
                    Lupa Password?
                </a>
            @endif
        </div>

        <!-- Submit Button -->
        <div class="pt-2">
            <button type="submit" 
                    class="w-full py-3 px-4 bg-gradient-to-r from-indigo-600 to-indigo-700 hover:from-indigo-700 hover:to-indigo-800 text-white font-bold text-sm rounded-xl shadow-lg shadow-indigo-600/30 transition transform active:scale-[0.99]">
                Masuk ke Dashboard &rarr;
            </button>
        </div>
    </form>
</x-guest-layout>
