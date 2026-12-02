<?php

namespace App\Http\Controllers;

use App\Models\ClassTreasurerInvitation;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules;
use Illuminate\View\View;

class TreasurerInvitationController extends Controller
{
    public function show(string $token): View
    {
        $invitation = $this->findUsableInvitation($token);

        return view('auth.accept-treasurer-invitation', compact('invitation', 'token'));
    }

    public function accept(Request $request, string $token): RedirectResponse
    {
        $invitation = $this->findUsableInvitation($token);
        $request->merge([
            'email' => Str::lower(trim((string) $request->input('email'))),
        ]);
        $data = $request->validate([
            'email' => [
                'required',
                'email',
                Rule::in([$invitation->email]),
                Rule::unique('users', 'email'),
            ],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        $user = DB::transaction(function () use ($data, $token) {
            $invitation = ClassTreasurerInvitation::query()
                ->where('token_hash', hash('sha256', $token))
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless(
                ! $invitation->accepted_at && $invitation->expires_at->isFuture(),
                404
            );
            abort_unless(Str::lower($data['email']) === $invitation->email, 404);

            $user = User::create([
                'name' => $invitation->name,
                'email' => $invitation->email,
                'password' => Hash::make($data['password']),
                'role' => 'bendahara',
                'is_active' => true,
                'kelas_id' => $invitation->class_id,
            ]);

            DB::table('class_treasurers')
                ->where('user_id', $user->id)
                ->update([
                    'class_id' => $invitation->class_id,
                    'position' => 'pendamping',
                    'updated_at' => now(),
                ]);

            $invitation->accepted_at = now();
            $invitation->save();

            return $user;
        });

        event(new Registered($user));
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('bendahara.dashboard');
    }

    private function findUsableInvitation(string $token): ClassTreasurerInvitation
    {
        return ClassTreasurerInvitation::query()
            ->with('kelas')
            ->where('token_hash', hash('sha256', $token))
            ->whereNull('accepted_at')
            ->where('expires_at', '>', now())
            ->firstOrFail();
    }
}
