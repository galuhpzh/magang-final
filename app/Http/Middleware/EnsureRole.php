<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Guard halaman per role (ISSUE.md Phase 1a): dipakai sebagai middleware
 * `role:siswa`, `role:guru`, atau `role:admin,superadmin` di routes/web.php.
 * Otorisasi tetap diperiksa di server, bukan lewat penyembunan menu saja.
 */
class EnsureRole
{
    /**
     * @param  Closure(Request): (Response)  $next
     * @param  string  ...$roles  Daftar role yang boleh mengakses (value enum Role)
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if ($user === null || ! in_array($user->role?->value, $roles, true)) {
            abort(403, 'Anda tidak punya akses ke halaman ini.');
        }

        return $next($request);
    }
}
