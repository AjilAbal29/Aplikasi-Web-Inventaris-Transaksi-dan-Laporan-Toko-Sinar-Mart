<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function showLogin()
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $request->validate([
            'username' => 'required|string',
            'password' => 'required|string',
        ]);

        $user = User::where('username', $request->username)->first();

                // Cek user ada, aktif, dan password ter-hash cocok
        if ($user && $user->aktif && Hash::check($request->password, $user->password_hash)) {
            // Aplikasi web untuk Pemilik, Admin Gudang, dan Pemasok
            if (!in_array($user->peran, ['pemilik', 'admin_gudang', 'pemasok', 'kasir'])) {
                return back()->withErrors(['username' => 'Peran akun tidak dikenali.']);
            }

            Auth::login($user);
            $request->session()->regenerate(); // Sesi aman (cegah session fixation)

            return redirect()->intended(route('dashboard'));
        }

        if ($user && $user->aktif && Hash::check($request->password, $user->password_hash)) {
            // Aplikasi web hanya untuk Pemilik dan Admin Gudang
            if (!in_array($user->peran, ['pemilik', 'admin_gudang'])) {
                return back()->withErrors(['username' => 'Peran Kasir tidak memiliki akses ke aplikasi web ini.']);
            }

            Auth::login($user);
            $request->session()->regenerate(); // Sesi aman (cegah session fixation)

            return redirect()->intended(route('dashboard'));
        }

        return back()->withErrors(['username' => 'Username atau password salah, atau akun tidak aktif.'])->withInput();
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login');
    }
}
