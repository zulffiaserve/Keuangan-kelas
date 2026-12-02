@extends('layouts.app')

@section('title', 'Pembayaran Mandiri')
@section('breadcrumb', 'Pembayaran mandiri')
@section('content')
<div class="page-heading">
    <div><p class="eyebrow">PEMBAYARAN MAHASISWA</p><h1>Pembayaran mandiri</h1><p>Kirim bukti pembayaran untuk diverifikasi bendahara.</p></div>
    <a class="button button-light" href="{{ route('mahasiswa.dashboard') }}">Kembali ke ringkasan</a>
</div>

<section class="payment-instructions">
    <article class="card payment-instruction-card">
        <div class="section-heading"><div><h2>QRIS statis</h2><p>Pindai kode QRIS untuk membayar.</p></div><span class="status-pill">QRIS</span></div>
        <div class="payment-instruction-body">
            @if ($qrisAvailable)
                <img class="qris-image" src="{{ $qrisUrl }}" alt="Kode QRIS pembayaran kelas">
                <a class="button button-primary button-small" href="{{ $qrisUrl }}" download>Unduh QRIS</a>
            @else
                <p class="payment-not-configured">Kode QRIS belum tersedia. Silakan hubungi bendahara.</p>
            @endif
        </div>
    </article>
    <article class="card payment-instruction-card">
        <div class="section-heading"><div><h2>Transfer rekening bank</h2><p>Transfer melalui M-Banking ke salah satu rekening.</p></div><span class="status-pill">Transfer</span></div>
        <div class="payment-instruction-body bank-account-list">
            @forelse ($banks as $bank)
                <div class="bank-account">
                    <span><strong>{{ $bank['name'] }}</strong><small>{{ $bank['number'] ?: 'Nomor rekening belum dikonfigurasi' }}</small><small>{{ $bank['holder'] ? 'a.n. '.$bank['holder'] : '' }}</small></span>
                    @if ($bank['number'])
                        <button class="button button-light button-small" type="button" data-copy-account="{{ $bank['number'] }}">Salin nomor</button>
                    @endif
                </div>
            @empty
                <p class="payment-not-configured">Belum ada rekening atau e-wallet yang dikonfigurasi. Silakan hubungi bendahara.</p>
            @endforelse
            <small id="copy-feedback" class="muted" aria-live="polite"></small>
        </div>
    </article>
</section>

@if ($siswa->isEmpty())
    <div class="flash-message flash-error">Akun Anda belum terhubung dengan data mahasiswa aktif. Silakan hubungi bendahara.</div>
@elseif (!$qrisAvailable && !$bankAvailable)
    <section class="card empty-state payment-method-empty-state">
        <strong>Metode pembayaran belum tersedia</strong>
        <span>Bendahara belum mengatur QRIS atau rekening tujuan. Silakan hubungi bendahara sebelum melakukan pembayaran.</span>
    </section>
