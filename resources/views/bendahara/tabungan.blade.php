@extends('layouts.app')

@section('title', $program?->nama_program ?? 'Program Tabungan')
@section('breadcrumb', 'Program tabungan')
@section('content')
<div class="page-heading">
    <div><p class="eyebrow">KEUANGAN KELAS</p><h1>{{ $program?->nama_program ?? 'Program Tabungan' }}</h1><p>Pantau saldo terkumpul dan progres mahasiswa untuk setiap program.</p></div>
    <div class="heading-actions">
        <a class="button button-light" href="{{ route('bendahara.program-tabungan.index') }}">Kelola program</a>
        @if ($program)
            <a class="button button-dark" href="{{ route('bendahara.transaksi.create', ['tabungan_id' => $program->id]) }}">＋ Input setoran</a>
        @endif
    </div>
</div>

@if ($programs->isEmpty())
    <section class="card empty-state">
        <strong>Belum ada program tabungan aktif</strong>
        <span>Buat program agar setoran dan progres mahasiswa dapat dicatat.</span>
        <a class="button button-primary button-small" href="{{ route('bendahara.program-tabungan.create') }}">Tambah program tabungan</a>
    </section>
@else
    @if ($programs->count() > 1)
        <form class="card program-picker" action="{{ route('bendahara.tabungan') }}" method="GET">
            <label class="program-picker-field" for="program_id">
                <span class="program-picker-title">Pilih program tabungan</span>
                <select id="program_id" class="field-control" name="program_id">
                    @foreach ($programs as $item)
                        <option value="{{ $item->id }}" @selected($item->id === $program->id)>{{ $item->nama_program }}</option>
                    @endforeach
                </select>
                <small class="program-picker-hint">Pilih program untuk melihat saldo dan progres mahasiswa.</small>
            </label>
            <button class="button button-primary" type="submit">Tampilkan tabungan</button>
        </form>
    @endif

    <section class="card savings-summary">
        <div>
            <span class="label-icon">◇</span><span class="eyebrow">PROGRAM AKTIF</span>
            <h2>{{ $program->nama_program }}</h2>
            <p class="muted">{{ $program->deskripsi ?: 'Program tabungan kelas.' }}</p>
        </div>
        <div class="savings-total">
            <span>Total terkumpul</span>
            <strong>Rp{{ number_format($totalTerkumpul, 0, ',', '.') }}</strong>
            <div class="progress-track"><span style="width: {{ $persentase }}%"></span></div>
            <small>{{ $targetTotal > 0 ? $persentase.'% dari target Rp'.number_format($targetTotal, 0, ',', '.') : 'Target total belum ditentukan' }}</small>
        </div>
    </section>

    <section class="card table-card">
        <div class="section-heading">
            <div><h2>Progres mahasiswa</h2><p>Saldo dihitung dari transaksi valid untuk program ini.</p></div>
            <span class="status-pill">{{ $mahasiswa->count() }} mahasiswa aktif</span>
        </div>
        <div class="table-wrap"><table class="data-table">
            <thead><tr><th>Mahasiswa</th><th class="align-right">Terkumpul</th><th class="align-right">Target per mahasiswa</th><th>Progres</th><th class="align-right">Sisa target</th><th>Status</th><th>Aksi</th></tr></thead>
            <tbody>
            @forelse ($mahasiswa as $item)
                @php
                    $saldo = (float) ($item->terkumpul ?? 0);
                    $progres = $targetPerMahasiswa > 0 ? min(100, (int) round($saldo / $targetPerMahasiswa * 100)) : 0;
                @endphp
                <tr>
                    <td><div class="person-cell"><span class="avatar avatar-small">{{ strtoupper(substr($item->nama_siswa, 0, 1)) }}</span><span><strong>{{ $item->nama_siswa }}</strong><small>NIS {{ $item->nis }}</small></span></div></td>
                    <td class="align-right amount">Rp{{ number_format($saldo, 0, ',', '.') }}</td>
                    <td class="align-right muted">{{ $targetPerMahasiswa > 0 ? 'Rp'.number_format($targetPerMahasiswa, 0, ',', '.') : '—' }}</td>
                    <td>
                        @if ($targetPerMahasiswa > 0)
                            <div class="progress-cell"><div class="progress-track"><span style="width: {{ $progres }}%"></span></div><small>{{ $progres }}%</small></div>
                        @else
                            <span class="muted">Target belum ditentukan</span>
                        @endif
                    </td>
                    <td class="align-right muted">{{ $targetPerMahasiswa > 0 ? 'Rp'.number_format(max(0, $targetPerMahasiswa - $saldo), 0, ',', '.') : '—' }}</td>
                    <td><span class="status-pill {{ $targetPerMahasiswa > 0 && $progres >= 100 ? 'status-success' : '' }}">{{ $targetPerMahasiswa > 0 ? ($progres >= 100 ? 'Target tercapai' : 'Dalam proses') : 'Tanpa target' }}</span></td>
                    <td>@if (($item->jumlah_setoran ?? 0) > 0)<a class="button button-light button-small" href="{{ route('bendahara.transaksi.index', ['search' => $item->nis, 'tabungan_id' => $program->id]) }}">Lihat transaksi</a>@else<span class="muted">Belum ada setoran</span>@endif</td>
                </tr>
            @empty
                <tr><td colspan="7"><div class="empty-state"><strong>Belum ada mahasiswa aktif</strong><span>Mahasiswa aktif akan ditampilkan di sini.</span><a class="button button-light button-small" href="{{ route('bendahara.siswa.index') }}">Kelola mahasiswa</a></div></td></tr>
            @endforelse
            </tbody>
            @if ($mahasiswa->isNotEmpty())
                <tfoot><tr><th>Total {{ $mahasiswa->count() }} mahasiswa</th><th class="align-right">Rp{{ number_format($totalTerkumpul, 0, ',', '.') }}</th><th colspan="5" class="muted">{{ $targetTotal > 0 ? $persentase.'% dari target program' : 'Target program belum ditentukan' }}</th></tr></tfoot>
            @endif
        </table></div>
    </section>
    <p class="page-hint">Program tabungan dan target dapat diubah dari <a href="{{ route('bendahara.program-tabungan.index') }}">Kelola program tabungan</a>.</p>
@endif
@endsection
