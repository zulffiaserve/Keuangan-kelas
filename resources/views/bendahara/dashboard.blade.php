<x-app-layout>
    <div class="page-heading">
        <div><p class="eyebrow">RUANG KERJA · {{ now()->format('Y') }}</p><h1>Ringkasan keuangan</h1><p>Pantau kas harian dan tabungan kelas dalam satu tempat.</p></div>
        <a class="button button-dark" href="{{ route('bendahara.transaksi.create') }}"><span>＋</span> Input pembayaran</a>
    </div>

    <section class="wallet-grid">
        <article class="card wallet-card">
            <div class="card-label"><span class="label-icon">▤</span>Kas Kelas <span class="muted push-right">Dompet operasional</span></div>
            <strong class="wallet-amount">Rp{{ number_format($kasHarian, 0, ',', '.') }}</strong>
            <p class="muted">Saldo kas kelas saat ini</p>
            <div class="wallet-foot"><span>↙ &nbsp; Pemasukan dan pengeluaran tercatat</span><a href="{{ route('bendahara.transaksi.index') }}">Buku besar →</a></div>
        </article>
        <article class="card wallet-card">
            @if ($programTabungan)
                <div class="card-label"><span class="label-icon">◇</span>{{ $programTabungan->nama_program }} <span class="muted push-right">Program tabungan</span></div>
                @if ($programs->count() > 1)
                    <form class="target-form" method="GET" action="{{ route('bendahara.dashboard') }}">
                        <label>Lihat program
                            <select name="program_id" class="field-control">
                                @foreach ($programs as $program)
                                    <option value="{{ $program->id }}" @selected($program->id === $programTabungan->id)>{{ $program->nama_program }}</option>
                                @endforeach
                            </select>
                        </label>
                        <button class="button button-light button-small" type="submit">Tampilkan</button>
                    </form>
                @endif
                <strong class="wallet-amount">Rp{{ number_format($totalTabungan, 0, ',', '.') }}</strong>
                <p class="muted">Saldo yang terkumpul pada program ini</p>
                <div class="progress-track"><span style="width: {{ $progresTabungan }}%"></span></div>
                <div class="wallet-foot"><span>{{ $targetTabungan > 0 ? $progresTabungan.'% dari target Rp'.number_format($targetTabungan, 0, ',', '.') : 'Target total belum ditentukan' }}</span><a href="{{ route('bendahara.tabungan', ['program_id' => $programTabungan->id]) }}">Lihat progres →</a></div>
            @else
                <div class="card-label"><span class="label-icon">◇</span>Program tabungan</div>
                <p class="muted">Belum ada program tabungan aktif di kelas ini.</p>
                <a class="button button-primary button-small" href="{{ route('bendahara.program-tabungan.create') }}">Tambah program tabungan</a>
            @endif
        </article>
    </section>

    <section class="metric-grid">
        <article class="card metric-card"><div class="metric-top"><span>Total dana dikelola</span><span class="metric-icon">▤</span></div><strong>Rp{{ number_format($kasHarian + $totalTabungan, 0, ',', '.') }}</strong><small>Kas harian dan program terpilih</small></article>
        <article class="card metric-card"><div class="metric-top"><span>Transaksi minggu ini</span><span class="metric-icon">◷</span></div><strong>{{ $transaksiMingguIni }} <small class="metric-unit">transaksi</small></strong><small>Aktivitas keuangan kelas</small></article>
        <article class="card metric-card"><div class="metric-top"><span>Mahasiswa lunas</span><span class="metric-icon">◉</span></div><strong>{{ $siswaLunas }} <small class="metric-unit">mahasiswa</small></strong><small>Dari {{ $totalSiswa }} mahasiswa aktif</small></article>
        <article class="card metric-card"><div class="metric-top"><span>Mahasiswa aktif</span><span class="metric-icon">⚑</span></div><strong>{{ $totalSiswa }} <small class="metric-unit">mahasiswa</small></strong><small>Terdaftar di kelas</small></article>
    </section>

    <section class="card table-card pending-payments" x-data="{ previewUrl: null }" x-on:keydown.escape.window="previewUrl = null">
        <div class="section-heading"><div><h2>Pembayaran menunggu verifikasi</h2><p>{{ $transaksiPending->count() }} pembayaran perlu ditinjau sebelum masuk ke saldo.</p></div></div>
        <div class="table-wrap">
            <table class="data-table">
                <thead><tr><th>Mahasiswa</th><th>Tujuan</th><th>Metode</th><th>Tanggal</th><th class="align-right">Nominal</th><th>Bukti</th><th class="align-right">Verifikasi</th></tr></thead>
                <tbody>
                @forelse ($transaksiPending as $item)
                    <tr>
                        <td><strong>{{ $item->siswa->nama_siswa ?? 'Mahasiswa tidak tersedia' }}</strong><small class="table-subtext">NIS {{ $item->siswa->nis ?? '—' }}</small></td>
                        <td>{{ $item->tabungan?->nama_program ?? ($item->sumber === 'kas_harian' ? 'Kas Harian' : 'Tabungan') }}</td>
                        <td>{{ $item->metode_pembayaran === 'qris' ? 'QRIS' : 'Transfer '.$item->tujuan_bank }}</td>
                        <td>{{ $item->tanggal_transaksi->locale('id')->translatedFormat('d M Y · H.i') }}</td>
                        <td class="align-right amount">Rp{{ number_format($item->nominal, 0, ',', '.') }}</td>
                        <td><button class="button button-light button-small proof-preview-trigger" type="button" x-on:click="previewUrl = @js(route('bendahara.transaksi.bukti', $item))">Pratinjau bukti</button></td>
                        <td><div class="pending-actions">
                            <form action="{{ route('bendahara.transaksi.approve', $item) }}" method="POST">@csrf @method('PATCH')<button class="button button-primary button-small" type="submit">Setujui (Valid)</button></form>
                            <form action="{{ route('bendahara.transaksi.reject', $item) }}" method="POST" onsubmit="return confirm('Tolak pembayaran ini?')">@csrf @method('PATCH')<button class="button button-danger button-small" type="submit">Tolak</button></form>
                        </div></td>
                    </tr>
                @empty
                    <tr><td colspan="7"><div class="empty-state"><strong>Tidak ada pembayaran pending</strong><span>Pengajuan pembayaran mandiri mahasiswa akan muncul di sini.</span></div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="proof-preview-modal" x-show="previewUrl" x-cloak x-transition.opacity x-on:click.self="previewUrl = null" role="presentation">
            <section class="proof-preview-dialog" role="dialog" aria-modal="true" aria-labelledby="proof-preview-title" x-effect="if (previewUrl) $nextTick(() => $refs.proofClose.focus())">
                <header class="proof-preview-header">
                    <h2 id="proof-preview-title">Pratinjau bukti pembayaran</h2>
                    <button class="button button-light" type="button" x-ref="proofClose" x-on:click="previewUrl = null">Tutup</button>
                </header>
                <img class="proof-preview-image" x-bind:src="previewUrl" alt="Bukti pembayaran mahasiswa">
                <a class="proof-preview-link" x-bind:href="previewUrl" target="_blank" rel="noopener">Buka gambar di tab baru</a>
            </section>
        </div>
    </section>

    <section class="dashboard-columns">
        <article class="card table-card">
            <div class="section-heading"><div><h2>Transaksi terbaru</h2><p>Catatan dari kedua dompet kelas</p></div><a class="text-link" href="{{ route('bendahara.transaksi.index') }}">Lihat semua &nbsp;→</a></div>
            <div class="table-wrap">
                <table class="data-table">
                    <thead><tr><th>Transaksi</th><th>Waktu</th><th class="align-right">Nominal</th></tr></thead>
                    <tbody>
                    @forelse ($transaksiTerbaru as $item)
                        <tr>
                            <td><div class="person-cell"><span class="mini-icon">{{ $item->jenis === 'pemasukan' ? '↙' : '↗' }}</span><span><strong>{{ $item->siswa->nama_siswa ?? ($item->kategori->nama_kategori ?? 'Kas kelas') }}</strong><small>{{ $item->tabungan?->nama_program ?? ($item->sumber === 'kas_harian' ? 'Kas Harian' : 'Tabungan') }}</small></span></div></td>
                            <td class="muted">{{ $item->tanggal_transaksi->locale('id')->translatedFormat('d M · H.i') }}</td>
                            <td class="align-right amount {{ $item->jenis === 'pemasukan' ? 'amount-in' : 'amount-out' }}">{{ $item->jenis === 'pemasukan' ? '+' : '−' }}Rp{{ number_format($item->nominal, 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3"><div class="empty-state"><strong>Belum ada transaksi</strong><span>Transaksi yang dicatat akan muncul di sini.</span><a class="button button-light button-small" href="{{ route('bendahara.transaksi.create') }}">Catat transaksi</a></div></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </article>
        <aside class="right-stack">
            <article class="card follow-up-card">
                <div class="section-heading compact"><div><h2>Perlu ditindaklanjuti</h2><p>{{ $jumlahSiswaBelumLunas }} mahasiswa belum lunas · total kurang Rp{{ number_format($totalKekurangan, 0, ',', '.') }}</p></div><span class="metric-icon">♧</span></div>
                @forelse ($siswaBelumLunas->take(3) as $item)
                    <div class="due-row"><span><strong>{{ $item->nama_siswa }}</strong><small>Terkumpul Rp{{ number_format($item->terkumpul ?? 0, 0, ',', '.') }}</small></span><strong>−Rp{{ number_format($item->sisa_target, 0, ',', '.') }}</strong></div>
                @empty
                    @if (!$programTabungan)
                        <p class="muted">Belum ada program tabungan aktif.</p>
                    @elseif ($targetPerMahasiswa <= 0)
                        <p class="muted">Target per mahasiswa untuk program ini belum ditentukan.</p>
                    @else
                        <p class="muted">Semua mahasiswa telah mencapai target {{ $programTabungan->nama_program }}.</p>
                    @endif
                @endforelse
                @if ($jumlahSiswaBelumLunas > 3)
                    <p class="muted">Dan {{ $jumlahSiswaBelumLunas - 3 }} mahasiswa lainnya.</p>
                @endif
                @if ($programTabungan && $targetPerMahasiswa > 0)
                    <a class="button button-primary button-small full-button" href="{{ route('bendahara.tabungan.tunggakan', ['program_id' => $programTabungan->id]) }}">Cetak / Simpan daftar sebagai PDF</a>
                @endif
            </article>
            <article class="note-card"><span class="eyebrow">PERIODE AKTIF</span><h3>{{ now()->locale('id')->translatedFormat('F Y') }}</h3><p>Ringkasan transaksi hanya menghitung catatan yang berstatus valid.</p><a class="text-link" href="{{ route('bendahara.laporan') }}">Buka laporan keuangan →</a></article>
        </aside>
    </section>
</x-app-layout>
