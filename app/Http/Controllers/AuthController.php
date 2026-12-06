<?php

namespace App\Http\Controllers;

use App\Models\Petugas;
use App\Support\Aktivitas;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $petugas = Petugas::where('username', $data['username'])->first();

        if (! $petugas || ! $this->passwordCocok($petugas, $data['password'])) {
            Aktivitas::catat('login_gagal', $petugas, 'Login gagal dengan username "'.mb_substr($data['username'], 0, 30).'"', [], $petugas);

            return back()->withInput($request->only('username'))
                ->withErrors(['username' => 'Username atau password salah.']);
        }

        Auth::login($petugas, $request->boolean('ingat'));
        $request->session()->regenerate();
        Aktivitas::catat('login', $petugas, $petugas->nama_petugas.' masuk');

        return redirect()->intended(route('dashboard'))
            ->with('toast', ['type' => 'success', 'title' => 'Selamat datang, '.$petugas->nama_petugas]);
    }

    /**
     * Password di aplikasi lama disimpan sebagai teks biasa. Saat petugas
     * berhasil login dengan password lama, password langsung di-hash.
     */
    private function passwordCocok(Petugas $petugas, string $password): bool
    {
        $tersimpan = (string) $petugas->password;

        if (password_get_info($tersimpan)['algo'] !== null) {
            return Hash::check($password, $tersimpan);
        }

        if (! hash_equals($tersimpan, $password)) {
            return false;
        }

        $petugas->forceFill(['password' => Hash::make($password)])->save();

        return true;
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('toast', ['type' => 'info', 'title' => 'Anda telah keluar']);
    }
}
