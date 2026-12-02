<?php

namespace App\Http\Controllers;

use App\Models\Tabungan;

class MahasiswaDashboardController extends Controller
{
    public function index()
    {
        $user = auth()->user();

        // Ambil data siswa yang terhubung dengan akun login
        $siswa = $user->siswa()->with('kelas')->first();

        if (!$siswa) {
            abort(403, 'Akun ini belum terhubung dengan data mahasiswa.');
        }

        // Riwayat 10 transaksi terakhir milik siswa
        $transaksi = $siswa->transaksi()
            ->with(['kategori', 'tabungan'])
            ->where('status', 'valid')
            ->orderBy('tanggal_transaksi', 'desc')
            ->limit(10)
            ->get();

        // Tagihan yang belum lunas
        $tagihan = $siswa->tagihan()
            ->whereIn('status', ['belum_bayar', 'sebagian'])
            ->latest()
            ->get();

        // Total kas pribadi: pemasukan dikurangi pengeluaran
        $totalKas = $siswa->transaksi()
            ->where('status', 'valid')
            ->where('sumber', 'kas_harian')
            ->selectRaw("
                COALESCE(SUM(
                    CASE
                        WHEN jenis = 'pemasukan' THEN nominal
                        WHEN jenis = 'pengeluaran' THEN -nominal
                        ELSE 0
                    END
                ), 0) as total
            ")
            ->value('total');

        $programs = Tabungan::query()
            ->where('status', 'aktif')
            ->orderBy('nama_program')
            ->get()
            ->each(function (Tabungan $program) use ($siswa) {
                $program->saldo_mahasiswa = (float) $siswa->transaksi()
                    ->where('status', 'valid')
                    ->where('tabungan_id', $program->id)
                    ->selectRaw("
                        COALESCE(SUM(
                            CASE
                                WHEN jenis = 'pemasukan' THEN nominal
                                WHEN jenis = 'pengeluaran' THEN -nominal
                                ELSE 0
                            END
                        ), 0) as total
                    ")
                    ->value('total');
                $target = (float) ($program->target_per_siswa ?? 0);
                $program->progres_mahasiswa = $target > 0
                    ? min(100, (int) round($program->saldo_mahasiswa / $target * 100))
                    : 0;
            });

        return view('siswa.dashboard', compact(
            'siswa',
            'transaksi',
            'tagihan',
            'totalKas',
            'programs'
        ));
    }
}