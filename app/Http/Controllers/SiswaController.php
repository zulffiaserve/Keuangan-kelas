<?php

namespace App\Http\Controllers;

use App\Models\Kelas;
use App\Models\Siswa;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Exception as PhpSpreadsheetException;
use PhpOffice\PhpSpreadsheet\IOFactory;

class SiswaController extends Controller
{
    // Menampilkan semua siswa
    public function index(Request $request)
    {
        $query = Siswa::with('kelas');

        // Pencarian nama atau NIS
        if ($request->filled('search')) {
            $search = $request->search;

            $query->where(function ($q) use ($search) {
                $q->where('nama_siswa', 'like', "%{$search}%")
                    ->orWhere('nis', 'like', "%{$search}%");
            });
        }

        // Filter kelas
        if ($request->filled('kelas_id')) {
            $query->where('kelas_id', $request->kelas_id);
        }

        // Filter status
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $siswa = $query->orderBy('nama_siswa')->paginate(10)->withQueryString();

        $kelas = collect([auth()->user()->kelas])->filter();
        $totalSiswa = Siswa::count();
        $siswaAktif = Siswa::where('status', 'aktif')->count();
        $siswaNonaktif = Siswa::where('status', 'nonaktif')->count();

        return view('siswa.index', compact(
            'siswa',
            'kelas',
            'totalSiswa',
            'siswaAktif',
            'siswaNonaktif'
        ));
    }

    // Menampilkan formulir tambah siswa
    public function create()
    {
        $kelas = auth()->user()->kelas;
        abort_unless($kelas, 403, 'Akun ini belum terhubung dengan kelas.');

        return view('siswa.create', compact('kelas'));
    }

    public function importForm()
    {
        $kelasTersedia = collect([auth()->user()->kelas?->nama_kelas])->filter()->values();

        return view('siswa.import', compact('kelasTersedia'));
    }

