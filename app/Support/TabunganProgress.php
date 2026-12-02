<?php

namespace App\Support;

use App\Models\Siswa;
use App\Models\Tabungan;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class TabunganProgress
{
    public function forProgram(Tabungan $program): array
    {
        $setoranSiswa = DB::table('transaksi')
            ->select('siswa_id')
            ->where('kelas_id', $program->kelas_id)
            ->where('tabungan_id', $program->id)
            ->where('status', 'valid')
            ->whereNotNull('siswa_id')
            ->selectRaw("SUM(CASE WHEN jenis = 'pemasukan' THEN nominal ELSE -nominal END) as terkumpul")
            ->selectRaw('COUNT(*) as jumlah_setoran')
            ->groupBy('siswa_id');

        $mahasiswa = Siswa::query()
            ->leftJoinSub($setoranSiswa, 'setoran', function ($join) {
                $join->on('siswa.id', '=', 'setoran.siswa_id');
            })
            ->where('siswa.status', 'aktif')
            ->orderBy('siswa.nama_siswa')
            ->get([
                'siswa.id',
                'siswa.nama_siswa',
                'siswa.nis',
                'setoran.terkumpul',
                'setoran.jumlah_setoran',
            ]);

        $totalTerkumpul = DB::table('transaksi')
            ->where('kelas_id', $program->kelas_id)
            ->where('tabungan_id', $program->id)
            ->where('status', 'valid')
            ->selectRaw("COALESCE(SUM(CASE WHEN jenis = 'pemasukan' THEN nominal ELSE -nominal END), 0) as total")
            ->value('total');

        return [
            'total' => (float) $totalTerkumpul,
            'mahasiswa' => $mahasiswa,
        ];
    }

    public function shortfalls(Collection $mahasiswa, float $targetPerMahasiswa): Collection
    {
        if ($targetPerMahasiswa <= 0) {
            return collect();
        }

        return $mahasiswa
            ->filter(fn ($item) => (float) ($item->terkumpul ?? 0) < $targetPerMahasiswa)
            ->each(function ($item) use ($targetPerMahasiswa) {
                $item->sisa_target = max(0, $targetPerMahasiswa - (float) ($item->terkumpul ?? 0));
            })
            ->values();
    }
}
