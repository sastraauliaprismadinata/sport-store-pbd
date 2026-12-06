<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckStoreRole
{
    public function handle(
        Request $request,
        Closure $next,
        string ...$allowedRoles
    ): Response {
        $user = $request->session()->get('store_user');

        // Pastikan pengguna sudah Login.
        if (!is_array($user) || !isset($user['idrole'])) {
            return redirect()->route('login');
        }

        // Periksa apakah ID role termasuk yang diizinkan.
        $roleId = (int) $user['idrole'];

        $allowedIds = array_map('intval', $allowedRoles);

        if (!in_array($roleId, $allowedIds, true)) {
            abort(403, 'Kamu tidak punya akses ke halaman ini.');
        }

        return $next($request);
    }
}
