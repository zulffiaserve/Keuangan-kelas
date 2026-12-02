<?php

namespace App\Http\Controllers;

use App\Models\Kategori;
use App\Models\Kelas;
use App\Models\Siswa;
use App\Models\Tabungan;
use App\Models\Transaksi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

class PembayaranSiswaController extends Controller
{
    public function create(): View
    {
        $siswa = Siswa::query()
            ->where('user_id', auth()->id())
            ->where('status', 'aktif')
            ->orderBy('nama_siswa')
            ->get();
        $programs = Tabungan::query()
            ->where('status', 'aktif')
            ->orderBy('nama_program')
            ->get();
        $kelas = auth()->user()->kelas;
        abort_unless($kelas, 403, 'Akun ini belum terhubung dengan kelas.');
        $qrisAvailable = $this->qrisAvailable($kelas);
        $qrisUrl = $qrisAvailable ? route('pembayaran.qris') : null;
        $banks = $kelas->rekening_tujuan ?? [];
        $bankAvailable = collect($banks)->contains(fn ($bank) => ! empty($bank['number']));
        $defaultMethod = old(
            'metode_pembayaran',
            $qrisAvailable ? 'qris' : ($bankAvailable ? 'transfer_bank' : 'qris')
        );

        return view('pembayaran.bayar', compact(
            'siswa',
            'programs',
            'qrisAvailable',
            'qrisUrl',
            'banks',
            'bankAvailable',
            'defaultMethod'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $method = $request->input('metode_pembayaran');
        $kelas = $request->user()->kelas;
        abort_unless($kelas, 403, 'Akun ini belum terhubung dengan kelas.');
        $banks = $kelas->rekening_tujuan ?? [];
        $bankNames = collect($banks)
            ->filter(fn ($bank) => ! empty($bank['number']))
            ->pluck('name')
            ->all();
        $data = $request->validate([
            'siswa_id' => [
                'required',
                Rule::exists('siswa', 'id')->where(
                    fn ($query) => $query
                        ->where('user_id', $request->user()->id)
                        ->where('status', 'aktif')
                        ->where('kelas_id', $request->user()->kelas_id)
                ),
            ],
            'tabungan_id' => [
                'nullable',
                'integer',
                Rule::exists('tabungan', 'id')->where(
                    fn ($query) => $query
                        ->where('kelas_id', $request->user()->kelas_id)
                        ->where('status', 'aktif')
                ),
            ],
            'metode_pembayaran' => ['required', Rule::in(['qris', 'transfer_bank'])],
            'tujuan_bank' => [
                'required',
                Rule::in($method === 'qris' ? ['QRIS'] : $bankNames),
            ],
            'nominal' => ['required', 'numeric', 'min:1000', 'max:999999999999.99'],
            'bukti_transfer' => ['required', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
        ]);

        if ($method === 'qris') {
            if (! $this->qrisAvailable($kelas)) {
                return back()->withInput()->with('error', 'QRIS belum tersedia. Silakan hubungi bendahara.');
            }
        } elseif (! collect($banks)->contains(
            fn ($bank) => $bank['name'] === $data['tujuan_bank'] && ! empty($bank['number'])
        )) {
            return back()->withInput()->with('error', 'Nomor rekening tujuan belum dikonfigurasi. Silakan hubungi bendahara.');
        }

        $tabunganId = $data['tabungan_id'] ?? null;
        $kategoriName = ! $tabunganId
            ? 'Iuran Kas Kelas'
            : 'Tabungan Field Trip';
        $kategori = Kategori::query()
            ->where('nama_kategori', $kategoriName)
            ->where('is_active', true)
            ->first();

        if (! $kategori) {
            return back()->withInput()->with('error', 'Kategori pembayaran belum tersedia. Silakan hubungi bendahara.');
        }

        $proofPath = $request->file('bukti_transfer')->store('bukti_transfer/'.$kelas->id, 'public');
        if (! $proofPath) {
            return back()->withInput()->with('error', 'Bukti pembayaran gagal disimpan. Silakan coba lagi.');
        }

        try {
            DB::transaction(function () use ($data, $kategori, $proofPath, $request, $tabunganId) {
                Transaksi::create([
                    'kode_transaksi' => 'TRX-'.now()->format('YmdHis').'-'.strtoupper(Str::random(5)),
                    'siswa_id' => $data['siswa_id'],
                    'kategori_id' => $kategori->id,
                    'tabungan_id' => $tabunganId,
                    'user_id' => $request->user()->id,
                    'jenis' => 'pemasukan',
                    'sumber' => $tabunganId ? 'tabungan_field_trip' : 'kas_harian',
                    'nominal' => $data['nominal'],
                    'tanggal_transaksi' => now(),
                    'metode' => $data['metode_pembayaran'] === 'qris' ? 'qris' : 'transfer',
                    'metode_pembayaran' => $data['metode_pembayaran'],
                    'tujuan_bank' => $data['tujuan_bank'],
                    'bukti_transfer' => $proofPath,
                    'status' => 'pending',
                    'keterangan' => 'Pembayaran mandiri mahasiswa.',
                ]);
            });
        } catch (Throwable $exception) {
            Storage::disk('public')->delete($proofPath);
            throw $exception;
        }

        return redirect()
            ->route('pembayaran.form')
            ->with('success', 'Pembayaran berhasil dikirim dan sedang menunggu verifikasi bendahara.');
    }

    public function qris()
    {
        $kelas = auth()->user()->kelas;
        abort_unless($kelas, 403, 'Akun ini belum terhubung dengan kelas.');
        if ($kelas->qris_path) {
            abort_unless(
                Storage::disk('public')->exists($kelas->qris_path),
                404
            );

            return Storage::disk('public')->response($kelas->qris_path);
        }

        abort(404);
    }

    private function qrisAvailable(Kelas $kelas): bool
    {
        return (bool) ($kelas->qris_path && Storage::disk('public')->exists($kelas->qris_path));
    }
}
