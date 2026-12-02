@extends('layouts.app')
@section('title', 'Detail Mahasiswa')
@section('breadcrumb', 'Data mahasiswa · Detail')
@section('content')
<div class="page-heading"><div><p class="eyebrow">DATA MAHASISWA · {{ $siswa->nis }}</p><h1>{{ $siswa->nama_siswa }}</h1><p>Informasi mahasiswa dan orang tua atau wali.</p></div><div class="heading-actions"><a class="button button-light" href="{{ route('bendahara.siswa.index') }}">Kembali</a><a class="button button-dark" href="{{ route('bendahara.siswa.edit', $siswa) }}">Edit data</a></div></div>
<div class="detail-grid">
    <section class="card detail-card"><div class="section-heading"><div><h2>Identitas mahasiswa</h2><p>Informasi keanggotaan kelas</p></div><span class="status-pill {{ $siswa->status === 'aktif' ? 'status-success' : '' }}">{{ ucfirst($siswa->status) }}</span></div><dl class="detail-list">
        <div><dt>Nama lengkap</dt><dd>{{ $siswa->nama_siswa }}</dd></div><div><dt>NIS</dt><dd>{{ $siswa->nis }}</dd></div><div><dt>Nomor WhatsApp mahasiswa</dt><dd>{{ $siswa->no_hp_siswa ?? '—' }}</dd></div><div><dt>NISN</dt><dd>{{ $siswa->nisn ?? '—' }}</dd></div><div><dt>Kelas</dt><dd>{{ $siswa->kelas->nama_kelas ?? '—' }}</dd></div><div><dt>Tanggal lahir</dt><dd>{{ $siswa->tanggal_lahir?->locale('id')->translatedFormat('d F Y') ?? '—' }}</dd></div><div><dt>Jenis kelamin</dt><dd>{{ $siswa->jenis_kelamin ?? '—' }}</dd></div><div class="detail-wide"><dt>Alamat</dt><dd>{{ $siswa->alamat ?? '—' }}</dd></div>
    </dl></section>
    <section class="card detail-card"><div class="section-heading"><div><h2>Orang tua / wali</h2><p>Kontak penanggung jawab mahasiswa</p></div></div><dl class="detail-list">
        <div><dt>Nama</dt><dd>{{ $siswa->nama_wali ?? '—' }}</dd></div><div><dt>Hubungan</dt><dd>{{ $siswa->hubungan_wali ?? '—' }}</dd></div><div><dt>Nomor WhatsApp</dt><dd>{{ $siswa->no_hp_wali ?? '—' }}</dd></div><div><dt>Email</dt><dd>{{ $siswa->email_wali ?? '—' }}</dd></div>
    </dl></section>
</div>
@endsection
