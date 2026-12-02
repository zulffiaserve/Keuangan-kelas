@extends('layouts.app')

@section('title', $program->exists ? 'Edit Program Tabungan' : 'Tambah Program Tabungan')
@section('breadcrumb', 'Program tabungan · '.($program->exists ? 'Edit' : 'Tambah'))
@section('content')
<div class="page-heading">
    <div><p class="eyebrow">PENGATURAN TABUNGAN</p><h1>{{ $program->exists ? 'Edit program tabungan' : 'Tambah program tabungan' }}</h1><p>Atur nama, target, dan status program untuk kelas ini.</p></div>
    <a class="button button-light" href="{{ route('bendahara.program-tabungan.index') }}">Kembali ke daftar</a>
</div>

@if ($errors->any())
    <div class="flash-message flash-error">
        <strong>Periksa kembali data program.</strong>
        <ul class="form-errors">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    </div>
@endif

<section class="card form-card">
    <form action="{{ $program->exists ? route('bendahara.program-tabungan.update', $program) : route('bendahara.program-tabungan.store') }}" method="POST">
        @csrf
        @if ($program->exists) @method('PUT') @endif
        <div class="form-grid">
            <label class="form-field form-field-wide">
                <span>Nama program tabungan <b>*</b></span>
                <input class="field-control" type="text" name="nama_program" maxlength="150" required value="{{ old('nama_program', $program->nama_program) }}" placeholder="Contoh: Tabungan Wisuda">
                @error('nama_program')<small class="field-error">{{ $message }}</small>@enderror
            </label>
            <label class="form-field">
                <span>Target per mahasiswa (Rp) <b>*</b></span>
                <input class="field-control" type="number" name="target_per_siswa" min="0" max="999999999999.99" step="0.01" required value="{{ old('target_per_siswa', $program->target_per_siswa) }}">
                @error('target_per_siswa')<small class="field-error">{{ $message }}</small>@enderror
            </label>
            <label class="form-field">
                <span>Target total (Rp)</span>
                <input class="field-control" type="number" name="target_total" min="0" max="999999999999.99" step="0.01" value="{{ old('target_total', $program->exists ? $program->target_total : '') }}" placeholder="Kosongkan untuk menghitung otomatis">
                <small class="muted">Jika kosong, dihitung dari target per mahasiswa × jumlah mahasiswa aktif saat disimpan.</small>
                @error('target_total')<small class="field-error">{{ $message }}</small>@enderror
            </label>
            <label class="form-field">
                <span>Status <b>*</b></span>
                <select class="field-control" name="status" required>
                    <option value="aktif" @selected(old('status', $program->status) === 'aktif')>Aktif</option>
                    <option value="nonaktif" @selected(old('status', $program->status) === 'nonaktif')>Nonaktif</option>
                </select>
                @error('status')<small class="field-error">{{ $message }}</small>@enderror
            </label>
        </div>
        <div class="form-actions">
            <span class="muted">Nama dan target dapat diubah kapan saja.</span>
            <div>
                <a class="button button-light" href="{{ route('bendahara.program-tabungan.index') }}">Batal</a>
                <button class="button button-primary" type="submit">{{ $program->exists ? 'Simpan perubahan' : 'Buat program' }}</button>
            </div>
        </div>
    </form>
</section>
@endsection
