<?php

namespace App\Http\Controllers;

use App\Models\Kategori;
use App\Models\Kelas;
use App\Models\Tabungan;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules;
use Illuminate\View\View;

class RegisterKelasController extends Controller
{
    public function create(): View
    {
        return view('auth.daftar-kelas');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge([
            'email' => Str::lower(trim((string) $request->input('email'))),
        ]);

        $data = $request->validate([
            'nama_kelas' => ['required', 'string', 'max:100'],
            'tahun_ajaran' => ['nullable', 'string', 'regex:/^\d{4}\/\d{4}$/'],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ], [
            'tahun_ajaran.regex' => 'Tahun ajaran harus menggunakan format tahun/tahun, misalnya 2026/2027.',
        ]);

        $user = DB::transaction(function () use ($data) {
            do {
                $kodeKelas = 'KLS-'.Str::upper(Str::random(10));
            } while (Kelas::query()->where('kode_kelas', $kodeKelas)->exists());

            $kelas = Kelas::create([
                'nama_kelas' => $data['nama_kelas'],
                'tahun_ajaran' => $data['tahun_ajaran'] ?: null,
                'kode_kelas' => $kodeKelas,
                'qris_path' => null,
                'rekening_tujuan' => null,
            ]);

            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],
                'role' => 'bendahara',
                'is_active' => true,
                'kelas_id' => $kelas->id,
            ]);

            foreach (['Iuran Kas Kelas', 'Tabungan Field Trip'] as $namaKategori) {
                Kategori::withoutGlobalScope('kelas')->create([
                    'kelas_id' => $kelas->id,
                    'nama_kategori' => $namaKategori,
                    'jenis' => 'pemasukan',
                    'is_active' => true,
                ]);
            }

            Tabungan::withoutGlobalScope('kelas')->create([
                'kelas_id' => $kelas->id,
                'nama_program' => 'Tabungan Field Trip',
                'target_total' => 0,
                'target_per_siswa' => null,
                'status' => 'aktif',
            ]);

            return $user;
        });

        event(new Registered($user));
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('bendahara.dashboard');
    }
}
