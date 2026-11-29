<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Membatasi akses ke user dengan role_id tertentu.
 *
 * Dipakai sebagai: ->middleware('role:1,6,7')
 * User yang role-nya tidak terdaftar otomatis 403.
 */
class EnsureRole
{
    public function handle(Request $request, Closure $next, ...$roles): Response
    {
        $allowed = array_map('intval', $roles);

        if (! $request->user()) {
            abort(401, 'Unauthenticated.');
        }

        if (! in_array((int) $request->user()->role_id, $allowed, true)) {
            abort(403, 'Akses ditolak.');
        }

        return $next($request);
    }
}