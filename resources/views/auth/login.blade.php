<x-guest-layout>
    <div class="mb-7 text-center">
        <h1 class="text-2xl font-bold tracking-tight text-[#1f3329]">Masuk ke akun Anda</h1>
        <p class="mt-2 text-sm leading-6 text-[#718078]">Kelola kas, tabungan, dan pembayaran kelas dengan mudah.</p>
    </div>

    <x-auth-session-status class="mb-5" :status="session('status')" />

    <form class="space-y-5" method="POST" action="{{ route('login') }}">
        @csrf

        <div class="space-y-2">
            <label for="email" class="block text-sm font-semibold text-[#36483e]">{{ __('Email') }}</label>
            <input id="email" class="block w-full rounded-xl border border-[#dce6df] bg-white px-4 py-3 text-sm text-[#20372c] shadow-sm outline-none transition placeholder:text-[#9aa69f] focus:border-[#2e7d5b] focus:ring-2 focus:ring-[#2e7d5b]/15" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username" placeholder="nama@email.com">
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div class="space-y-2">
            <label for="password" class="block text-sm font-semibold text-[#36483e]">{{ __('Password') }}</label>
            <div class="relative">
                <input id="password" data-password-input class="block w-full rounded-xl border border-[#dce6df] bg-white px-4 py-3 pr-12 text-sm text-[#20372c] shadow-sm outline-none transition placeholder:text-[#9aa69f] focus:border-[#2e7d5b] focus:ring-2 focus:ring-[#2e7d5b]/15" type="password" name="password" required autocomplete="current-password" placeholder="Masukkan password">
                <button class="absolute inset-y-0 right-0 inline-flex w-12 items-center justify-center rounded-r-xl text-[#718078] transition hover:text-[#236146] focus:outline-none focus:ring-2 focus:ring-inset focus:ring-[#2e7d5b]" type="button" data-password-toggle data-show-label="Tampilkan password" data-hide-label="Sembunyikan password" aria-label="Tampilkan password" aria-pressed="false">
                    <svg data-eye-open class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M2.5 12s3.4-6 9.5-6 9.5 6 9.5 6-3.4 6-9.5 6-9.5-6-9.5-6Z"/><circle cx="12" cy="12" r="2.5"/></svg>
                    <svg data-eye-closed class="hidden h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="m3 3 18 18M10.6 6.2A10.7 10.7 0 0 1 12 6c6.1 0 9.5 6 9.5 6a16 16 0 0 1-3.1 3.8M6.2 6.3C3.8 7.8 2.5 12 2.5 12s3.4 6 9.5 6c1 0 2-.2 2.9-.5"/><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/></svg>
                </button>
            </div>
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <div class="flex items-center justify-between gap-3">
            <label for="remember_me" class="inline-flex items-center gap-2 text-sm text-[#66766d]">
                <input id="remember_me" type="checkbox" class="h-4 w-4 rounded border-[#cbd8cf] text-[#2e7d5b] shadow-sm focus:ring-[#2e7d5b]" name="remember">
                <span>{{ __('Remember me') }}</span>
            </label>

            @if (Route::has('password.request'))
                <a class="text-sm font-semibold text-[#2e7d5b] transition hover:text-[#236146] focus:outline-none focus:ring-2 focus:ring-[#2e7d5b]" href="{{ route('password.request') }}">
                    {{ __('Forgot your password?') }}
                </a>
            @endif
        </div>

        <button class="w-full rounded-xl bg-[#2e7d5b] px-4 py-3.5 text-sm font-bold text-white shadow-sm transition hover:bg-[#236146] focus:outline-none focus:ring-2 focus:ring-[#2e7d5b] focus:ring-offset-2 active:scale-[.99]" type="submit">
            {{ __('Log in') }}
        </button>
    </form>
    <p class="mt-5 text-center text-sm leading-6 text-[#718078]">Belum punya akun mahasiswa? Minta tautan undangan kepada bendahara kelas.</p>
    <p class="mt-3 text-center text-sm text-[#718078]">Bendahara baru? <a class="font-semibold text-[#2e7d5b] hover:text-[#236146]" href="{{ route('kelas.register') }}">Daftarkan kelas baru</a></p>
</x-guest-layout>
