<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class TreasurerPositionMiddleware
{
    public function handle(Request $request, Closure $next, string $position): Response
    {
        $user = $request->user();
        abort_unless(
            $user && $user->role === 'bendahara'
                && $user->isTreasurerForClass((int) $user->kelas_id, $position),
            403,
            'Fitur ini hanya dapat diakses oleh bendahara utama.'
        );

        return $next($request);
    }
}
