
<div class="space-y-4">

    <div>
        <label class="block mb-1 font-medium">Nama Mahasiswa</label>
        <select name="siswa_id" class="w-full border-gray-300 rounded-md shadow-sm">
            <option value="">Kas kelas / tidak terkait mahasiswa</option>

            @foreach ($siswa as $item)
                <option value="{{ $item->id }}"
                    @selected(old('siswa_id', $transaksi->siswa_id ?? '') == $item->id)>
                    {{ $item->nama_siswa }}
                </option>
            @endforeach
        </select>
        @error('siswa_id')
            <p class="text-red-600 text-sm">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label class="block mb-1 font-medium">Kategori</label>
        <select name="kategori_id" required
                class="w-full border-gray-300 rounded-md shadow-sm">
            <option value="">-- Pilih Kategori --</option>

            @foreach ($kategori as $item)
                <option value="{{ $item->id }}"
                    @selected(old('kategori_id', $transaksi->kategori_id ?? '') == $item->id)>
                    {{ $item->nama_kategori === 'Tabungan Field Trip' ? 'Tabungan' : $item->nama_kategori }}
                </option>
            @endforeach
        </select>
        @error('kategori_id')
            <p class="text-red-600 text-sm">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label class="block mb-1 font-medium">Jenis Transaksi</label>
        <select name="jenis" required
                class="w-full border-gray-300 rounded-md shadow-sm">
            <option value="">-- Pilih Jenis --</option>
            <option value="pemasukan"
                @selected(old('jenis', $transaksi->jenis ?? '') == 'pemasukan')>
                Pemasukan
            </option>
            <option value="pengeluaran"
                @selected(old('jenis', $transaksi->jenis ?? '') == 'pengeluaran')>
                Pengeluaran
            </option>
        </select>
        @error('jenis')
            <p class="text-red-600 text-sm">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label class="block mb-1 font-medium">Tujuan / Program Tabungan</label>
        <select name="tabungan_id"
                class="w-full border-gray-300 rounded-md shadow-sm">
            <option value=""
                @selected(old('tabungan_id', $transaksi->tabungan_id ?? '') == '')>
                Kas Harian
            </option>
            @foreach ($programs as $program)
                <option value="{{ $program->id }}"
                    @selected((string) old('tabungan_id', $transaksi->tabungan_id ?? '') === (string) $program->id)>
                    {{ $program->nama_program }}
                </option>
            @endforeach
        </select>
        @error('tabungan_id')
            <p class="text-red-600 text-sm">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label class="block mb-1 font-medium">Nominal (ribuan Rp)</label>
        <input type="number" name="nominal" min="1" step="1" required
               value="{{ old('nominal', $transaksi->exists ? (int) round(((float) $transaksi->nominal) / 1000) : '') }}"
               class="w-full border-gray-300 rounded-md shadow-sm">
        <p class="text-sm text-gray-500">Contoh: isi 20 untuk mencatat Rp20.000.</p>
        @error('nominal')
            <p class="text-red-600 text-sm">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label class="block mb-1 font-medium">Tanggal Transaksi</label>
        <input type="datetime-local" name="tanggal_transaksi" required
               value="{{ old('tanggal_transaksi', $transaksi->tanggal_transaksi?->format('Y-m-d\TH:i') ?? now()->format('Y-m-d\TH:i')) }}"
               class="w-full border-gray-300 rounded-md shadow-sm">
        @error('tanggal_transaksi')
            <p class="text-red-600 text-sm">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label class="block mb-1 font-medium">Metode Pembayaran</label>
        <select name="metode" required
                class="w-full border-gray-300 rounded-md shadow-sm">
            @foreach (['tunai' => 'Tunai', 'transfer' => 'Transfer', 'qris' => 'QRIS'] as $value => $label)
                <option value="{{ $value }}"
                    @selected(old('metode', $transaksi->metode ?? 'tunai') == $value)>
                    {{ $label }}
                </option>
            @endforeach
        </select>
        @error('metode')
            <p class="text-red-600 text-sm">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label class="block mb-1 font-medium">Keterangan</label>
        <textarea name="keterangan" rows="3"
                  class="w-full border-gray-300 rounded-md shadow-sm">{{ old('keterangan', $transaksi->keterangan ?? '') }}</textarea>
        @error('keterangan')
            <p class="text-red-600 text-sm">{{ $message }}</p>
        @enderror
    </div>

</div>
