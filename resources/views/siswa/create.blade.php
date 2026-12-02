@extends('layouts.app')
@section('title', 'Tambah Mahasiswa')
@section('breadcrumb', 'Data mahasiswa · Tambah mahasiswa')
@section('content')
<div class="page-heading"><div><p class="eyebrow">DATA MAHASISWA</p><h1>Tambah Mahasiswa</h1><p>Masukkan identitas mahasiswa dan kontak orang tua atau wali.</p></div><div class="heading-actions"><a class="button button-light" href="{{ route('bendahara.dashboard') }}">← Kembali ke halaman utama</a></div></div>
<section class="card form-card"><form action="{{ route('bendahara.siswa.store') }}" method="POST">@csrf @include('siswa.form')</form></section>
@endsection
