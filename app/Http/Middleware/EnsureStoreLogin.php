<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class EnsureStoreLogin
{
    public function handle(Request $request, Closure $next): Response
    {
        // Cek apakah pengguna memiliki session Login.
        $sessionUser = $request->session()->get('store_user');

        if (!is_array($sessionUser) || !isset($sessionUser['iduser'])) {
            return redirect()->route('login');
        }

        // Cek ulang akun dan role dari database.
        // Jika role berubah, hak akses ikut diperbarui.
        $user = DB::selectOne("
            SELECT
                u.iduser,
                u.username,
                u.idrole,
                r.nama_role
            FROM `user` AS u
            INNER JOIN `role` AS r
                ON u.idrole = r.idrole
            WHERE u.iduser = ?
            LIMIT 1
        ", [$sessionUser['iduser']]);

        // Jika akun sudah dihapus, paksa Logout.
        if (!$user) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login');
        }

        // Perbarui identitas dan role di session.
        $request->session()->put('store_user', [
            'iduser'    => $user->iduser,
            'username'  => $user->username,
            'idrole'    => $user->idrole,
            'nama_role' => $user->nama_role,
        ]);

        return $next($request);
    }
}
