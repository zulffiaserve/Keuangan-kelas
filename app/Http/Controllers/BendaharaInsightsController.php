<?php

namespace App\Http\Controllers;

use App\Models\Tabungan;
use App\Models\Transaksi;
use App\Support\TabunganProgress;
use Illuminate\Http\Request;

class BendaharaInsightsController extends Controller
{
    public function tabungan(Request $request, TabunganProgress $tabunganProgress)
    {
        $programs = Tabungan::query()
            ->where('status', 'aktif')
            ->orderBy('nama_program')
            ->get();
        $requestedProgramId = $request->validate([
            'program_id' => ['nullable', 'integer'],
        ])['program_id'] ?? null;
        $program = $programs->firstWhere('id', (int) $requestedProgramId)
            ?? $programs->first();
        $summary = $program
            ? $tabunganProgress->forProgram($program)
            : ['total' => 0.0, 'mahasiswa' => collect()];
        $mahasiswa = $summary['mahasiswa'];
        $totalTerkumpul = $summary['total'];
        $targetTotal = (float) ($program?->target_total ?? 0);
        $targetPerMahasiswa = (float) ($program?->target_per_siswa ?? 0);
        $persentase = $targetTotal > 0
            ? min(100, (int) round($totalTerkumpul / $targetTotal * 100))
            : 0;

        return view('bendahara.tabungan', compact(
            'programs',
            'program',
            'mahasiswa',
            'totalTerkumpul',
            'targetTotal',
            'targetPerMahasiswa',
            'persentase'
        ));
    }

    public function tunggakan(Request $request, TabunganProgress $tabunganProgress)
    {
        $programs = Tabungan::query()
            ->where('status', 'aktif')
            ->orderBy('nama_program')
            ->get();
        $requestedProgramId = $request->validate([
            'program_id' => ['nullable', 'integer'],
        ])['program_id'] ?? null;
        $program = $programs->firstWhere('id', (int) $requestedProgramId)
            ?? $programs->first();
        $targetPerMahasiswa = (float) ($program?->target_per_siswa ?? 0);
        $summary = $program
            ? $tabunganProgress->forProgram($program)
            : ['total' => 0.0, 'mahasiswa' => collect()];
        $mahasiswaBelumLunas = $tabunganProgress->shortfalls(
            $summary['mahasiswa'],
            $targetPerMahasiswa
        );

        return view('bendahara.tabungan-tunggakan', compact(
            'programs',
            'program',
            'mahasiswaBelumLunas',
            'targetPerMahasiswa'
        ));
    }

    public function laporan(Request $request)
    {
        $validated = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);
        $from = $validated['from'] ?? now()->startOfMonth()->toDateString();
        $to = $validated['to'] ?? now()->toDateString();
        $query = Transaksi::with(['siswa', 'kategori', 'tabungan'])
            ->where('status', 'valid')
            ->whereBetween('tanggal_transaksi', [$from.' 00:00:00', $to.' 23:59:59']);
        $pemasukan = (clone $query)->where('jenis', 'pemasukan')->sum('nominal');
        $pengeluaran = (clone $query)->where('jenis', 'pengeluaran')->sum('nominal');
        $saldoAwal = Transaksi::where('status', 'valid')
            ->where('tanggal_transaksi', '<', $from.' 00:00:00')
            ->selectRaw("COALESCE(SUM(CASE WHEN jenis = 'pemasukan' THEN nominal ELSE -nominal END), 0) as total")
            ->value('total');
        $transaksi = $query->latest('tanggal_transaksi')->paginate(15)->withQueryString();

        return view('bendahara.laporan', compact(
            'from',
            'to',
            'pemasukan',
            'pengeluaran',
            'saldoAwal',
            'transaksi'
        ));
    }
}
