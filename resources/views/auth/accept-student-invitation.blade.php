<x-guest-layout>
    <div class="mb-6 text-center">
        <h1 class="text-2xl font-bold tracking-tight text-[#1f3329]">Aktifkan akun mahasiswa</h1>
        <p class="mt-2 text-sm leading-6 text-[#718078]">Lengkapi detail akun untuk melihat tabungan dan pembayaran kelas.</p>
    </div>

    <div class="mb-6 space-y-4 rounded-2xl border border-[#e1ebe4] bg-[#f8fbf9] p-4">
        <div>
            <label for="invited_student_name" class="mb-2 block text-xs font-semibold uppercase tracking-wide text-[#718078]">Nama mahasiswa</label>
            <input id="invited_student_name" class="block w-full cursor-not-allowed rounded-xl border border-[#dce6df] bg-[#f0f5f1] px-3.5 py-3 text-sm font-semibold text-[#405247]" type="text" value="{{ $invitation->siswa->nama_siswa }}" readonly aria-readonly="true">
        </div>
        <div class="grid grid-cols-2 gap-3">
            <div>
                <label for="invited_student_nis" class="mb-2 block text-xs font-semibold uppercase tracking-wide text-[#718078]">NIS</label>
                <input id="invited_student_nis" class="block w-full cursor-not-allowed rounded-xl border border-[#dce6df] bg-[#f0f5f1] px-3.5 py-3 text-sm font-semibold text-[#405247]" type="text" value="{{ $invitation->siswa->nis }}" readonly aria-readonly="true">
            </div>
            <div>
                <label for="invited_student_class" class="mb-2 block text-xs font-semibold uppercase tracking-wide text-[#718078]">Kelas</label>
                <input id="invited_student_class" class="block w-full cursor-not-allowed rounded-xl border border-[#dce6df] bg-[#f0f5f1] px-3.5 py-3 text-sm font-semibold text-[#405247]" type="text" value="{{ $invitation->siswa->kelas->nama_kelas ?? '—' }}" readonly aria-readonly="true">
            </div>
        </div>
        <p class="text-xs leading-5 text-[#718078]">Data nama dan NIS terhubung ke undangan dari bendahara dan tidak dapat diubah di sini.</p>
    </div>

    <form class="space-y-5" method="POST" action="{{ route('student-invitation.accept', $token) }}">
        @csrf

        <div class="space-y-2">
            <label for="email" class="block text-sm font-semibold text-[#36483e]">Email untuk login</label>
            <input id="email" class="block w-full rounded-xl border border-[#dce6df] bg-white px-4 py-3 text-sm text-[#20372c] shadow-sm outline-none transition placeholder:text-[#9aa69f] focus:border-[#2e7d5b] focus:ring-2 focus:ring-[#2e7d5b]/15" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="email" placeholder="nama@email.com">
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div class="space-y-2">
            <label for="no_hp_siswa" class="block text-sm font-semibold text-[#36483e]">Nomor HP <span class="font-normal text-[#89978f]">(opsional)</span></label>
            <input id="no_hp_siswa" class="block w-full rounded-xl border border-[#dce6df] bg-white px-4 py-3 text-sm text-[#20372c] shadow-sm outline-none transition placeholder:text-[#9aa69f] focus:border-[#2e7d5b] focus:ring-2 focus:ring-[#2e7d5b]/15" type="tel" name="no_hp_siswa" value="{{ old('no_hp_siswa', $invitation->siswa->no_hp_siswa) }}" autocomplete="tel" placeholder="08xxxxxxxxxx">
            <x-input-error :messages="$errors->get('no_hp_siswa')" class="mt-2" />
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
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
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
            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
        </div>

        <p class="text-xs leading-5 text-[#718078]">Tautan berlaku 24 jam. Setelah akun dibuat, Anda otomatis masuk dan hanya dapat melihat data milik Anda.</p>

        <button class="w-full rounded-xl bg-[#2e7d5b] px-4 py-3.5 text-sm font-bold text-white shadow-sm transition hover:bg-[#236146] focus:outline-none focus:ring-2 focus:ring-[#2e7d5b] focus:ring-offset-2 active:scale-[.99]" type="submit">Aktifkan akun</button>
    </form>
</x-guest-layout>
