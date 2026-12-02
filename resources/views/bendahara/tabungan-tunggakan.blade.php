<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Daftar Tunggakan {{ $program?->nama_program ?? 'Program Tabungan' }}</title>
    <style>
        body { margin: 32px auto; max-width: 1000px; padding: 0 24px; color: #202124; font: 14px Arial, sans-serif; }
        header { display: flex; justify-content: space-between; align-items: flex-start; gap: 20px; margin-bottom: 24px; }
        h1 { margin: 0 0 8px; font-size: 24px; }
        p { margin: 4px 0; color: #555; }
        button, a { padding: 10px 15px; border: 1px solid #2f7d45; border-radius: 7px; background: #2f7d45; color: #fff; font: inherit; font-weight: 700; text-decoration: none; cursor: pointer; }
        button:hover, a:hover { background: #27683a; }
        a { display: inline-block; border-color: #cfe2d3; background: #f8fcf8; color: #315e40; }
        a:hover { background: #eaf5ec; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 10px 12px; border: 1px solid #ddd; text-align: left; }
        th { background: #f3f4f3; }
        .right { text-align: right; white-space: nowrap; }
        .empty { padding: 24px; border: 1px solid #ddd; text-align: center; }
        @media print {
            @page { margin: 18mm; }
            body { max-width: none; margin: 0; padding: 0; font-size: 11pt; }
            .no-print { display: none !important; }
            .table-wrap { overflow: visible; }
            tr { break-inside: avoid; }
        }
    </style>
</head>
<body>
    <header>
        <div>
            <h1>Daftar Tunggakan {{ $program?->nama_program ?? 'Program Tabungan' }}</h1>
            @if ($program)
                <p>Target per mahasiswa: {{ $targetPerMahasiswa > 0 ? 'Rp'.number_format($targetPerMahasiswa, 0, ',', '.') : 'belum ditentukan' }}</p>
                <p>{{ $mahasiswaBelumLunas->count() }} mahasiswa belum lunas · Dicetak {{ now()->locale('id')->translatedFormat('d F Y') }}</p>
            @endif
        </div>
        <div class="no-print">
            <button type="button" onclick="window.print()">Cetak / Simpan PDF</button>
            <a href="{{ route('bendahara.dashboard') }}">Kembali</a>
        </div>
    </header>
    @if ($programs->isEmpty())
        <p class="empty">Belum ada program tabungan aktif. <a href="{{ route('bendahara.program-tabungan.index') }}">Kelola program tabungan</a></p>
    @elseif ($programs->count() > 1)
        <form class="no-print" action="{{ route('bendahara.tabungan.tunggakan') }}" method="GET">
            <label>Pilih program:
                <select name="program_id">
                    @foreach ($programs as $item)
                        <option value="{{ $item->id }}" @selected($item->id === $program->id)>{{ $item->nama_program }}</option>
                    @endforeach
                </select>
            </label>
            <button type="submit">Tampilkan</button>
        </form>
    @endif
    @if ($program && $targetPerMahasiswa <= 0)
        <p class="empty">Target per mahasiswa untuk program ini belum ditentukan.</p>
    @elseif ($program && $mahasiswaBelumLunas->isEmpty())
        <p class="empty">Semua mahasiswa telah mencapai target {{ $program->nama_program }}.</p>
    @else
        @if ($program)
        <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>No.</th>
                    <th>Nama mahasiswa</th>
                    <th>NIS</th>
                    <th class="right">Terkumpul</th>
                    <th class="right">Target per mahasiswa</th>
                    <th class="right">Kekurangan</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($mahasiswaBelumLunas as $index => $mahasiswa)
                    <tr>
                        <td>{{ $index + 1 }}</td>
                        <td>{{ $mahasiswa->nama_siswa }}</td>
                        <td>{{ $mahasiswa->nis }}</td>
                        <td class="right">Rp{{ number_format($mahasiswa->terkumpul ?? 0, 0, ',', '.') }}</td>
                        <td class="right">Rp{{ number_format($targetPerMahasiswa, 0, ',', '.') }}</td>
                        <td class="right">−Rp{{ number_format($mahasiswa->sisa_target, 0, ',', '.') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        </div>
        @endif
    @endif
</body>
</html>
