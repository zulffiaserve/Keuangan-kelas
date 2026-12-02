@extends('layouts.app')

@section('title', 'Transaksi dan Buku Besar')
@section('breadcrumb', 'Transaksi / Buku Besar')
@section('content')
<div class="page-heading">
    <div><p class="eyebrow">KEUANGAN KELAS</p><h1>Transaksi / Buku Besar</h1><p>Kelola pemasukan, pengeluaran, dan riwayat seluruh transaksi.</p></div>
    <a class="button button-dark" href="{{ route('bendahara.transaksi.create') }}">＋ Input transaksi</a>
</div>
<section class="metric-grid transaction-metrics">
    <article class="card metric-card"><div class="metric-top"><span>Transaksi ditemukan</span><span class="metric-icon">▤</span></div><strong>{{ $jumlahTransaksi }} transaksi</strong><small>Sesuai pencarian dan filter</small></article>
    <article class="card metric-card"><div class="metric-top"><span>Total pemasukan</span><span class="metric-icon">↙</span></div><strong class="amount-in">Rp{{ number_format($totalPemasukan, 0, ',', '.') }}</strong><small>Catatan valid</small></article>
    <article class="card metric-card"><div class="metric-top"><span>Total pengeluaran</span><span class="metric-icon">↗</span></div><strong class="amount-out">Rp{{ number_format($totalPengeluaran, 0, ',', '.') }}</strong><small>Catatan valid</small></article>
</section>
<section class="card table-card">
    <div class="section-heading"><div><h2>Semua transaksi</h2><p>Gunakan pencarian dan filter untuk menemukan catatan.</p></div></div>
    <form class="transaction-filters" action="{{ route('bendahara.transaksi.index') }}" method="GET">
        <label class="search-field rounded-lg focus-within:ring-1"><span>⌕</span><input class="border-0 bg-transparent focus:ring-0 focus:outline-none" type="search" name="search" placeholder="Cari nama, NIS, atau kode transaksi" value="{{ $filters['search'] ?? '' }}"></label>
        <select name="jenis" aria-label="Filter jenis"><option value="">Semua jenis</option><option value="pemasukan" @selected(($filters['jenis'] ?? '') === 'pemasukan')>Pemasukan</option><option value="pengeluaran" @selected(($filters['jenis'] ?? '') === 'pengeluaran')>Pengeluaran</option></select>
        <select name="sumber" aria-label="Filter dompet"><option value="">Semua dompet</option><option value="kas_harian" @selected(($filters['sumber'] ?? '') === 'kas_harian')>Kas harian</option><option value="tabungan_field_trip" @selected(($filters['sumber'] ?? '') === 'tabungan_field_trip')>Tabungan</option></select>
        <select name="tabungan_id" aria-label="Filter program tabungan"><option value="">Semua program</option>@foreach ($programs as $program)<option value="{{ $program->id }}" @selected((string) ($filters['tabungan_id'] ?? '') === (string) $program->id)>{{ $program->nama_program }}</option>@endforeach</select>
        <input type="date" name="from" aria-label="Dari tanggal" value="{{ $filters['from'] ?? '' }}">
        <input type="date" name="to" aria-label="Sampai tanggal" value="{{ $filters['to'] ?? '' }}">
        <button class="button button-light button-small" type="submit">Terapkan</button>
        @if (request()->anyFilled(['search', 'jenis', 'sumber', 'tabungan_id', 'from', 'to']))<a class="button button-light button-small" href="{{ route('bendahara.transaksi.index') }}">Reset</a>@endif
    </form>
    @error('to')<p class="field-error" style="margin: 0 14px 10px">{{ $message }}</p>@enderror
    <div class="table-wrap"><table class="data-table">
        <thead><tr><th>Tanggal</th><th>Kode transaksi</th><th>Mahasiswa</th><th>Kategori</th><th>Dompet</th><th>Jenis</th><th class="align-right">Nominal</th><th class="align-right">Aksi</th></tr></thead>
        <tbody>
        @forelse ($transaksi as $item)
            <tr><td>{{ $item->tanggal_transaksi->locale('id')->translatedFormat('d M Y · H.i') }}</td><td><strong>{{ $item->kode_transaksi }}</strong></td><td>{{ $item->siswa?->nama_siswa ?? 'Kas kelas' }}</td><td>{{ $item->tabungan?->nama_program ?? ($item->kategori?->nama_kategori === 'Tabungan Field Trip' ? 'Tabungan' : ($item->kategori?->nama_kategori ?? '—')) }}</td><td>{{ $item->tabungan?->nama_program ?? ($item->sumber === 'kas_harian' ? 'Kas harian' : 'Tabungan') }}</td><td><span class="status-pill {{ $item->jenis === 'pemasukan' ? 'status-success' : '' }}">{{ ucfirst($item->jenis) }}</span></td><td class="align-right amount {{ $item->jenis === 'pemasukan' ? 'amount-in' : 'amount-out' }}">{{ $item->jenis === 'pemasukan' ? '+' : '−' }}Rp{{ number_format($item->nominal, 0, ',', '.') }}</td><td><div class="row-actions"><a href="{{ route('bendahara.transaksi.edit', $item) }}">Edit</a><form action="{{ route('bendahara.transaksi.destroy', $item) }}" method="POST" onsubmit="return confirm('Hapus transaksi ini?')">@csrf @method('DELETE')<button type="submit">Hapus</button></form></div></td></tr>
        @empty
            <tr><td colspan="8"><div class="empty-state"><strong>Belum ada transaksi</strong><span>@if (request()->anyFilled(['search', 'jenis', 'sumber', 'from', 'to']))Tidak ada catatan yang cocok dengan filter ini.@elseTransaksi yang dicatat akan muncul di buku besar.@endif</span><a class="button button-light button-small" href="{{ route('bendahara.transaksi.create') }}">Input transaksi</a></div></td></tr>
        @endforelse
        </tbody>
    </table></div>
    <div class="pagination-wrap">{{ $transaksi->links() }}</div>
</section>
@endsection
