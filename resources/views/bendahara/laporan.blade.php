@extends('layouts.app')

@section('title', 'Laporan Keuangan')
@section('breadcrumb', 'Laporan keuangan')
@section('content')
<div class="page-heading">
    <div><p class="eyebrow">KEUANGAN KELAS</p><h1>Laporan Keuangan</h1><p>Ringkasan pemasukan dan pengeluaran yang dapat ditinjau kapan saja.</p></div>
    <button class="button button-primary" type="button" onclick="window.print()">⎙ &nbsp; Cetak laporan</button>
</div>
<form class="card report-filters" method="GET" action="{{ route('bendahara.laporan') }}">
    <label>Periode mulai<input type="date" name="from" value="{{ $from }}" required></label>
    <label>Periode akhir<input type="date" name="to" value="{{ $to }}" required></label>
    <button class="button button-primary" type="submit">Tampilkan</button>
</form>
@error('to')<p class="field-error">{{ $message }}</p>@enderror
<div class="report-period"><span class="status-dot"></span> Periode {{ \Illuminate\Support\Carbon::parse($from)->locale('id')->translatedFormat('d F Y') }} – {{ \Illuminate\Support\Carbon::parse($to)->locale('id')->translatedFormat('d F Y') }}</div>
<section class="metric-grid report-metrics">
    <article class="card metric-card"><div class="metric-top"><span>Saldo awal</span><span class="metric-icon">◷</span></div><strong>Rp{{ number_format($saldoAwal, 0, ',', '.') }}</strong><small>Sebelum periode laporan</small></article>
    <article class="card metric-card"><div class="metric-top"><span>Total pemasukan</span><span class="metric-icon">↙</span></div><strong class="amount-in">Rp{{ number_format($pemasukan, 0, ',', '.') }}</strong><small>Transaksi valid dalam periode</small></article>
    <article class="card metric-card"><div class="metric-top"><span>Total pengeluaran</span><span class="metric-icon">↗</span></div><strong class="amount-out">Rp{{ number_format($pengeluaran, 0, ',', '.') }}</strong><small>Transaksi valid dalam periode</small></article>
    <article class="card metric-card"><div class="metric-top"><span>Saldo akhir</span><span class="metric-icon">▤</span></div><strong>Rp{{ number_format($saldoAwal + $pemasukan - $pengeluaran, 0, ',', '.') }}</strong><small>Saldo awal + pemasukan − pengeluaran</small></article>
</section>
<section class="card table-card">
    <div class="section-heading"><div><h2>Rincian transaksi</h2><p>Daftar transaksi valid pada periode terpilih.</p></div></div>
    <div class="table-wrap"><table class="data-table">
        <thead><tr><th>Tanggal</th><th>Kode / kategori</th><th>Mahasiswa</th><th>Dompet</th><th>Jenis</th><th class="align-right">Nominal</th></tr></thead>
        <tbody>
        @forelse ($transaksi as $item)
            <tr><td>{{ $item->tanggal_transaksi->locale('id')->translatedFormat('d M Y · H.i') }}</td><td><strong>{{ $item->kode_transaksi }}</strong><small class="table-subtext">{{ $item->tabungan?->nama_program ?? ($item->kategori?->nama_kategori === 'Tabungan Field Trip' ? 'Tabungan' : ($item->kategori?->nama_kategori ?? 'Tanpa kategori')) }}</small></td><td>{{ $item->siswa->nama_siswa ?? 'Kas kelas' }}</td><td>{{ $item->tabungan?->nama_program ?? ($item->sumber === 'kas_harian' ? 'Kas harian' : 'Tabungan') }}</td><td><span class="status-pill {{ $item->jenis === 'pemasukan' ? 'status-success' : '' }}">{{ ucfirst($item->jenis) }}</span></td><td class="align-right amount {{ $item->jenis === 'pemasukan' ? 'amount-in' : 'amount-out' }}">{{ $item->jenis === 'pemasukan' ? '+' : '−' }}Rp{{ number_format($item->nominal, 0, ',', '.') }}</td></tr>
        @empty
            <tr><td colspan="6"><div class="empty-state"><strong>Tidak ada transaksi pada periode ini</strong><span>Coba pilih rentang tanggal yang berbeda.</span></div></td></tr>
        @endforelse
        </tbody>
    </table></div>
    <div class="pagination-wrap">{{ $transaksi->links() }}</div>
</section>
<p class="page-hint">Laporan ini hanya mencakup transaksi yang berstatus valid.</p>
@endsection