    public function import(Request $request)
    {
        $validated = $request->validate([
            'daftar_siswa' => ['nullable', 'string', 'max:500000', 'required_without:file'],
            'file' => ['nullable', 'file', 'extensions:xlsx,xls', 'max:5120', 'required_without:daftar_siswa'],
        ]);
        $kelas = auth()->user()->kelas;
        abort_unless($kelas, 403, 'Akun ini belum terhubung dengan kelas.');
        $kelasByName = collect([$kelas->nama_kelas => $kelas]);

        if ($request->hasFile('file')) {
            try {
                $reader = IOFactory::createReaderForFile($request->file('file')->getRealPath());
                $reader->setReadDataOnly(true);
                $spreadsheet = $reader->load($request->file('file')->getRealPath());
                $worksheet = $spreadsheet->getActiveSheet();
                $highestRow = $worksheet->getHighestDataRow();
                $highestColumn = Coordinate::columnIndexFromString($worksheet->getHighestDataColumn());

                if ($highestRow > 501 || $highestColumn > 7) {
                    return back()
                        ->withErrors(['file' => 'File Excel maksimal berisi 500 mahasiswa dan 7 kolom.'])
                        ->withInput();
                }

                $inputRows = $worksheet->rangeToArray(
                    'A1:G'.$highestRow,
                    null,
                    false,
                    true,
                    false
                );
                $spreadsheet->disconnectWorksheets();
            } catch (PhpSpreadsheetException $exception) {
                return back()
                    ->withErrors(['file' => 'File Excel tidak dapat dibaca. Pastikan formatnya .xlsx atau .xls yang valid.'])
                    ->withInput();
            }
        } else {
            $kelasNames = $kelasByName->keys()
                ->sortByDesc(fn ($namaKelas) => strlen(preg_replace('/\s+/u', '', $namaKelas)))
                ->values()
                ->all();
            $inputRows = array_map(
                fn ($line) => str_contains($line, "\t")
                    ? explode("\t", $line)
                    : $this->parseSpaceSeparatedStudentRow($line, $kelasNames),
                preg_split('/\r\n|\r|\n/', trim($validated['daftar_siswa']))
            );
        }

        $nonEmptyRows = array_filter($inputRows, function ($columns) {
            foreach ($columns as $value) {
                if (trim((string) ($value ?? '')) !== '') {
                    return true;
                }
            }

            return false;
        });
        if (count($nonEmptyRows) > 501) {
            return back()
                ->withErrors(['daftar_siswa' => 'Maksimal 500 mahasiswa dapat diimpor sekaligus.'])
                ->withInput();
        }

        $rows = [];
        $errors = [];
        $seenNis = [];
        $firstRow = true;

        foreach ($inputRows as $index => $columns) {
            $columns = array_map(
                fn ($value) => trim((string) ($value ?? '')),
                $columns
            );
            if (count(array_filter($columns, fn ($value) => $value !== '')) === 0) {
                continue;
            }

            if ($firstRow
                && isset($columns[1])
                && in_array(strtolower($columns[0]), ['nama', 'nama siswa', 'nama lengkap siswa'], true)
                && in_array(strtolower($columns[1]), ['nis', 'nomor induk siswa'], true)) {
                $firstRow = false;

                continue;
            }
            $firstRow = false;
            $lineNumber = $index + 1;

            if (count($columns) < 4 || count($columns) > 7) {
                $errors[] = "Baris {$lineNumber}: isi 4 kolom wajib dan maksimal 3 kolom kontak opsional.";

                continue;
            }

            $columns = array_pad($columns, 7, '');
            [$nama, $nis, $jenisKelamin, $namaKelas, $noHpSiswa, $namaWali, $noHpWali] = $columns;
            $rowErrors = [];

            if ($nama === '' || strlen($nama) > 255) {
                $rowErrors[] = 'nama wajib diisi (maksimal 255 karakter)';
            }
            if ($nis === '' || strlen($nis) > 255) {
                $rowErrors[] = 'NIS wajib diisi (maksimal 255 karakter)';
            } elseif (isset($seenNis[$nis])) {
                $rowErrors[] = "NIS {$nis} muncul lebih dari sekali di daftar";
            } else {
                $seenNis[$nis] = true;
            }

            if (! in_array($jenisKelamin, ['Laki-laki', 'Perempuan'], true)) {
                $rowErrors[] = 'jenis kelamin harus Laki-laki atau Perempuan';
            }
            if (! $kelasByName->has($namaKelas)) {
                $rowErrors[] = "kelas {$namaKelas} tidak ditemukan";
            }
            if (strlen($noHpSiswa) > 20 || strlen($noHpWali) > 20) {
                $rowErrors[] = 'nomor WhatsApp maksimal 20 karakter';
            }
            if (strlen($namaWali) > 255) {
                $rowErrors[] = 'nama orang tua/wali maksimal 255 karakter';
            }

            if ($rowErrors !== []) {
                $errors[] = "Baris {$lineNumber}: ".implode('; ', $rowErrors).'.';

                continue;
            }

            $rows[] = [
                'nama_siswa' => $nama,
                'nis' => $nis,
                'jenis_kelamin' => $jenisKelamin,
                'kelas_id' => auth()->user()->kelas_id,
                'no_hp_siswa' => $noHpSiswa ?: null,
                'nama_wali' => $namaWali ?: null,
                'no_hp_wali' => $noHpWali ?: null,
            ];
        }

        if (count($rows) > 500) {
            $errors[] = 'Maksimal 500 mahasiswa dapat diimpor sekaligus.';
        }

        $existingNis = Siswa::query()
            ->whereIn('nis', array_column($rows, 'nis'))
            ->pluck('nis')
            ->all();
        foreach ($rows as $row) {
            if (in_array($row['nis'], $existingNis, true)) {
                $errors[] = "NIS {$row['nis']} sudah terdaftar.";
            }
        }

        if ($rows === [] && $errors === []) {
            $errors[] = 'Tidak ada baris mahasiswa yang dapat diimpor.';
        }

        if ($errors !== []) {
            return back()
                ->withErrors(['daftar_siswa' => $errors])
                ->withInput();
        }

        DB::transaction(function () use ($rows) {
            foreach ($rows as $row) {
                Siswa::create($row);
            }
        });

        return redirect()
            ->route('bendahara.siswa.index')
            ->with('success', count($rows).' mahasiswa berhasil diimpor.');
    }

    private function parseSpaceSeparatedStudentRow(string $line, array $kelasNames): array
    {
        $line = trim($line);
        if ($line === '') {
            return [''];
        }

        if (! preg_match('/^(.+?)\s+(\S+)\s+(Laki-laki|Perempuan)\s+(.+)$/u', $line, $matches)) {
            return preg_split('/\s+/u', $line);
        }

        $classAndContacts = $matches[4];
        foreach ($kelasNames as $kelasName) {
            $classParts = preg_split('/\s+/u', trim($kelasName));
            $classPattern = '/^'.implode('\s*', array_map(
                fn ($part) => preg_quote($part, '/'),
                $classParts
            )).'(?=\s|$)/iu';

            if (preg_match($classPattern, $classAndContacts, $classMatch) !== 1) {
                continue;
            }

            $contacts = trim(substr($classAndContacts, strlen($classMatch[0])));
            $contactColumns = $contacts === '' ? [] : preg_split('/\s+/u', $contacts);
            $noHpSiswa = '';
            $noHpWali = '';

            if (isset($contactColumns[0]) && preg_match('/^[+0-9().-]+$/', $contactColumns[0])) {
                $noHpSiswa = array_shift($contactColumns);
            }
            if ($contactColumns !== [] && preg_match('/^[+0-9().-]+$/', $contactColumns[count($contactColumns) - 1])) {
                $noHpWali = array_pop($contactColumns);
            }

            return [
                $matches[1],
                $matches[2],
                $matches[3],
                $kelasName,
                $noHpSiswa,
                implode(' ', $contactColumns),
                $noHpWali,
            ];
        }

        return preg_split('/\s+/u', $line);
    }

