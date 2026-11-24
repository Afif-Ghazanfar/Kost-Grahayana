<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
    /**
     * Batasi akses route berdasarkan role pengguna: admin | penghuni | tamu.
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login')->with('error', 'Silakan masuk terlebih dahulu.');
        }

        if ($roles && ! in_array($user->role, $roles, true)) {
            abort(403, 'Halaman ini tidak tersedia untuk peran '.$user->roleLabel().'.');
        }

        return $next($request);
    }
}
