<x-guest-layout>
    <div class="mb-6 text-center">
        <h1 class="text-2xl font-bold tracking-tight text-[#1f3329]">Aktifkan akun bendahara</h1>
        <p class="mt-2 text-sm leading-6 text-[#718078]">Buat akun untuk membantu mengelola keuangan kelas.</p>
    </div>

    @if ($errors->any())
        <div class="mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            <ul class="list-inside list-disc space-y-1">
                @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
            </ul>
        </div>
    @endif

    <div class="mb-6 space-y-3 rounded-2xl border border-[#e1ebe4] bg-[#f8fbf9] p-4 text-sm">
        <p><strong>Nama:</strong> {{ $invitation->name }}</p>
        <p><strong>Email:</strong> {{ $invitation->email }}</p>
        <p><strong>Kelas:</strong> {{ $invitation->kelas->nama_kelas }}</p>
    </div>

    <form class="space-y-5" method="POST" action="{{ route('treasurer-invitation.accept', $token) }}">
        @csrf
        <input type="hidden" name="email" value="{{ $invitation->email }}">
        <div class="space-y-2">
            <label for="password" class="block text-sm font-semibold text-[#36483e]">Buat password</label>
            <input id="password" class="block w-full rounded-xl border border-[#dce6df] bg-white px-4 py-3 text-sm text-[#20372c] shadow-sm outline-none transition focus:border-[#2e7d5b] focus:ring-2 focus:ring-[#2e7d5b]/15" type="password" name="password" required autocomplete="new-password">
            @error('password')<small class="text-red-600">{{ $message }}</small>@enderror
        </div>
        <div class="space-y-2">
            <label for="password_confirmation" class="block text-sm font-semibold text-[#36483e]">Ulangi password</label>
            <input id="password_confirmation" class="block w-full rounded-xl border border-[#dce6df] bg-white px-4 py-3 text-sm text-[#20372c] shadow-sm outline-none transition focus:border-[#2e7d5b] focus:ring-2 focus:ring-[#2e7d5b]/15" type="password" name="password_confirmation" required autocomplete="new-password">
        </div>
        <p class="text-xs leading-5 text-[#718078]">Tautan berlaku 24 jam dan hanya dapat digunakan satu kali. Bendahara pendamping tidak dapat mengubah pengaturan sensitif kelas.</p>
        <button class="w-full rounded-xl bg-[#2e7d5b] px-4 py-3.5 text-sm font-bold text-white shadow-sm transition hover:bg-[#236146] focus:outline-none focus:ring-2 focus:ring-[#2e7d5b] focus:ring-offset-2" type="submit">Aktifkan akun bendahara</button>
    </form>
</x-guest-layout>
