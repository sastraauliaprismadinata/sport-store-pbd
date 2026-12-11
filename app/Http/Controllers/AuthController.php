<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AuthController extends Controller
{
    // Menampilkan halaman Login.
    public function showLogin(Request $request)
    {
        if ($request->session()->has('store_user')) {
            return redirect()->route('dashboard');
        }

        return view('auth.login');
    }

    // Memproses Login menggunakan raw SQL.
    public function login(Request $request)
    {
        $validated = $request->validate([
            'username' => 'required|string|max:45',
            'password' => 'required|string',
        ]);

        // Ambil user beserta nama role dari database.
        $user = DB::selectOne("
            SELECT
                u.iduser,
                u.username,
                u.password,
                u.idrole,
                r.nama_role
            FROM `user` AS u
            INNER JOIN `role` AS r
                ON u.idrole = r.idrole
            WHERE u.username = ?
            LIMIT 1
        ", [$validated['username']]);

        // Sementara: cocokkan password plaintext.
        // Hanya untuk pengujian lokal.
        if (
            !$user ||
            !hash_equals(
                (string) $user->password,
                (string) $validated['password']
            )
        ) {
            return back()
                ->withErrors([
                    'username' => 'Username atau password salah.',
                ])
                ->onlyInput('username');
        }

        // Ganti ID session setelah Login berhasil.
        $request->session()->regenerate();

        // Simpan identitas dan role ke session.
        // Password tidak dimasukkan ke session.
        $request->session()->put('store_user', [
            'iduser'    => $user->iduser,
            'username'  => $user->username,
            'idrole'    => $user->idrole,
            'nama_role' => $user->nama_role,
        ]);

        return redirect()->route('dashboard');
    }

    // Menghapus session ketika Logout.
    public function logout(Request $request)
    {
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('login')
            ->with('success', 'Berhasil logout.');
    }
}
