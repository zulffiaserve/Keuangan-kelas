<?php

namespace App\Http\Controllers;

use App\Models\Siswa;
use App\Models\StudentInvitation;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules;
use Illuminate\View\View;

class StudentInvitationController extends Controller
{
    public function store(Siswa $siswa): RedirectResponse
    {
        if ($siswa->status !== 'aktif' || $siswa->user_id) {
            return back()->with('error', 'Undangan hanya dapat dibuat untuk mahasiswa aktif yang belum memiliki akun.');
        }

        $token = Str::random(64);
        $expiresAt = now()->addHours(24);
        $created = DB::transaction(function () use ($siswa, $token, $expiresAt) {
            $lockedStudent = Siswa::query()->lockForUpdate()->findOrFail($siswa->id);
            if ($lockedStudent->status !== 'aktif' || $lockedStudent->user_id) {
                return false;
            }

            StudentInvitation::query()
                ->where('siswa_id', $lockedStudent->id)
                ->whereNull('accepted_at')
                ->where('expires_at', '>', now())
                ->update(['expires_at' => now()]);

            StudentInvitation::create([
                'siswa_id' => $lockedStudent->id,
                'created_by' => auth()->id(),
                'kelas_id' => $lockedStudent->kelas_id,
                'token_hash' => hash('sha256', $token),
                'expires_at' => $expiresAt,
            ]);

            return true;
        });

        if (! $created) {
            return back()->with('error', 'Data mahasiswa sudah memiliki akun atau tidak aktif.');
        }

        return back()
            ->with('student_invitation_name', $siswa->nama_siswa)
            ->with('student_invitation_url', route('student-invitation.show', $token))
            ->with('student_invitation_expires_at', $expiresAt->format('d/m/Y H:i'));
    }

    public function show(string $token): View
    {
        $invitation = $this->findUsableInvitation($token);

        return view('auth.accept-student-invitation', compact('invitation', 'token'));
    }

    public function accept(Request $request, string $token): RedirectResponse
    {
        $this->findUsableInvitation($token);

        $request->merge([
            'email' => Str::lower(trim((string) $request->input('email'))),
        ]);
        $data = $request->validate([
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'no_hp_siswa' => ['nullable', 'string', 'max:20'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        $user = DB::transaction(function () use ($data, $token) {
            $invitation = StudentInvitation::withoutGlobalScope('kelas')
                ->where('token_hash', hash('sha256', $token))
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless(
                ! $invitation->accepted_at && $invitation->expires_at->isFuture(),
                404
            );

            $student = Siswa::withoutGlobalScope('kelas')
                ->lockForUpdate()
                ->findOrFail($invitation->siswa_id);
            abort_unless($student->status === 'aktif' && ! $student->user_id, 404);

            $user = User::create([
                'name' => $student->nama_siswa,
                'email' => $data['email'],
                'password' => Hash::make($data['password']),
                'role' => 'mahasiswa',
                'is_active' => true,
                'kelas_id' => $student->kelas_id,
            ]);

            $student->user_id = $user->id;
            if (! empty($data['no_hp_siswa'])) {
                $student->no_hp_siswa = $data['no_hp_siswa'];
            }
            $student->save();

            StudentInvitation::withoutGlobalScope('kelas')
                ->where('siswa_id', $student->id)
                ->whereNull('accepted_at')
                ->update(['accepted_at' => now()]);

            return $user;
        });

        event(new Registered($user));
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('mahasiswa.dashboard');
    }

    private function findUsableInvitation(string $token): StudentInvitation
    {
        $invitation = StudentInvitation::withoutGlobalScope('kelas')
            ->where('token_hash', hash('sha256', $token))
            ->whereNull('accepted_at')
            ->where('expires_at', '>', now())
            ->firstOrFail();

        $student = Siswa::withoutGlobalScope('kelas')
            ->with('kelas')
            ->find($invitation->siswa_id);
        $invitation->setRelation('siswa', $student);

        abort_unless(
            $invitation->siswa
                && $invitation->siswa->status === 'aktif'
                && ! $invitation->siswa->user_id,
            404
        );

        return $invitation;
    }
}
