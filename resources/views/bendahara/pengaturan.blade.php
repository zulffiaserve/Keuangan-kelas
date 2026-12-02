@extends('layouts.app')

@section('title', 'Pengaturan Kelas')
@section('breadcrumb', 'Pengaturan kelas')
@section('content')
@php
    $bankAccountRows = old('bank_accounts', $bankAccounts ?? []);
    $bankAccountRows = is_array($bankAccountRows) ? $bankAccountRows : [];
    $bankAccountRows = array_filter($bankAccountRows, 'is_array');
@endphp
<div class="page-heading">
    <div><p class="eyebrow">PENGATURAN</p><h1>Kelas dan tahun ajaran</h1><p>Sesuaikan identitas kelas dengan kondisi sekolah Anda.</p></div>
    <a class="button button-light" href="{{ route('bendahara.dashboard') }}">Kembali ke ringkasan</a>
</div>
@if ($errors->any())
    <div class="flash-message flash-error">
        <strong>Periksa kembali data yang dimasukkan.</strong>
        <ul class="form-errors">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    </div>
@endif
<section class="card form-card settings-card">
    <div class="form-section-title">
        <strong>Informasi kelas</strong>
        <span>Perubahan akan langsung ditampilkan di menu utama.</span>
    </div>
    <form action="{{ route('bendahara.pengaturan.update') }}" method="POST">
        @csrf
        @method('PUT')
        <div class="form-grid settings-form-grid">
            <label class="form-field">
                <span>Nama kelas <b>*</b></span>
                <input class="field-control" type="text" name="nama_kelas" maxlength="100" required value="{{ old('nama_kelas', $kelas?->nama_kelas ?? '') }}" placeholder="Contoh: MI 3C">
                @error('nama_kelas')<small class="field-error">{{ $message }}</small>@enderror
            </label>
            <label class="form-field">
                <span>Tahun ajaran <b>*</b></span>
                <input class="field-control" type="text" name="tahun_ajaran" required pattern="\d{4}/\d{4}" value="{{ old('tahun_ajaran', $kelas?->tahun_ajaran ?? (now()->format('Y').'/'.now()->addYear()->format('Y'))) }}" placeholder="2026/2027">
                <small class="muted">Gunakan format tahun/tahun, misalnya 2026/2027.</small>
                @error('tahun_ajaran')<small class="field-error">{{ $message }}</small>@enderror
            </label>
        </div>
        <div class="form-actions">
            <span class="muted">Data mahasiswa dan transaksi tetap tersimpan saat nama kelas diubah.</span>
            <div><button class="button button-primary" type="submit">Simpan pengaturan</button></div>
        </div>
    </form>