    // Menyimpan siswa baru
    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama_siswa' => ['required', 'string', 'max:255'],
            'nis' => [
                'required',
                'string',
                'max:255',
                Rule::unique('siswa', 'nis')->where('kelas_id', auth()->user()->kelas_id),
            ],
            'no_hp_siswa' => ['nullable', 'string', 'max:20'],
            'jenis_kelamin' => ['required', Rule::in(['Laki-laki', 'Perempuan'])],
            'nama_wali' => ['nullable', 'string', 'max:255'],
            'no_hp_wali' => ['nullable', 'string', 'max:20'],
        ]);

        $validated['kelas_id'] = auth()->user()->kelas_id;
        Siswa::create($validated);

        return redirect()
            ->route('bendahara.siswa.index')
            ->with('success', 'Data mahasiswa berhasil ditambahkan!');
    }

    // Menampilkan detail siswa
    public function show(Siswa $siswa)
    {
        $siswa->load('kelas', 'tagihan', 'transaksi');

        return view('siswa.show', compact('siswa'));
    }

    // Menampilkan formulir edit siswa
    public function edit(Siswa $siswa)
    {
        $kelas = auth()->user()->kelas;
        abort_unless($kelas, 403, 'Akun ini belum terhubung dengan kelas.');

        return view('siswa.edit', compact('siswa', 'kelas'));
    }

    // Memperbarui data siswa
    public function update(Request $request, Siswa $siswa)
    {
        $validated = $request->validate([
            'nama_siswa' => ['required', 'string', 'max:255'],
            'nis' => [
                'required',
                'string',
                'max:255',
                Rule::unique('siswa', 'nis')
                    ->where('kelas_id', auth()->user()->kelas_id)
                    ->ignore($siswa->id),
            ],
            'no_hp_siswa' => ['nullable', 'string', 'max:20'],
            'jenis_kelamin' => ['required', Rule::in(['Laki-laki', 'Perempuan'])],
            'nama_wali' => ['nullable', 'string', 'max:255'],
            'no_hp_wali' => ['nullable', 'string', 'max:20'],
        ]);

        $siswa->update($validated);

        return redirect()
            ->route('bendahara.siswa.index')
            ->with('success', 'Data mahasiswa berhasil diperbarui!');
    }

    public function bulkDestroy(Request $request)
    {
        $validated = $request->validate([
            'siswa_ids' => ['required', 'array', 'min:1', 'max:500'],
            'siswa_ids.*' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('siswa', 'id')->where('kelas_id', auth()->user()->kelas_id),
            ],
        ]);

        try {
            $deleted = DB::transaction(function () use ($validated) {
                $students = Siswa::query()
                    ->whereIn('id', $validated['siswa_ids'])
                    ->lockForUpdate()
                    ->get();
                $studentIds = $students->modelKeys();
                if ($this->hasFinancialHistory($studentIds)) {
                    return false;
                }

                $students->each(fn (Siswa $siswa) => $siswa->delete());

                return true;
            });
        } catch (QueryException $exception) {
            return redirect()
                ->route('bendahara.siswa.index')
                ->with('error', 'Tidak ada mahasiswa yang dihapus. Satu atau lebih mahasiswa masih memiliki transaksi, tagihan, atau setoran terkait.');
        }

        if (! $deleted) {
            return redirect()
                ->route('bendahara.siswa.index')
                ->with('error', 'Tidak ada mahasiswa yang dihapus. Satu atau lebih mahasiswa masih memiliki transaksi, tagihan, atau setoran terkait.');
        }

        return redirect()
            ->route('bendahara.siswa.index')
            ->with('success', count($validated['siswa_ids']).' mahasiswa berhasil dihapus.');
    }

    // Menghapus siswa
    public function destroy(Siswa $siswa)
    {
        try {
            $deleted = DB::transaction(function () use ($siswa) {
                $student = Siswa::query()->lockForUpdate()->findOrFail($siswa->id);
                if ($this->hasFinancialHistory([$student->id])) {
                    return false;
                }

                $student->delete();

                return true;
            });

            if (! $deleted) {
                return redirect()
                    ->route('bendahara.siswa.index')
                    ->with('error', 'Mahasiswa tidak dapat dihapus karena masih memiliki transaksi, tagihan, atau setoran tabungan.');
            }

            return redirect()
                ->route('bendahara.siswa.index')
                ->with('success', 'Data mahasiswa berhasil dihapus!');
        } catch (QueryException $e) {
            return redirect()
                ->route('bendahara.siswa.index')
                ->with('error', 'Mahasiswa tidak dapat dihapus karena masih memiliki transaksi, tagihan, atau setoran tabungan.');
        }
    }

    private function hasFinancialHistory(array $studentIds): bool
    {
        return DB::table('transaksi')->where('kelas_id', auth()->user()->kelas_id)->whereIn('siswa_id', $studentIds)->exists()
            || DB::table('tagihan')->where('kelas_id', auth()->user()->kelas_id)->whereIn('siswa_id', $studentIds)->exists()
            || DB::table('setoran_tabungan')->where('kelas_id', auth()->user()->kelas_id)->whereIn('siswa_id', $studentIds)->exists();
    }
}
