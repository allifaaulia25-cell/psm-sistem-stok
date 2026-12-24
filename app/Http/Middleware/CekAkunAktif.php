<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CekAkunAktif
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();

        if ($user && ! $user->is_active) {
            return $this->keluar(
                $request,
                $user->disetujui_at
                    ? 'Akunmu dinonaktifkan. Hubungi owner.'
                    : 'Akunmu masih menunggu persetujuan owner.'
            );
        }

        if ($user && ! $user->role) {
            return $this->keluar($request, 'Akunmu belum punya role. Hubungi owner.');
        }

        return $next($request);
    }

    private function keluar(Request $request, string $pesan): Response
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->withErrors(['email' => $pesan]);
    }
}