</section>
<section class="card form-card settings-card">
    <div class="form-section-title">
        <strong>Bendahara kelas</strong>
        <span>Bendahara pendamping dapat mengelola transaksi dan tabungan. Pengaturan kelas tetap dikelola bendahara utama.</span>
    </div>
    @if (session('treasurer_invitation_url'))
        <div class="student-invitation-link">
            <strong>Undangan untuk bendahara pendamping</strong>
            <p>Bagikan tautan ini secara pribadi. Tautan berlaku sampai {{ session('treasurer_invitation_expires_at') }} dan hanya dapat digunakan satu kali.</p>
            <div class="student-invitation-link-row">
                <input id="treasurer-invitation-url" class="field-control" type="text" readonly value="{{ session('treasurer_invitation_url') }}" aria-label="Tautan undangan bendahara">
                <button class="button button-primary button-small" type="button" id="copy-treasurer-invitation">Salin tautan</button>
            </div>
            <small id="treasurer-invitation-copy-feedback" class="muted" aria-live="polite"></small>
        </div>
    @endif
    @if ($pendingTreasurerInvitations->isNotEmpty())
        <div class="treasurer-list">
            <strong>Undangan belum digunakan</strong>
            @foreach ($pendingTreasurerInvitations as $invitation)
                <div class="treasurer-row">
                    <span>{{ $invitation->name }} <small>{{ $invitation->email }} · berlaku sampai {{ $invitation->expires_at->format('d/m/Y H:i') }}</small></span>
                </div>
            @endforeach
        </div>
    @endif
    <div class="treasurer-list">
        <strong>Pengurus saat ini</strong>
        @foreach ($bendaharas as $bendahara)
            <div class="treasurer-row">
                <span>{{ $bendahara->name }} <small>{{ $bendahara->email }} · {{ $bendahara->pivot->position === 'utama' ? 'Bendahara utama' : 'Bendahara pendamping' }}</small></span>
                @if ($bendahara->pivot->position === 'pendamping')
                    <form action="{{ route('bendahara.pengaturan.bendahara.destroy', $bendahara->id) }}" method="POST" onsubmit="return confirm('Hapus bendahara pendamping ini dari kelas?');">
                        @csrf
                        @method('DELETE')
                        <button class="btn btn-danger btn-sm" type="submit">Hapus</button>
                    </form>
                @endif
            </div>
        @endforeach
    </div>
    <form action="{{ route('bendahara.pengaturan.bendahara.store') }}" method="POST">
        @csrf
        <div class="form-grid settings-form-grid">
            <label class="form-field">
                <span>Nama bendahara pendamping <b>*</b></span>
                <input class="field-control" type="text" name="name" maxlength="255" required value="{{ old('name') }}" placeholder="Nama lengkap">
                @error('name')<small class="field-error">{{ $message }}</small>@enderror
            </label>
            <label class="form-field">
                <span>Email bendahara pendamping <b>*</b></span>
                <input class="field-control" type="email" name="email" maxlength="255" required value="{{ old('email') }}" placeholder="nama@email.com">
                @error('email')<small class="field-error">{{ $message }}</small>@enderror
            </label>
        </div>
        <div class="form-actions">
            <span class="muted">Tautan undangan berlaku 24 jam. Bendahara pendamping membuat kata sandinya sendiri.</span>
            <div><button class="button button-primary" type="submit">Undang bendahara pendamping</button></div>
        </div>
    </form>
</section>
<section class="card form-card settings-card payment-settings-card">
    <div class="form-section-title">
        <strong>QRIS dan rekening pembayaran</strong>
        <span>Atur informasi yang ditampilkan kepada mahasiswa pada halaman pembayaran mandiri.</span>
    </div>
    <div class="form-field form-field-wide qris-current-field">
        <span>QRIS saat ini</span>
        @if ($qrisConfigured && $qrisUrl)
            <div class="qris-settings-actions">
                <a class="qris-settings-preview" href="{{ $qrisUrl }}" target="_blank" rel="noopener"><img src="{{ $qrisUrl }}" alt="QRIS pembayaran saat ini"><span>Lihat QRIS saat ini</span></a>
                @if ($qrisCanDelete)
                    <form action="{{ route('bendahara.pengaturan.pembayaran.qris.delete') }}" method="POST" onsubmit="return confirm('Yakin ingin menghapus gambar QRIS saat ini?');">
                        @csrf
                        @method('DELETE')
                        <button class="btn btn-outline-danger btn-sm" type="submit">Hapus gambar QRIS</button>
                    </form>
                @endif
            </div>
        @else
            <small class="payment-not-configured">Belum ada gambar QRIS. Unggah file QRIS di bawah ini.</small>
        @endif
    </div>
    <form action="{{ route('bendahara.pengaturan.pembayaran.update') }}" method="POST" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        <div class="form-grid payment-settings-grid">
            <label class="form-field form-field-wide">
                <span>Unggah gambar QRIS (opsional)</span>
                <input class="field-control" type="file" name="qris_image" accept=".jpg,.jpeg,.png,image/jpeg,image/png">
                <small class="muted">JPG atau PNG, maksimal 2 MB. Unggahan baru akan menggantikan gambar QRIS sebelumnya.</small>
                @error('qris_image')<small class="field-error">{{ $message }}</small>@enderror
            </label>
            <div class="form-field form-field-wide">
                <span>Daftar rekening / e-wallet</span>
                <div id="bank-account-list" class="bank-account-editor">
                    @foreach ($bankAccountRows as $index => $account)
                        <div class="bank-account-editor-row">
                            <label class="form-field">
                                <span>Nama Bank / E-Wallet</span>
                                <input class="field-control" type="text" name="bank_accounts[{{ $index }}][name]" maxlength="100" required value="{{ $account['name'] ?? '' }}" placeholder="Contoh: SeaBank, DANA, BCA">
                            </label>
                            <label class="form-field">
                                <span>Nomor Rekening / Nomor HP</span>
                                <input class="field-control" type="text" name="bank_accounts[{{ $index }}][number]" maxlength="64" required value="{{ $account['number'] ?? '' }}" placeholder="Nomor rekening atau HP">
                            </label>
                            <label class="form-field">
                                <span>Nama Pemilik Rekening</span>
                                <input class="field-control" type="text" name="bank_accounts[{{ $index }}][holder]" maxlength="255" required value="{{ $account['holder'] ?? '' }}" placeholder="Nama sesuai rekening">
                            </label>
                            <div class="bank-account-remove">
                                <button class="btn btn-danger btn-sm" type="button" data-remove-bank-account aria-label="Hapus rekening" title="Hapus rekening">🗑</button>
                            </div>
                        </div>
                    @endforeach
                </div>
                <button class="btn btn-outline-success btn-sm bank-account-add" type="button" id="add-bank-account">+ Tambah Rekening / E-Wallet</button>
                @error('bank_accounts')<small class="field-error">{{ $message }}</small>@enderror
            </div>
        </div>
        <div class="form-actions">
            <span class="muted">Informasi tersimpan di database dan dapat diubah dari halaman ini kapan saja. Hapus semua baris untuk menonaktifkan transfer rekening.</span>
            <div><button class="button button-primary" type="submit">Simpan metode pembayaran</button></div>
        </div>
    </form>
