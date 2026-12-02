@if ($errors->any())
    <div class="flash-message flash-error">
        <strong>Periksa kembali data yang dimasukkan.</strong>
        <ul class="form-errors">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    </div>
@endif

<div class="form-grid">
    <div class="form-section-title"><strong>Identitas mahasiswa</strong><span>Informasi utama untuk mengenali mahasiswa.</span></div>
    <label class="form-field"><span>Nama lengkap mahasiswa <b>*</b></span><input class="field-control" type="text" name="nama_siswa" value="{{ old('nama_siswa', $siswa->nama_siswa ?? '') }}" required>@error('nama_siswa')<small class="field-error">{{ $message }}</small>@enderror</label>
    <label class="form-field"><span>Nomor induk (NIS) <b>*</b></span><input class="field-control" type="text" name="nis" value="{{ old('nis', $siswa->nis ?? '') }}" required>@error('nis')<small class="field-error">{{ $message }}</small>@enderror</label>
    <label class="form-field"><span>Nomor WhatsApp mahasiswa</span><input class="field-control" type="tel" name="no_hp_siswa" value="{{ old('no_hp_siswa', $siswa->no_hp_siswa ?? '') }}">@error('no_hp_siswa')<small class="field-error">{{ $message }}</small>@enderror</label>
    <label class="form-field"><span>Jenis kelamin <b>*</b></span><select class="field-control" name="jenis_kelamin" required><option value="">Pilih jenis kelamin</option><option value="Laki-laki" @selected(old('jenis_kelamin', $siswa->jenis_kelamin ?? '') === 'Laki-laki')>Laki-laki</option><option value="Perempuan" @selected(old('jenis_kelamin', $siswa->jenis_kelamin ?? '') === 'Perempuan')>Perempuan</option></select>@error('jenis_kelamin')<small class="field-error">{{ $message }}</small>@enderror</label>
    <label class="form-field"><span>Kelas</span><input class="field-control" type="text" value="{{ $kelas->nama_kelas }}" readonly></label>

    <div class="form-section-title"><strong>Informasi orang tua / wali (opsional)</strong><span>Boleh dikosongkan dan dilengkapi nanti.</span></div>
    <label class="form-field"><span>Nama orang tua / wali</span><input class="field-control" type="text" name="nama_wali" value="{{ old('nama_wali', $siswa->nama_wali ?? '') }}">@error('nama_wali')<small class="field-error">{{ $message }}</small>@enderror</label>
    <label class="form-field"><span>Nomor WhatsApp orang tua / wali</span><input class="field-control" type="tel" name="no_hp_wali" value="{{ old('no_hp_wali', $siswa->no_hp_wali ?? '') }}">@error('no_hp_wali')<small class="field-error">{{ $message }}</small>@enderror</label>
</div>
<div class="form-actions"><span class="muted">Pastikan data mahasiswa sudah benar sebelum disimpan.</span><div><a class="button button-light" href="{{ route('bendahara.siswa.index') }}">Batal</a><button class="button button-dark" type="submit">{{ isset($siswa) ? 'Simpan perubahan' : 'Simpan mahasiswa' }}</button></div></div>
