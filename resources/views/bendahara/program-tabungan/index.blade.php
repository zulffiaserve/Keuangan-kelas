@extends('layouts.app')

@section('title', 'Program Tabungan')
@section('breadcrumb', 'Program tabungan')
@section('content')
<div class="page-heading">
    <div><p class="eyebrow">PENGATURAN TABUNGAN</p><h1>Program tabungan</h1><p>Tambah, ubah, aktifkan, atau nonaktifkan program tabungan kelas.</p></div>
    <a class="button button-dark" href="{{ route('bendahara.program-tabungan.create') }}">＋ Tambah program</a>
</div>

<section class="card table-card">
    <div class="section-heading"><div><h2>Daftar program</h2><p>Program aktif tersedia pada pilihan tujuan pembayaran.</p></div></div>
    <div class="table-wrap">
        <table class="data-table">
            <thead><tr><th>Nama program</th><th class="align-right">Target per mahasiswa</th><th class="align-right">Target total</th><th>Status</th><th>Transaksi</th><th>Aksi</th></tr></thead>
            <tbody>
            @forelse ($programs as $program)
                <tr>
                    <td><strong>{{ $program->nama_program }}</strong></td>
                    <td class="align-right">{{ $program->target_per_siswa === null ? '—' : 'Rp'.number_format((float) $program->target_per_siswa, 0, ',', '.') }}</td>
                    <td class="align-right">Rp{{ number_format((float) $program->target_total, 0, ',', '.') }}</td>
                    <td><span class="status-pill {{ $program->status === 'aktif' ? 'status-success' : '' }}">{{ ucfirst($program->status) }}</span></td>
                    <td>{{ $program->transaksi_count }}</td>
                    <td>
                        <div class="row-actions">
                            <a href="{{ route('bendahara.program-tabungan.edit', $program) }}">Edit</a>
                            <form action="{{ route('bendahara.program-tabungan.destroy', $program) }}" method="POST" onsubmit="return confirm('Hapus program {{ $program->nama_program }}? Transaksi terkait tetap tersimpan tanpa program.');">
                                @csrf
                                @method('DELETE')
                                <button type="submit">Hapus</button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6"><div class="empty-state"><strong>Belum ada program tabungan</strong><span>Buat program pertama untuk mengaktifkan pilihan tabungan di transaksi.</span><a class="button button-light button-small" href="{{ route('bendahara.program-tabungan.create') }}">Tambah program tabungan</a></div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</section>
<p class="page-hint">Menghapus program tidak menghapus transaksi atau catatan setoran lama; tautan ke program akan dikosongkan.</p>
@endsection
