@extends('layouts.app')
@section('title', 'Ringkasan Saya')
@section('breadcrumb', 'Ringkasan saya')
@section('content')
<div class="page-heading student-heading">
    <div><p class="eyebrow">{{ $siswa->kelas->nama_kelas ?? 'KELAS' }} · NIS {{ $siswa->nis }}</p><h1>Halo, {{ $siswa->nama_siswa }}</h1><p>Pantau tabungan dan riwayat pembayaran kelasmu.</p></div>
    <span class="avatar student-avatar">{{ strtoupper(substr($siswa->nama_siswa, 0, 1)) }}</span>
</div>
@forelse ($programs as $program)
    <section class="student-wallet card">
        <div class="student-wallet-top"><span>◇ &nbsp; {{ $program->nama_program }}</span><span class="status-pill status-success">Terpantau bendahara</span></div>
        <strong>Rp{{ number_format($program->saldo_mahasiswa, 0, ',', '.') }}</strong>
        <p>Saldo tabungan yang sudah tercatat</p>
        <div class="progress-track"><span style="width: {{ $program->progres_mahasiswa }}%"></span></div>
        <small class="student-target">{{ $program->target_per_siswa > 0 ? $program->progres_mahasiswa.'% dari target Rp'.number_format((float) $program->target_per_siswa, 0, ',', '.') : 'Target per mahasiswa belum ditentukan' }}</small>
    </section>
@empty
    <section class="student-wallet card"><strong>Belum ada program tabungan aktif</strong><p>Program tabungan yang tersedia akan tampil di sini.</p></section>
@endforelse
<section class="metric-grid student-wallets">
    <article class="card metric-card"><div class="metric-top"><span>Kas Kelas Harian</span><span class="metric-icon">▤</span></div><strong>Rp{{ number_format($totalKas, 0, ',', '.') }}</strong><small>Saldo kas kelas</small></article>
    <article class="card metric-card"><div class="metric-top"><span>Tagihan belum lunas</span><span class="metric-icon">◷</span></div><strong>{{ $tagihan->count() }} tagihan</strong><small>Silakan hubungi bendahara untuk pembayaran.</small></article>
</section>
@if ($tagihan->isNotEmpty())
    <section class="card outstanding-card"><div class="section-heading"><div><h2>Pengingat pembayaran</h2><p>Beberapa tagihan masih perlu diselesaikan.</p></div></div><div class="due-list">
        @foreach ($tagihan as $item)<div class="due-row"><span><strong>{{ $item->judul }}</strong><small>{{ $item->tanggal_jatuh_tempo ? 'Jatuh tempo '.$item->tanggal_jatuh_tempo->locale('id')->translatedFormat('d M Y') : 'Tagihan kelas' }}</small></span><strong>Rp{{ number_format($item->nominal, 0, ',', '.') }}</strong></div>@endforeach
    </div></section>
@endif
<section class="card table-card student-history">
    <div class="section-heading"><div><h2>Riwayat pembayaran</h2><p>10 transaksi valid terakhir pada akunmu.</p></div></div>
    <div class="table-wrap"><table class="data-table">
        <thead><tr><th>Tanggal</th><th>Keterangan</th><th>Dompet</th><th class="align-right">Nominal</th></tr></thead>
        <tbody>
        @forelse ($transaksi as $item)
            <tr><td>{{ $item->tanggal_transaksi->locale('id')->translatedFormat('d M Y · H.i') }}</td><td><strong>{{ $item->tabungan?->nama_program ?? ($item->kategori?->nama_kategori ?? ucfirst($item->jenis)) }}</strong><small class="table-subtext">{{ $item->keterangan ?? $item->kode_transaksi }}</small></td><td>{{ $item->tabungan?->nama_program ?? ($item->sumber === 'kas_harian' ? 'Kas harian' : 'Tabungan') }}</td><td class="align-right amount {{ $item->jenis === 'pemasukan' ? 'amount-in' : 'amount-out' }}">{{ $item->jenis === 'pemasukan' ? '+' : '−' }}Rp{{ number_format($item->nominal, 0, ',', '.') }}</td></tr>
        @empty
            <tr><td colspan="4"><div class="empty-state"><strong>Belum ada riwayat pembayaran</strong><span>Transaksi yang dicatat bendahara akan muncul di sini.</span></div></td></tr>
        @endforelse
        </tbody>
    </table></div>
</section>
<p class="page-hint">Ada pertanyaan tentang pembayaran? Hubungi bendahara kelas.</p>
@endsection
