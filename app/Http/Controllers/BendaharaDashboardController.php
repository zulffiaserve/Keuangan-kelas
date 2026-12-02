<?php

namespace App\Http\Controllers;

use App\Models\Siswa;
use App\Models\Tabungan;
use App\Models\Transaksi;
use App\Support\TabunganProgress;
use Illuminate\Support\Carbon;
use Illuminate\Http\Request;

class BendaharaDashboardController extends Controller
{
    public function index(Request $request, TabunganProgress $tabunganProgress)
    {
        $validTransactions = Transaksi::query()->where('status', 'valid');
        $kasHarian = (clone $validTransactions)
            ->where('sumber', 'kas_harian')
            ->selectRaw("COALESCE(SUM(CASE WHEN jenis = 'pemasukan' THEN nominal ELSE -nominal END), 0) as total")
            ->value('total');
        $programs = Tabungan::query()
            ->where('status', 'aktif')
            ->orderBy('nama_program')
            ->get();
        $requestedProgramId = $request->validate([
            'program_id' => ['nullable', 'integer'],
        ])['program_id'] ?? null;
        $programTabungan = $programs->firstWhere('id', (int) $requestedProgramId)
            ?? $programs->first();
        $programSummary = $programTabungan
            ? $tabunganProgress->forProgram($programTabungan)
            : ['total' => 0.0, 'mahasiswa' => collect()];
        $totalTabungan = $programSummary['total'];
        $targetTabungan = (float) ($programTabungan?->target_total ?? 0);
        $targetPerMahasiswa = (float) ($programTabungan?->target_per_siswa ?? 0);
        $progresTabungan = $targetTabungan > 0
            ? min(100, (int) round($totalTabungan / $targetTabungan * 100))
            : 0;

        $totalSiswa = Siswa::where('status', 'aktif')->count();
        $saldoMahasiswa = $programSummary['mahasiswa'];
        $siswaBelumLunas = $tabunganProgress->shortfalls($saldoMahasiswa, $targetPerMahasiswa);
        $jumlahSiswaBelumLunas = $siswaBelumLunas->count();
        $siswaLunas = $targetPerMahasiswa > 0
            ? $totalSiswa - $jumlahSiswaBelumLunas
            : 0;
        $totalKekurangan = $siswaBelumLunas->sum('sisa_target');
        $transaksiMingguIni = (clone $validTransactions)
            ->whereBetween('tanggal_transaksi', [
                Carbon::now()->startOfWeek(),
                Carbon::now()->endOfWeek(),
            ])
            ->count();
        $transaksiTerbaru = (clone $validTransactions)
            ->with(['siswa', 'kategori', 'tabungan'])
            ->latest('tanggal_transaksi')
            ->limit(6)
            ->get();
        $transaksiPending = Transaksi::query()
            ->with(['siswa', 'kategori', 'tabungan'])
            ->where('status', 'pending')
            ->latest('tanggal_transaksi')
            ->get();

        return view('bendahara.dashboard', compact(
            'kasHarian',
            'totalTabungan',
            'programs',
            'programTabungan',
            'targetTabungan',
            'targetPerMahasiswa',
            'progresTabungan',
            'totalSiswa',
            'siswaLunas',
            'siswaBelumLunas',
            'jumlahSiswaBelumLunas',
            'totalKekurangan',
            'transaksiMingguIni',
            'transaksiTerbaru',
            'transaksiPending'
        ));
    }
}
