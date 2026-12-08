<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class KlienAktif
{
    public function handle(Request $request, Closure $next)
    {
        if (! $request->user('klien')->aktif()) {
            return redirect()->route('klien.dashboard')
                ->with('gagal', 'Akun toko belum aktif, sehingga produk belum bisa dikelola.');
        }

        return $next($request);
    }
}