@else
    @if ($errors->any())
        <div class="flash-message flash-error">
            <strong>Periksa kembali data pembayaran.</strong>
            <ul class="form-errors">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif
    <section class="card form-card payment-form-card" x-data="{ method: @js($defaultMethod) }">
        <div class="form-section-title"><strong>Detail pembayaran</strong><span>Pembayaran akan tercatat setelah diverifikasi bendahara.</span></div>
        <form action="{{ route('pembayaran.store') }}" method="POST" enctype="multipart/form-data">
            @csrf
            <div class="form-grid">
                <label class="form-field">
                    <span>Mahasiswa <b>*</b></span>
                    <select class="field-control" name="siswa_id" required>
                        <option value="">Pilih mahasiswa</option>
                        @foreach ($siswa as $item)
                            <option value="{{ $item->id }}" @selected(old('siswa_id', $siswa->first()->id) == $item->id)>{{ $item->nis }} - {{ $item->nama_siswa }}</option>
                        @endforeach
                    </select>
                    @error('siswa_id')<small class="field-error">{{ $message }}</small>@enderror
                </label>
                <label class="form-field">
                    <span>Tujuan pembayaran <b>*</b></span>
                    <select class="field-control" name="tabungan_id">
                        <option value="" @selected(old('tabungan_id') === null || old('tabungan_id') === '')>Kas Harian</option>
                        @foreach ($programs as $program)
                            <option value="{{ $program->id }}" @selected((string) old('tabungan_id') === (string) $program->id)>{{ $program->nama_program }}</option>
                        @endforeach
                    </select>
                    @error('tabungan_id')<small class="field-error">{{ $message }}</small>@enderror
                </label>
                <div class="form-field form-field-wide">
                    <span>Metode pembayaran <b>*</b></span>
                    <div class="payment-method-options">
                        <label class="payment-method-option">
                            <input type="radio" name="metode_pembayaran" value="qris" x-model="method" @checked($defaultMethod === 'qris') @disabled(!$qrisAvailable)>
                            <span><strong>QRIS</strong><small>{{ $qrisAvailable ? 'Bayar menggunakan aplikasi pembayaran.' : 'QRIS belum dikonfigurasi.' }}</small></span>
                        </label>
                        <label class="payment-method-option">
                            <input type="radio" name="metode_pembayaran" value="transfer_bank" x-model="method" @checked($defaultMethod === 'transfer_bank') @disabled(!$bankAvailable)>
                            <span><strong>Transfer bank / e-wallet</strong><small>{{ $bankAvailable ? 'Pilih salah satu rekening atau e-wallet yang tersedia.' : 'Rekening belum dikonfigurasi.' }}</small></span>
                        </label>
                    </div>
                    @error('metode_pembayaran')<small class="field-error">{{ $message }}</small>@enderror
                </div>
                <label class="form-field form-field-wide" x-show="method === 'transfer_bank'">
                    <span>Rekening tujuan <b>*</b></span>
                    <select class="field-control" name="tujuan_bank" x-bind:disabled="method !== 'transfer_bank'" x-bind:required="method === 'transfer_bank'">
                        <option value="">Pilih rekening</option>
                        @foreach ($banks as $bank)
                            @if ($bank['number'])
                                <option value="{{ $bank['name'] }}" @selected(old('tujuan_bank') === $bank['name'])>{{ $bank['name'] }} - {{ $bank['number'] }}</option>
                            @endif
                        @endforeach
                    </select>
                    @error('tujuan_bank')<small class="field-error">{{ $message }}</small>@enderror
                </label>
                <input type="hidden" name="tujuan_bank" value="QRIS" x-bind:disabled="method !== 'qris'">
                <label class="form-field">
                    <span>Nominal pembayaran (Rp) <b>*</b></span>
                    <input class="field-control" type="number" name="nominal" min="1000" step="0.01" required value="{{ old('nominal') }}" placeholder="Contoh: 50000">
                    @error('nominal')<small class="field-error">{{ $message }}</small>@enderror
                </label>
                <label class="form-field">
                    <span>Foto bukti pembayaran <b>*</b></span>
                    <input class="field-control" type="file" name="bukti_transfer" accept=".jpg,.jpeg,.png,image/jpeg,image/png" required>
                    <small class="muted">JPG atau PNG, maksimal 2 MB.</small>
                    @error('bukti_transfer')<small class="field-error">{{ $message }}</small>@enderror
                </label>
            </div>
            <div class="form-actions">
                <span class="muted">Status pembayaran akan tetap pending sampai disetujui bendahara.</span>
                <div><button class="button button-primary" type="submit">Kirim bukti pembayaran</button></div>
            </div>
        </form>
    </section>
@endif

<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('[data-copy-account]').forEach(function (button) {
        button.addEventListener('click', async function () {
            const feedback = document.getElementById('copy-feedback');

            try {
                if (!navigator.clipboard) {
                    throw new Error('Clipboard API tidak tersedia.');
                }

                await navigator.clipboard.writeText(button.dataset.copyAccount);
                feedback.textContent = 'Nomor rekening berhasil disalin.';
            } catch (error) {
                feedback.textContent = 'Nomor rekening gagal disalin. Silakan salin secara manual.';
            }
        });
    });
});
</script>
@endsection
