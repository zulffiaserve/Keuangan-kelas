@extends('layouts.app')
@section('title', 'Impor Daftar Mahasiswa')
@section('breadcrumb', 'Data mahasiswa · Impor')
@section('content')
<div class="page-heading">
    <div><p class="eyebrow">DATA MAHASISWA</p><h1>Impor Daftar Mahasiswa</h1><p>Unggah file Excel atau salin beberapa baris lalu tempel sekaligus.</p></div>
    <div class="heading-actions"><a class="button button-light" href="{{ route('bendahara.siswa.index') }}">← Kembali ke data mahasiswa</a></div>
</div>
<section class="card form-card">
    @if ($errors->any())
        <div class="flash-message flash-error">
            <strong>Daftar belum diimpor. Perbaiki kesalahan berikut:</strong>
            <ul class="form-errors">
                @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
            </ul>
        </div>
    @endif
    <form action="{{ route('bendahara.siswa.import.store') }}" method="POST" enctype="multipart/form-data">
        @csrf
        <div class="form-section-title">
            <strong>Format data</strong>
            <span>Gunakan urutan kolom berikut untuk file Excel atau data yang ditempel. Setiap baris berisi satu mahasiswa.</span>
        </div>
        <div class="table-wrap">
            <table class="data-table">
                <thead><tr><th>Nama</th><th>NIS</th><th>Jenis kelamin</th><th>Kelas</th><th>No. HP mahasiswa (opsional)</th><th>Nama wali (opsional)</th><th>No. HP wali (opsional)</th></tr></thead>
                <tbody><tr><td>Alya Putri</td><td>24001</td><td>Perempuan</td><td>{{ $kelasTersedia->first() }}</td><td>08123456789</td><td>Budi</td><td>08123456780</td></tr></tbody>
            </table>
        </div>
        <p class="page-hint">Jenis kelamin harus “Laki-laki” atau “Perempuan”. Nama kelas harus sama dengan kelas yang tersedia: {{ $kelasTersedia->isNotEmpty() ? $kelasTersedia->implode(', ') : 'belum ada kelas terdaftar' }}. Baris judul kolom boleh disertakan. Atur kolom NIS sebagai teks di Excel agar angka nol di depan tidak hilang. Maksimal 500 mahasiswa per impor.</p>
        <label class="form-field form-field-wide">
            <span>Pilih file Excel (.xlsx atau .xls)</span>
            <input class="field-control" type="file" name="file" accept=".xlsx,.xls">
            <small class="muted">Ukuran file maksimal 5 MB. Data dibaca dari lembar kerja pertama.</small>
            @error('file')<small class="field-error">{{ $message }}</small>@enderror
        </label>
        <p class="page-hint">Atau, tempel data dari Excel. Jika mengetik atau menempel dengan pemisah spasi, gunakan urutan Nama, NIS, Jenis kelamin, lalu nama kelas; nama kelas dicocokkan tanpa membedakan spasi.</p>
        <label class="form-field form-field-wide">
            <span>Data mahasiswa</span>
            <textarea class="field-control" name="daftar_siswa" rows="12" placeholder="Nama&#9;NIS&#9;Jenis kelamin&#9;Kelas&#10;Alya Putri&#9;24001&#9;Perempuan&#9;{{ $kelasTersedia->first() }}">{{ old('daftar_siswa') }}</textarea>
            @error('daftar_siswa')<small class="field-error">{{ $message }}</small>@enderror
        </label>
        <div class="form-actions">
            <span class="muted">NIS duplikat atau kelas yang tidak dikenal akan ditandai; tidak ada mahasiswa yang disimpan sampai seluruh daftar valid.</span>
            <div><a class="button button-light" href="{{ route('bendahara.siswa.index') }}">Batal</a><button class="button button-dark" type="submit">Periksa dan impor mahasiswa</button></div>
        </div>
    </form>
</section>
@endsection
