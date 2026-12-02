<?php

namespace App\Http\Controllers;

use App\Models\Kategori;
use App\Models\Siswa;
use App\Models\Tabungan;
use App\Models\Transaksi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Throwable;

class TransaksiController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'jenis' => ['nullable', 'in:pemasukan,pengeluaran'],
            'sumber' => ['nullable', 'in:kas_harian,tabungan_field_trip'],
            'tabungan_id' => ['nullable', 'integer'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);
        $query = Transaksi::with(['siswa', 'kategori', 'tabungan'])
            ->where('status', 'valid')
            ->when($filters['search'] ?? null, function ($query, $search) {
                $query->where(function ($query) use ($search) {
                    $query->where('kode_transaksi', 'like', "%{$search}%")
                        ->orWhere('keterangan', 'like', "%{$search}%")
                        ->orWhereHas('siswa', function ($query) use ($search) {
                            $query->where('nama_siswa', 'like', "%{$search}%")
                                ->orWhere('nis', 'like', "%{$search}%");
                        });
                });
            })
            ->when($filters['jenis'] ?? null, fn ($query, $jenis) => $query->where('jenis', $jenis))
            ->when($filters['sumber'] ?? null, fn ($query, $sumber) => $query->where('sumber', $sumber))
            ->when($filters['tabungan_id'] ?? null, fn ($query, $tabunganId) => $query->where('tabungan_id', $tabunganId))
            ->when($filters['from'] ?? null, fn ($query, $from) => $query->whereDate('tanggal_transaksi', '>=', $from))
            ->when($filters['to'] ?? null, fn ($query, $to) => $query->whereDate('tanggal_transaksi', '<=', $to));
        $transaksi = (clone $query)->latest('tanggal_transaksi')->paginate(15)->withQueryString();
        $programs = Tabungan::query()
            ->where('status', 'aktif')
            ->orderBy('nama_program')
            ->get();
        $jumlahTransaksi = (clone $query)->count();
        $totalPemasukan = (clone $query)->where('jenis', 'pemasukan')->sum('nominal');
        $totalPengeluaran = (clone $query)->where('jenis', 'pengeluaran')->sum('nominal');

        return view('bendahara.transaksi.index', compact(
            'transaksi',
            'programs',
            'filters',
            'jumlahTransaksi',
            'totalPemasukan',
            'totalPengeluaran'
        ));
    }

    public function create()
    {
        $siswa = Siswa::where('status', 'aktif')
            ->orderBy('nama_siswa')
            ->get();

        $kategori = Kategori::where('is_active', true)
            ->orderBy('nama_kategori')
            ->get();
        $programs = Tabungan::query()
            ->where('status', 'aktif')
            ->orderBy('nama_program')
            ->get();

        $transaksi = new Transaksi;

        if (request()->filled('tabungan_id')) {
            $transaksi->tabungan_id = request('tabungan_id');
            $transaksi->sumber = 'tabungan_field_trip';
        } elseif (request('sumber') === 'tabungan_field_trip' && $programs->isNotEmpty()) {
            $transaksi->tabungan_id = $programs->first()->id;
            $transaksi->sumber = 'tabungan_field_trip';
        }

        return view('bendahara.transaksi.create', compact(
            'siswa',
            'kategori',
            'programs',
            'transaksi'
        ));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'siswa_id' => [
                'nullable',
                Rule::exists('siswa', 'id')->where('kelas_id', auth()->user()->kelas_id),
            ],

            'kategori_id' => [
                'required',
                Rule::exists('kategori', 'id')
                    ->where(function ($query) {
                        $query->where('is_active', true)
                            ->where('kelas_id', auth()->user()->kelas_id);
                    }),
            ],

            'tabungan_id' => [
                'nullable',
                'integer',
                Rule::exists('tabungan', 'id')
                    ->where(fn ($query) => $query
                        ->where('kelas_id', auth()->user()->kelas_id)
                        ->where('status', 'aktif')),
            ],
            'jenis' => 'required|in:pemasukan,pengeluaran',
            'nominal' => 'required|integer|min:1|max:999999999',
            'tanggal_transaksi' => 'required|date',
            'metode' => 'required|in:tunai,transfer,qris',
            'keterangan' => 'nullable|string|max:1000',
        ]);

        $data['nominal'] *= 1000;
        $data['kode_transaksi'] = 'TRX-'.
            now()->format('YmdHis').'-'.
            strtoupper(Str::random(5));

        $data['user_id'] = auth()->id();
        $data['tabungan_id'] = $data['tabungan_id'] ?? null;
        $data['sumber'] = $data['tabungan_id']
            ? 'tabungan_field_trip'
            : 'kas_harian';
        $data['metode_pembayaran'] = 'cash';
        $data['status'] = 'valid';

        Transaksi::create($data);

        return redirect()
            ->route($data['tabungan_id']
                ? 'bendahara.tabungan'
                : 'bendahara.transaksi.index')
            ->with('success', 'Transaksi berhasil ditambahkan.');
    }

    public function show(Transaksi $transaksi)
    {
        abort(404);
    }

    public function edit(Transaksi $transaksi)
    {
        $siswa = Siswa::orderBy('nama_siswa')->get();
        $kategori = Kategori::where('is_active', true)
            ->orderBy('nama_kategori')
            ->get();
        $programs = Tabungan::query()
            ->where('status', 'aktif')
            ->orderBy('nama_program')
            ->get();

        return view('bendahara.transaksi.edit', compact(
            'transaksi',
            'siswa',
            'kategori',
            'programs'
        ));
    }

    public function update(Request $request, Transaksi $transaksi)
    {
        $data = $request->validate([
            'siswa_id' => [
                'nullable',
                Rule::exists('siswa', 'id')->where('kelas_id', auth()->user()->kelas_id),
            ],

            'kategori_id' => [
                'required',
                Rule::exists('kategori', 'id')
                    ->where(function ($query) {
                        $query->where('is_active', true)
                            ->where('kelas_id', auth()->user()->kelas_id);
                    }),
            ],

            'tabungan_id' => [
                'nullable',
                'integer',
                Rule::exists('tabungan', 'id')
                    ->where(fn ($query) => $query
                        ->where('kelas_id', auth()->user()->kelas_id)
                        ->where('status', 'aktif')),
            ],
            'jenis' => 'required|in:pemasukan,pengeluaran',
            'nominal' => 'required|integer|min:1|max:999999999',
            'tanggal_transaksi' => 'required|date',
            'metode' => 'required|in:tunai,transfer,qris',
            'keterangan' => 'nullable|string|max:1000',
        ]);

        $data['nominal'] *= 1000;
        $data['tabungan_id'] = $data['tabungan_id'] ?? null;
        $data['sumber'] = $data['tabungan_id']
            ? 'tabungan_field_trip'
            : 'kas_harian';
        $transaksi->update($data);

        return redirect()
            ->route('bendahara.transaksi.index')
            ->with('success', 'Transaksi berhasil diperbarui.');
    }

    public function destroy(Transaksi $transaksi)
    {
        $proofPath = $transaksi->bukti_transfer;
        $transaksi->delete();

        if (
            $proofPath
            && ! Transaksi::withoutGlobalScope('kelas')
                ->where('bukti_transfer', $proofPath)
                ->exists()
        ) {
            try {
                if (! Storage::disk('public')->delete($proofPath)) {
                    throw new \RuntimeException('The proof file could not be deleted.');
                }
            } catch (Throwable $exception) {
                Log::warning('Bukti transfer tidak dapat dihapus setelah transaksi dihapus.', [
                    'path' => $proofPath,
                    'exception' => $exception->getMessage(),
                ]);

                return redirect()
                    ->route('bendahara.transaksi.index')
                    ->with('error', 'Transaksi sudah dihapus, tetapi file bukti gagal dihapus.');
            }
        }

        return redirect()->route('bendahara.transaksi.index')
            ->with('success', 'Transaksi berhasil dihapus.');
    }

    public function approve(Transaksi $transaksi)
    {
        $updated = Transaksi::query()
            ->whereKey($transaksi->id)
            ->where('kelas_id', auth()->user()->kelas_id)
            ->where('status', 'pending')
            ->update(['status' => 'valid', 'updated_at' => now()]);

        if (! $updated) {
            return back()->with('error', 'Pembayaran ini sudah diproses atau bukan berstatus pending.');
        }

        return back()->with('success', 'Pembayaran berhasil disetujui dan berstatus valid.');
    }

    public function reject(Transaksi $transaksi)
    {
        $updated = Transaksi::query()
            ->whereKey($transaksi->id)
            ->where('kelas_id', auth()->user()->kelas_id)
            ->where('status', 'pending')
            ->update(['status' => 'ditolak', 'updated_at' => now()]);

        if (! $updated) {
            return back()->with('error', 'Pembayaran ini sudah diproses atau bukan berstatus pending.');
        }

        return back()->with('success', 'Pembayaran berhasil ditolak.');
    }

    public function bukti(Transaksi $transaksi)
    {
        abort_unless(
            $transaksi->bukti_transfer && Storage::disk('public')->exists($transaksi->bukti_transfer),
            404
        );

        return Storage::disk('public')->response($transaksi->bukti_transfer);
    }
}
