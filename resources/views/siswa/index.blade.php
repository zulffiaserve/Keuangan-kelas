@extends('layouts.app')

@section('title', 'Manajemen Mahasiswa')
@section('breadcrumb', 'Data mahasiswa')
@section('content')
<div class="page-heading">
    <div><p class="eyebrow">KEUANGAN KELAS</p><h1>Manajemen Mahasiswa</h1><p>Kelola data mahasiswa, kontak orang tua, dan keanggotaan kelas.</p></div>
    <div class="heading-actions"><a class="button button-light" href="{{ route('bendahara.siswa.import') }}">Impor daftar</a><a class="button button-dark" href="{{ route('bendahara.siswa.create') }}">＋ Tambah mahasiswa</a></div>
</div>
@if (session('student_invitation_url'))
    <section class="card form-card student-invitation-link">
        <strong>Tautan undangan untuk {{ session('student_invitation_name') }}</strong>
        <p>Bagikan tautan ini secara pribadi. Tautan berlaku sampai {{ session('student_invitation_expires_at') }} dan hanya dapat digunakan satu kali.</p>
        <div class="student-invitation-link-row">
            <input id="student-invitation-url" class="field-control" type="text" readonly value="{{ session('student_invitation_url') }}" aria-label="Tautan undangan mahasiswa">
            <button class="button button-primary button-small" type="button" id="copy-student-invitation">Salin tautan</button>
        </div>
        <small id="student-invitation-copy-feedback" class="muted" aria-live="polite"></small>
    </section>
@endif
<section class="metric-grid student-metrics">
    <article class="card metric-card"><div class="metric-top"><span>Mahasiswa aktif</span><span class="metric-icon">♧</span></div><strong>{{ $siswaAktif }} mahasiswa</strong><small>Terdaftar di kelas</small></article>
    <article class="card metric-card"><div class="metric-top"><span>Mahasiswa nonaktif</span><span class="metric-icon">◉</span></div><strong>{{ $siswaNonaktif }} mahasiswa</strong><small>Riwayat tetap tersimpan</small></article>
    <article class="card metric-card"><div class="metric-top"><span>Total mahasiswa</span><span class="metric-icon">▤</span></div><strong>{{ $totalSiswa }} mahasiswa</strong><small>Semua status keanggotaan</small></article>
