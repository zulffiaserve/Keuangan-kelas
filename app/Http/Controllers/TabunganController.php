<?php

namespace App\Http\Controllers;

use App\Models\Siswa;
use App\Models\Tabungan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TabunganController extends Controller
{
    public function index(): View
    {
        $programs = Tabungan::query()
            ->withCount('transaksi')
            ->orderByDesc('created_at')
            ->get();

        return view('bendahara.program-tabungan.index', compact('programs'));
    }

    public function create(): View
    {
        $program = new Tabungan(['status' => 'aktif']);

        return view('bendahara.program-tabungan.form', compact('program'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validatedData($request);
        $data['kelas_id'] = $request->user()->kelas_id;
        $data['target_total'] = $this->targetTotal($data);

        Tabungan::create($data);

        return redirect()
            ->route('bendahara.program-tabungan.index')
            ->with('success', 'Program tabungan berhasil ditambahkan.');
    }

    public function edit(Tabungan $program_tabungan): View
    {
        $program = $program_tabungan;

        return view('bendahara.program-tabungan.form', compact('program'));
    }

    public function update(Request $request, Tabungan $program_tabungan): RedirectResponse
    {
        $data = $this->validatedData($request);
        $data['target_total'] = $this->targetTotal($data);

        $program_tabungan->update($data);

        return redirect()
            ->route('bendahara.program-tabungan.index')
            ->with('success', 'Program tabungan berhasil diperbarui.');
    }

    public function destroy(Tabungan $program_tabungan): RedirectResponse
    {
        $program_tabungan->delete();

        return redirect()
            ->route('bendahara.program-tabungan.index')
            ->with('success', 'Program tabungan berhasil dihapus. Transaksi terkait tetap tersimpan.');
    }

    private function validatedData(Request $request): array
    {
        return $request->validate([
            'nama_program' => ['required', 'string', 'max:150'],
            'target_per_siswa' => ['required', 'numeric', 'min:0', 'max:999999999999.99'],
            'target_total' => ['nullable', 'numeric', 'min:0', 'max:999999999999.99'],
            'status' => ['required', 'in:aktif,nonaktif'],
        ]);
    }

    private function targetTotal(array $data): float
    {
        if (array_key_exists('target_total', $data) && $data['target_total'] !== null) {
            return (float) $data['target_total'];
        }

        $targetTotal = (float) $data['target_per_siswa'] * Siswa::query()
            ->where('status', 'aktif')
            ->count();

        if ($targetTotal > 999999999999.99) {
            throw ValidationException::withMessages([
                'target_total' => 'Hasil perhitungan target total melebihi batas maksimum.',
            ]);
        }

        return $targetTotal;
    }
}
