<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Hanya petugas berperan admin yang boleh lewat. */
class KhususAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()?->isAdmin()) {
            if ($request->expectsJson()) {
                abort(403, 'Hanya admin yang boleh melakukan ini.');
            }

            $tujuan = $request->isMethod('GET') ? redirect()->route('dashboard') : back();

            return $tujuan->with('toast', [
                'type' => 'error', 'title' => 'Akses ditolak', 'message' => 'Hanya admin yang boleh melakukan ini.',
            ]);
        }

        return $next($request);
    }
}
