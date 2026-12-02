<?php

namespace App\Http\Controllers;

use App\Models\ClassTreasurerInvitation;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class BendaharaSettingsController extends Controller
{
    public function edit(): View
    {
        $kelas = auth()->user()->kelas;
        abort_unless($kelas, 403, 'Akun ini belum terhubung dengan kelas.');
        $bankAccounts = $kelas->rekening_tujuan ?? [];
        $qrisPath = $kelas->qris_path;
        $qrisConfigured = $qrisPath && Storage::disk('public')->exists($qrisPath);
        $qrisUrl = $qrisConfigured ? route('pembayaran.qris') : null;
        $qrisCanDelete = (bool) $qrisPath;
        $bendaharas = $kelas->bendaharas()
            ->orderByPivot('position')
            ->orderBy('name')
            ->get();
        $pendingTreasurerInvitations = ClassTreasurerInvitation::query()
            ->where('class_id', $kelas->id)
            ->whereNull('accepted_at')
            ->where('expires_at', '>', now())
            ->orderBy('created_at')
            ->get();

        return view('bendahara.pengaturan', compact(
            'kelas',
            'bankAccounts',
            'qrisConfigured',
            'qrisUrl',
            'qrisCanDelete',
            'bendaharas',
            'pendingTreasurerInvitations'
        ));
    }

    public function inviteTreasurer(Request $request): RedirectResponse
    {
        $request->merge([
            'email' => Str::lower(trim((string) $request->input('email'))),
        ]);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
        ]);

        $kelas = $request->user()->kelas;
        abort_unless($kelas, 403, 'Akun ini belum terhubung dengan kelas.');

        $reattached = DB::transaction(function () use ($data, $kelas) {
            $existingUser = User::query()
                ->where('email', $data['email'])
                ->lockForUpdate()
                ->first();

            if (! $existingUser) {
                return false;
            }

            if (
                $existingUser->role !== 'bendahara'
                || $existingUser->kelas_id !== null
                || ! $existingUser->is_active
                || DB::table('class_treasurers')->where('user_id', $existingUser->id)->exists()
            ) {
                throw ValidationException::withMessages([
                    'email' => 'Email tersebut sudah digunakan oleh akun yang tidak dapat ditambahkan ke kelas ini.',
                ]);
            }

            $existingUser->kelas_id = $kelas->id;
            $existingUser->save();
            DB::table('class_treasurers')->insert([
                'class_id' => $kelas->id,
                'user_id' => $existingUser->id,
                'position' => 'pendamping',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return true;
        });

        if ($reattached) {
            return redirect()
                ->route('bendahara.pengaturan')
                ->with('success', 'Bendahara pendamping berhasil ditambahkan kembali.');
        }

        $token = Str::random(64);
        $expiresAt = now()->addHours(24);

        DB::transaction(function () use ($data, $kelas, $token, $expiresAt) {
            ClassTreasurerInvitation::query()
                ->where('class_id', $kelas->id)
                ->where('email', $data['email'])
                ->whereNull('accepted_at')
                ->where('expires_at', '>', now())
                ->update(['expires_at' => now()]);

            ClassTreasurerInvitation::create([
                'class_id' => $kelas->id,
                'created_by' => auth()->id(),
                'name' => $data['name'],
                'email' => $data['email'],
                'token_hash' => hash('sha256', $token),
                'expires_at' => $expiresAt,
            ]);
        });

        return redirect()
            ->route('bendahara.pengaturan')
            ->with('success', 'Undangan bendahara pendamping berhasil dibuat.')
            ->with('treasurer_invitation_url', route('treasurer-invitation.show', $token))
            ->with('treasurer_invitation_expires_at', $expiresAt->format('d/m/Y H:i'));
    }

    public function removeTreasurer(Request $request, int $userId): RedirectResponse
    {
        $kelas = $request->user()->kelas;
        abort_unless($kelas, 403, 'Akun ini belum terhubung dengan kelas.');

        DB::transaction(function () use ($kelas, $userId) {
            $membership = DB::table('class_treasurers')
                ->where('class_id', $kelas->id)
                ->where('user_id', $userId)
                ->where('position', 'pendamping')
                ->lockForUpdate()
                ->first();

            abort_unless($membership, 404);

            DB::table('class_treasurers')
                ->where('class_id', $kelas->id)
                ->where('user_id', $userId)
                ->delete();

            User::query()
                ->whereKey($userId)
                ->where('kelas_id', $kelas->id)
                ->update(['kelas_id' => null]);
        });

        return redirect()
            ->route('bendahara.pengaturan')
            ->with('success', 'Bendahara pendamping berhasil dihapus.');
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nama_kelas' => ['required', 'string', 'max:100'],
            'tahun_ajaran' => ['required', 'string', 'regex:/^\d{4}\/\d{4}$/'],
        ], [
            'tahun_ajaran.regex' => 'Tahun ajaran harus menggunakan format tahun/tahun, misalnya 2026/2027.',
        ]);

        $kelas = auth()->user()->kelas;
        abort_unless($kelas, 403, 'Akun ini belum terhubung dengan kelas.');
        $kelas->fill($data)->save();

        return redirect()
            ->route('bendahara.pengaturan')
            ->with('success', 'Nama kelas dan tahun ajaran berhasil diperbarui.');
    }

    public function updatePembayaran(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'qris_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
            'bank_accounts' => ['nullable', 'array'],
            'bank_accounts.*.name' => ['required', 'string', 'max:100', 'distinct:ignore_case'],
            'bank_accounts.*.number' => ['required', 'string', 'max:64'],
            'bank_accounts.*.holder' => ['required', 'string', 'max:255'],
        ]);

        $kelas = auth()->user()->kelas;
        abort_unless($kelas, 403, 'Akun ini belum terhubung dengan kelas.');
        $newQrisPath = $request->file('qris_image')?->store('qris/'.$kelas->id, 'public');
        if ($request->hasFile('qris_image') && ! $newQrisPath) {
            return back()->withInput()->with('error', 'Foto QRIS gagal disimpan. Silakan coba lagi.');
        }

        $oldQrisPath = $kelas->qris_path;
        $kelas->rekening_tujuan = array_values($data['bank_accounts'] ?? []);
        if ($newQrisPath) {
            $kelas->qris_path = $newQrisPath;
        }

        try {
            $kelas->save();
        } catch (Throwable $exception) {
            if ($newQrisPath) {
                Storage::disk('public')->delete($newQrisPath);
            }

            throw $exception;
        }

        if ($newQrisPath && $oldQrisPath && $oldQrisPath !== $newQrisPath
            && ! Storage::disk('public')->delete($oldQrisPath)) {
            Log::warning('QRIS sebelumnya tidak dapat dihapus setelah penggantian.', [
                'path' => $oldQrisPath,
            ]);

            return redirect()
                ->route('bendahara.pengaturan')
                ->with('error', 'QRIS baru tersimpan, tetapi file QRIS sebelumnya gagal dihapus.');
        }

        return redirect()
            ->route('bendahara.pengaturan')
            ->with('success', 'QRIS dan daftar rekening pembayaran berhasil diperbarui.');
    }

    public function deleteQris(): RedirectResponse
    {
        $kelas = auth()->user()->kelas;
        abort_unless($kelas, 403, 'Akun ini belum terhubung dengan kelas.');
        if (! $kelas->qris_path) {
            return redirect()
                ->route('bendahara.pengaturan')
                ->with('error', 'Tidak ada gambar QRIS unggahan yang dapat dihapus.');
        }

        $path = $kelas->qris_path;
        $disk = Storage::disk('public');
        if ($disk->exists($path) && ! $disk->delete($path)) {
            return redirect()
                ->route('bendahara.pengaturan')
                ->with('error', 'File QRIS gagal dihapus. Silakan coba lagi.');
        }

        $kelas->qris_path = null;
        $kelas->save();

        return redirect()
            ->route('bendahara.pengaturan')
            ->with('success', 'Gambar QRIS berhasil dihapus.');
    }
}
