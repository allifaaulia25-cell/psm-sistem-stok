<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Laravel\Socialite\Facades\Socialite;

class GoogleController extends Controller
{
    public function redirect()
    {
        return Socialite::driver('google')->redirect();
    }

    public function callback(Request $request)
    {
        try {
            $google = Socialite::driver('google')->user();
        } catch (\Exception $e) {
            report($e);

            return redirect()->route('login')
                ->withErrors(['email' => 'Login Google gagal. Coba lagi.']);
        }

        if (! $google->getEmail() || ! ($google->user['email_verified'] ?? false)) {
            return redirect()->route('login')
                ->withErrors(['email' => 'Email Google belum terverifikasi.']);
        }

        $user = User::firstOrNew(['email' => $google->getEmail()]);

        // Akun baru: dibuat menunggu persetujuan owner, lalu diminta membuat password
        if (! $user->exists) {
            $user->forceFill([
                'name' => $google->getName() ?: $google->getEmail(),
                'is_active' => false,
                'password' => null,
                'email_verified_at' => now(),
            ])->save();

            $request->session()->put('google_daftar_id', $user->id);

            return redirect()->route('google.password');
        }

        if (! $user->is_active) {
            $pesan = $user->disetujui_at
                ? 'Akunmu dinonaktifkan. Hubungi owner.'
                : 'Akunmu masih menunggu persetujuan owner.';

            return redirect()->route('login')->withErrors(['email' => $pesan]);
        }

        if (! $user->role) {
            return redirect()->route('login')
                ->withErrors(['email' => 'Akunmu belum punya role. Hubungi owner.']);
        }

        // Pengaman: hapus password yang dibuat sebelum email terbukti
        if (! $user->email_verified_at) {
            $user->forceFill([
                'password' => null,
                'email_verified_at' => now(),
            ])->save();
        }

        Auth::login($user, true);
        $request->session()->regenerate();

        return redirect()->route('dashboard');
    }

    public function formPassword(Request $request)
    {
        $user = $this->akunBaru($request);

        if (! $user) {
            return redirect()->route('login');
        }

        return view('auth.google-password', compact('user'));
    }

    public function simpanPassword(Request $request)
    {
        $user = $this->akunBaru($request);

        if (! $user) {
            return redirect()->route('login');
        }

        $data = $request->validate([
            'password' => ['required', 'min:8'],
        ], [
            'password.required' => 'Password wajib diisi.',
            'password.min' => 'Password minimal 8 karakter.',
        ]);

        $user->forceFill(['password' => Hash::make($data['password'])])->save();

        $request->session()->forget('google_daftar_id');

        return redirect()->route('login')
            ->with('pendaftaran', 'Akunmu menunggu persetujuan owner. Kamu bisa masuk setelah owner mengaktifkannya.');
    }

    // Akun yang baru dibuat lewat Google di sesi ini, belum punya password dan belum disetujui
    private function akunBaru(Request $request): ?User
    {
        $id = $request->session()->get('google_daftar_id');

        if (! $id) {
            return null;
        }

        $user = User::find($id);

        if (! $user || $user->password || $user->is_active || $user->disetujui_at) {
            $request->session()->forget('google_daftar_id');

            return null;
        }

        return $user;
    }
}