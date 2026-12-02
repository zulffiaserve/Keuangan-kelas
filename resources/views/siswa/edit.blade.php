@extends('layouts.app')
@section('title', 'Edit Mahasiswa')
@section('breadcrumb', 'Data mahasiswa · Edit')
@section('content')
<div class="page-heading"><div><p class="eyebrow">DATA MAHASISWA · {{ $siswa->nis }}</p><h1>Edit Data Mahasiswa</h1><p>Perbarui informasi {{ $siswa->nama_siswa }}.</p></div><div class="heading-actions"><a class="button button-light" href="{{ route('bendahara.dashboard') }}">← Kembali ke halaman utama</a></div></div>
<section class="card form-card"><form action="{{ route('bendahara.siswa.update', $siswa) }}" method="POST">@csrf @method('PUT') @include('siswa.form')</form></section>
@endsection