</section>
<template id="bank-account-row-template">
    <div class="bank-account-editor-row">
        <label class="form-field">
            <span>Nama Bank / E-Wallet</span>
            <input class="field-control" type="text" name="bank_accounts[__INDEX__][name]" maxlength="100" required placeholder="Contoh: SeaBank, DANA, BCA">
        </label>
        <label class="form-field">
            <span>Nomor Rekening / Nomor HP</span>
            <input class="field-control" type="text" name="bank_accounts[__INDEX__][number]" maxlength="64" required placeholder="Nomor rekening atau HP">
        </label>
        <label class="form-field">
            <span>Nama Pemilik Rekening</span>
            <input class="field-control" type="text" name="bank_accounts[__INDEX__][holder]" maxlength="255" required placeholder="Nama sesuai rekening">
        </label>
        <div class="bank-account-remove">
            <button class="btn btn-danger btn-sm" type="button" data-remove-bank-account aria-label="Hapus rekening" title="Hapus rekening">🗑</button>
        </div>
    </div>
</template>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const list = document.getElementById('bank-account-list');
    const template = document.getElementById('bank-account-row-template');
    let nextIndex = {{ $bankAccountRows ? max(array_map('intval', array_keys($bankAccountRows))) + 1 : 0 }};

    document.getElementById('add-bank-account').addEventListener('click', function () {
        const row = template.innerHTML.replace(/__INDEX__/g, nextIndex++);
        list.insertAdjacentHTML('beforeend', row);
    });

    list.addEventListener('click', function (event) {
        const removeButton = event.target.closest('[data-remove-bank-account]');
        if (removeButton) {
            removeButton.closest('.bank-account-editor-row').remove();
        }
    });
});
</script>
@if (session('treasurer_invitation_url'))
    <script>
        document.getElementById('copy-treasurer-invitation').addEventListener('click', async function () {
            const input = document.getElementById('treasurer-invitation-url');
            const feedback = document.getElementById('treasurer-invitation-copy-feedback');

            try {
                if (!navigator.clipboard) {
                    throw new Error('Clipboard API tidak tersedia.');
                }

                await navigator.clipboard.writeText(input.value);
                feedback.textContent = 'Tautan undangan berhasil disalin.';
            } catch (error) {
                input.focus();
                input.select();
                feedback.textContent = 'Salin tautan yang dipilih secara manual.';
            }
        });
    </script>
@endif
@endsection
