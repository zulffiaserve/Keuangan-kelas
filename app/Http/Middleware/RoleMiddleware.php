<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    public function handle(Request $request, Closure $next, string $role): Response
    {
        if (! auth()->check()) {
            return redirect()->route('login');
        }

        if (auth()->user()->role !== $role) {
            abort(403, 'Anda tidak memiliki hak akses.');
        }

        if (! $request->user()->kelas_id) {
            abort(403, 'Akun ini belum terhubung dengan kelas.');
        }

        if ($role === 'bendahara' && ! $request->user()->isTreasurerForClass($request->user()->kelas_id)) {
            abort(403, 'Akun ini bukan bendahara kelas.');
        }

        if (! auth()->user()->is_active) {
            auth()->logout();

            return redirect()->route('login')
                ->withErrors(['email' => 'Akun Anda tidak aktif.']);
        }

        return $next($request);
    }
}