</section>
<section class="card table-card student-list" x-data="{ selectedIds: [], selectPage(checked) { const ids = Array.from(this.$el.querySelectorAll('.student-select')).map((checkbox) => checkbox.value); this.selectedIds = checked ? ids : []; } }">
    <div class="section-heading">
        <div><h2>Daftar mahasiswa</h2><p>Data mahasiswa terhubung dengan transaksi dan tabungan.</p></div>
        <div class="heading-actions bulk-actions">
            <label class="bulk-select-label"><input type="checkbox" aria-label="Pilih semua mahasiswa di halaman ini" :checked="selectedIds.length === {{ $siswa->count() }} && {{ $siswa->count() }} > 0" x-on:change="selectPage($event.target.checked)">Pilih semua di halaman ini</label>
            <button class="button button-danger button-small" type="submit" form="bulk-student-delete-form" x-bind:disabled="selectedIds.length === 0">Hapus terpilih (<span x-text="selectedIds.length">0</span>)</button>
        </div>
    </div>
    <form class="student-filters" action="{{ route('bendahara.siswa.index') }}" method="GET">
        <label class="search-field rounded-lg focus-within:ring-1"><span>⌕</span><input class="border-0 bg-transparent focus:ring-0 focus:outline-none" type="search" name="search" placeholder="Cari nama atau nomor induk" value="{{ request('search') }}"></label>
        <select name="kelas_id" aria-label="Filter kelas"><option value="">Semua kelas</option>@foreach ($kelas as $item)<option value="{{ $item->id }}" @selected(request('kelas_id') == $item->id)>{{ $item->nama_kelas }}</option>@endforeach</select>
        <select name="status" aria-label="Filter status"><option value="">Semua status</option><option value="aktif" @selected(request('status') === 'aktif')>Aktif</option><option value="nonaktif" @selected(request('status') === 'nonaktif')>Nonaktif</option></select>
        <button class="button button-light button-small" type="submit">Terapkan</button>
        @if (request()->anyFilled(['search', 'kelas_id', 'status']))<a class="button button-light button-small" href="{{ route('bendahara.siswa.index') }}">Reset</a>@endif
    </form>
    @if (session('error'))<div class="flash-message flash-error list-flash">{{ session('error') }}</div>@endif
    @if ($errors->any())<div class="flash-message flash-error list-flash"><ul class="form-errors">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    <form id="bulk-student-delete-form" action="{{ route('bendahara.siswa.bulk-destroy') }}" method="POST" onsubmit="return confirm('Yakin menghapus seluruh mahasiswa yang dipilih? Jika ada yang memiliki transaksi, tagihan, atau setoran, tidak satu pun akan dihapus.');">@csrf @method('DELETE')</form>
    <div class="table-wrap"><table class="data-table">
        <thead><tr><th></th><th>Mahasiswa</th><th>Orang tua / wali</th><th>Status</th><th>Kelas</th><th class="align-right">Aksi</th></tr></thead>
        <tbody>
        @forelse ($siswa as $item)
            <tr>
                <td><input class="student-select" type="checkbox" name="siswa_ids[]" value="{{ $item->id }}" form="bulk-student-delete-form" aria-label="Pilih {{ $item->nama_siswa }}" x-model="selectedIds"></td>
                <td><div class="person-cell"><span class="avatar avatar-small">{{ strtoupper(substr($item->nama_siswa, 0, 1)) }}</span><span><strong>{{ $item->nama_siswa }}</strong><small>NIS {{ $item->nis }}{{ $item->nisn ? ' · NISN '.$item->nisn : '' }}</small></span></div></td>
                <td><strong>{{ $item->nama_wali }}</strong><small class="table-subtext">{{ $item->no_hp_wali }}</small></td>
                <td><span class="status-pill {{ $item->status === 'aktif' ? 'status-success' : '' }}">{{ ucfirst($item->status) }}</span></td>
                <td>{{ $item->kelas->nama_kelas ?? '—' }}</td>
                <td>
                    <div class="row-actions">
                        <a href="{{ route('bendahara.siswa.show', $item) }}">Detail</a>
                        <a href="{{ route('bendahara.siswa.edit', $item) }}">Edit</a>
                        @if ($item->status === 'aktif' && !$item->user_id)
                            <form action="{{ route('bendahara.siswa.invite', $item) }}" method="POST" onsubmit="return confirm('Buat tautan undangan satu kali untuk mahasiswa ini? Tautan sebelumnya akan kedaluwarsa.');">
                                @csrf
                                <button type="submit">Buat undangan</button>
                            </form>
                        @elseif ($item->user_id)
                            <span class="student-account-linked">Akun terhubung</span>
                        @endif
                        <form action="{{ route('bendahara.siswa.destroy', $item) }}" method="POST" onsubmit="return confirm('Hapus data mahasiswa ini?')">@csrf @method('DELETE')<button type="submit">Hapus</button></form>
                    </div>
                </td>
            </tr>
        @empty
            <tr><td colspan="6"><div class="empty-state"><strong>Belum ada data mahasiswa</strong><span>@if (request()->anyFilled(['search', 'kelas_id', 'status']))Coba ubah kata kunci atau filter.@elseTambahkan mahasiswa untuk memulai pencatatan keuangan kelas.@endif</span><a class="button button-light button-small" href="{{ route('bendahara.siswa.create') }}">Tambah mahasiswa</a></div></td></tr>
        @endforelse
        </tbody>
    </table></div>
    <div class="pagination-wrap">{{ $siswa->links() }}</div>
</section>
@if (session('student_invitation_url'))
    <script>
        document.getElementById('copy-student-invitation').addEventListener('click', async function () {
            const input = document.getElementById('student-invitation-url');
            const feedback = document.getElementById('student-invitation-copy-feedback');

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
