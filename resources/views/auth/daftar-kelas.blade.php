<x-guest-layout>
    <div class="mb-7 text-center">
        <h1 class="text-2xl font-bold tracking-tight text-[#1f3329]">Daftarkan kelas baru</h1>
        <p class="mt-2 text-sm leading-6 text-[#718078]">Buat ruang keuangan kelas dan akun bendahara Anda.</p>
    </div>

    @if ($errors->any())
        <div class="mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            <ul class="list-inside list-disc space-y-1">
                @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
            </ul>
        </div>
    @endif

    <form class="space-y-5" method="POST" action="{{ route('kelas.register.store') }}">
        @csrf

        <div class="space-y-2">
            <label for="nama_kelas" class="block text-sm font-semibold text-[#36483e]">Nama kelas / angkatan</label>
            <input id="nama_kelas" class="block w-full rounded-xl border border-[#dce6df] bg-white px-4 py-3 text-sm text-[#20372c] shadow-sm outline-none transition placeholder:text-[#9aa69f] focus:border-[#2e7d5b] focus:ring-2 focus:ring-[#2e7d5b]/15" type="text" name="nama_kelas" value="{{ old('nama_kelas') }}" required autofocus maxlength="100" placeholder="Contoh: XI IPA 1">
        </div>

        <div class="space-y-2">
            <label for="tahun_ajaran" class="block text-sm font-semibold text-[#36483e]">Tahun ajaran <span class="font-normal text-[#718078]">(opsional)</span></label>
            <input id="tahun_ajaran" class="block w-full rounded-xl border border-[#dce6df] bg-white px-4 py-3 text-sm text-[#20372c] shadow-sm outline-none transition placeholder:text-[#9aa69f] focus:border-[#2e7d5b] focus:ring-2 focus:ring-[#2e7d5b]/15" type="text" name="tahun_ajaran" value="{{ old('tahun_ajaran') }}" pattern="\d{4}/\d{4}" placeholder="2026/2027">
        </div>

        <div class="space-y-2">
            <label for="name" class="block text-sm font-semibold text-[#36483e]">Nama bendahara</label>
            <input id="name" class="block w-full rounded-xl border border-[#dce6df] bg-white px-4 py-3 text-sm text-[#20372c] shadow-sm outline-none transition placeholder:text-[#9aa69f] focus:border-[#2e7d5b] focus:ring-2 focus:ring-[#2e7d5b]/15" type="text" name="name" value="{{ old('name') }}" required autocomplete="name" placeholder="Nama lengkap">
        </div>

        <div class="space-y-2">
            <label for="email" class="block text-sm font-semibold text-[#36483e]">Email untuk login</label>
            <input id="email" class="block w-full rounded-xl border border-[#dce6df] bg-white px-4 py-3 text-sm text-[#20372c] shadow-sm outline-none transition placeholder:text-[#9aa69f] focus:border-[#2e7d5b] focus:ring-2 focus:ring-[#2e7d5b]/15" type="email" name="email" value="{{ old('email') }}" required autocomplete="username" placeholder="nama@email.com">
        </div>

        <div class="space-y-2">
            <label for="password" class="block text-sm font-semibold text-[#36483e]">Buat password</label>
            <div class="relative">
                <input id="password" data-password-input class="block w-full rounded-xl border border-[#dce6df] bg-white px-4 py-3 pr-12 text-sm text-[#20372c] shadow-sm outline-none transition placeholder:text-[#9aa69f] focus:border-[#2e7d5b] focus:ring-2 focus:ring-[#2e7d5b]/15" type="password" name="password" required autocomplete="new-password" placeholder="Buat password">
                <button class="absolute inset-y-0 right-0 inline-flex w-12 items-center justify-center rounded-r-xl text-[#718078] transition hover:text-[#236146] focus:outline-none focus:ring-2 focus:ring-inset focus:ring-[#2e7d5b]" type="button" data-password-toggle data-show-label="Tampilkan password" data-hide-label="Sembunyikan password" aria-label="Tampilkan password" aria-pressed="false">
                    <svg data-eye-open class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M2.5 12s3.4-6 9.5-6 9.5 6 9.5 6-3.4 6-9.5 6-9.5-6-9.5-6Z"/><circle cx="12" cy="12" r="2.5"/></svg>
                    <svg data-eye-closed class="hidden h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="m3 3 18 18M10.6 6.2A10.7 10.7 0 0 1 12 6c6.1 0 9.5 6 9.5 6a16 16 0 0 1-3.1 3.8M6.2 6.3C3.8 7.8 2.5 12 2.5 12s3.4 6 9.5 6c1 0 2-.2 2.9-.5"/><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/></svg>
                </button>
            </div>
        </div>

        <div class="space-y-2">
            <label for="password_confirmation" class="block text-sm font-semibold text-[#36483e]">Ulangi password</label>
            <div class="relative">
                <input id="password_confirmation" data-password-input class="block w-full rounded-xl border border-[#dce6df] bg-white px-4 py-3 pr-12 text-sm text-[#20372c] shadow-sm outline-none transition placeholder:text-[#9aa69f] focus:border-[#2e7d5b] focus:ring-2 focus:ring-[#2e7d5b]/15" type="password" name="password_confirmation" required autocomplete="new-password" placeholder="Ulangi password">
                <button class="absolute inset-y-0 right-0 inline-flex w-12 items-center justify-center rounded-r-xl text-[#718078] transition hover:text-[#236146] focus:outline-none focus:ring-2 focus:ring-inset focus:ring-[#2e7d5b]" type="button" data-password-toggle data-show-label="Tampilkan password" data-hide-label="Sembunyikan password" aria-label="Tampilkan password" aria-pressed="false">
                    <svg data-eye-open class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M2.5 12s3.4-6 9.5-6 9.5 6 9.5 6-3.4 6-9.5 6-9.5-6-9.5-6Z"/><circle cx="12" cy="12" r="2.5"/></svg>
                    <svg data-eye-closed class="hidden h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="m3 3 18 18M10.6 6.2A10.7 10.7 0 0 1 12 6c6.1 0 9.5 6 9.5 6a16 16 0 0 1-3.1 3.8M6.2 6.3C3.8 7.8 2.5 12 2.5 12s3.4 6 9.5 6c1 0 2-.2 2.9-.5"/><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/></svg>
                </button>
            </div>
        </div>

        <button class="w-full rounded-xl bg-[#2e7d5b] px-4 py-3.5 text-sm font-bold text-white shadow-sm transition hover:bg-[#236146] focus:outline-none focus:ring-2 focus:ring-[#2e7d5b] focus:ring-offset-2 active:scale-[.99]" type="submit">Buat kelas dan akun bendahara</button>
    </form>

    <p class="mt-5 text-center text-sm text-[#718078]">Sudah memiliki akun? <a class="font-semibold text-[#2e7d5b] hover:text-[#236146]" href="{{ route('login') }}">Masuk</a></p>
</x-guest-layout>
