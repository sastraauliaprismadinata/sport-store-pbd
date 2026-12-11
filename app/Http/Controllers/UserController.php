<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\QueryException;
use Illuminate\Pagination\LengthAwarePaginator;

class UserController extends Controller
{
    // READ: tampilkan View, search, filter, dan pagination.
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $roleFilter = (string) $request->query('role', '');

        $perPage = 10;
        $page = max(1, (int) $request->query('page', 1));

        // Ambil pilihan role utama.
        $roles = DB::select(
            "SELECT * FROM `role`
             WHERE idrole BETWEEN 1 AND 5
             ORDER BY idrole"
        );

        $where = [];
        $params = [];

        // Cari username atau nama role.
        if ($q !== '') {
            $where[] = "(`Nama` LIKE ? OR `Role` LIKE ?)";
            $params[] = '%' . $q . '%';
            $params[] = '%' . $q . '%';
        }

        // Filter berdasarkan nama role dari View.
        if ($roleFilter !== '') {
            $where[] = "`Role` = ?";
            $params[] = $roleFilter;
        }

        $sqlWhere = $where
            ? ' WHERE ' . implode(' AND ', $where)
            : '';

        // Hitung total data.
        $total = (int) DB::selectOne(
            "SELECT COUNT(*) AS total FROM v_user" . $sqlWhere,
            $params
        )->total;

        $lastPage = max(1, (int) ceil($total / $perPage));
        $page = min($page, $lastPage);
        $offset = ($page - 1) * $perPage;

        // Ambil seluruh kolom View.
        $rows = DB::select(
            "SELECT * FROM v_user" . $sqlWhere . "
             LIMIT ? OFFSET ?",
            array_merge($params, [$perPage, $offset])
        );

        // Buat pagination.
        $users = new LengthAwarePaginator(
            $rows,
            $total,
            $perPage,
            $page,
            [
                'path' => $request->url(),
                'query' => $request->query(),
            ]
        );

        return view('datamaster.user.index', compact(
            'users',
            'roles',
            'q',
            'roleFilter'
        ));
    }

    // CREATE: tampilkan form dan pilihan role.
    public function create()
    {
        $roles = DB::select(
            "SELECT * FROM `role`
             WHERE idrole BETWEEN 1 AND 5
             ORDER BY idrole"
        );

        return view('datamaster.user.create', compact('roles'));
    }

    // INSERT: simpan akun baru.
    public function store(Request $request)
    {
        $data = $request->validate([
            'username' => 'required|string|max:45',
            'password' => 'required|string|min:6|max:100',
            'idrole' => 'required|integer|in:1,2,3,4,5',
        ]);

        $username = trim($data['username']);

        if ($username === '') {
            return back()
                ->withErrors(['username' => 'Username wajib diisi.'])
                ->withInput($request->except('password'));
        }

        // Cegah username duplikat.
        $duplicate = DB::selectOne(
            "SELECT * FROM `user`
             WHERE LOWER(username) = LOWER(?)
             LIMIT 1",
            [$username]
        );

        if ($duplicate) {
            return back()
                ->withErrors(['username' => 'Username sudah digunakan.'])
                ->withInput($request->except('password'));
        }

        // Pastikan role tersedia.
        $role = DB::selectOne(
            "SELECT * FROM `role` WHERE idrole = ?",
            [(int) $data['idrole']]
        );

        if (!$role) {
            return back()
                ->withErrors(['idrole' => 'Role tidak ditemukan.'])
                ->withInput($request->except('password'));
        }

        // Simpan akun demo lokal.
        DB::insert(
            "INSERT INTO `user` (username, password, idrole)
             VALUES (?, ?, ?)",
            [
                $username,
                $data['password'],
                (int) $data['idrole'],
            ]
        );

        return redirect()
            ->route('user.index')
            ->with('success', 'User berhasil ditambahkan.');
    }

    // EDIT: ambil data asli tanpa menampilkan password.
    public function edit(int $id)
    {
        $user = DB::selectOne(
            "SELECT iduser, username, idrole
             FROM `user`
             WHERE iduser = ?",
            [$id]
        );

        if (!$user) {
            abort(404);
        }

        $roles = DB::select(
            "SELECT * FROM `role`
             WHERE idrole BETWEEN 1 AND 5
             ORDER BY idrole"
        );

        return view('datamaster.user.edit', compact('user', 'roles'));
    }

    // UPDATE: ubah username, role, dan password opsional.
    public function update(Request $request, int $id)
    {
        $data = $request->validate([
            'username' => 'required|string|max:45',
            'password' => 'nullable|string|min:6|max:100',
            'idrole' => 'required|integer|in:1,2,3,4,5',
        ]);

        $user = DB::selectOne(
            "SELECT * FROM `user` WHERE iduser = ?",
            [$id]
        );

        if (!$user) {
            abort(404);
        }

        $username = trim($data['username']);
        $newRole = (int) $data['idrole'];
        $loginId = (int) session('store_user.iduser');

        if ($username === '') {
            return back()
                ->withErrors(['username' => 'Username wajib diisi.'])
                ->withInput($request->except('password'));
        }

        // Role akun yang sedang login tidak boleh diganti.
        if ($loginId === $id && $newRole !== (int) $user->idrole) {
            return back()
                ->with('error', 'Role akun yang sedang login tidak bisa diubah.')
                ->withInput($request->except('password'));
        }

        // Owner terakhir harus tetap menjadi Owner.
        if ((int) $user->idrole === 1 && $newRole !== 1) {
            $jumlahOwner = (int) DB::selectOne(
                "SELECT COUNT(*) AS total
                 FROM `user`
                 WHERE idrole = 1"
            )->total;

            if ($jumlahOwner <= 1) {
                return back()
                    ->with('error', 'Owner terakhir tidak boleh diganti role.')
                    ->withInput($request->except('password'));
            }
        }

        // Pastikan role baru tersedia.
        $role = DB::selectOne(
            "SELECT * FROM `role` WHERE idrole = ?",
            [$newRole]
        );

        if (!$role) {
            return back()
                ->withErrors(['idrole' => 'Role tidak ditemukan.'])
                ->withInput($request->except('password'));
        }

        // Cegah username duplikat.
        $duplicate = DB::selectOne(
            "SELECT * FROM `user`
             WHERE LOWER(username) = LOWER(?)
               AND iduser <> ?
             LIMIT 1",
            [$username, $id]
        );

        if ($duplicate) {
            return back()
                ->withErrors(['username' => 'Username sudah digunakan.'])
                ->withInput($request->except('password'));
        }

        // Ubah password hanya jika diisi.
        if (!empty($data['password'])) {
            DB::update(
                "UPDATE `user`
                 SET username = ?, password = ?, idrole = ?
                 WHERE iduser = ?",
                [$username, $data['password'], $newRole, $id]
            );
        } else {
            DB::update(
                "UPDATE `user`
                 SET username = ?, idrole = ?
                 WHERE iduser = ?",
                [$username, $newRole, $id]
            );
        }

        // Sinkronkan username pada session.
        if ($loginId === $id) {
            session()->put('store_user.username', $username);
        }

        return redirect()
            ->route('user.index')
            ->with('success', 'User berhasil diperbarui.');
    }

    // DELETE: hapus akun tanpa relasi transaksi.
    public function destroy(int $id)
    {
        $user = DB::selectOne(
            "SELECT * FROM `user` WHERE iduser = ?",
            [$id]
        );

        if (!$user) {
            abort(404);
        }

        // Cegah hapus akun sendiri.
        if ((int) session('store_user.iduser') === $id) {
            return back()->with(
                'error',
                'Akun yang sedang login tidak boleh dihapus.'
            );
        }

        // Cegah hapus Owner terakhir.
        if ((int) $user->idrole === 1) {
            $jumlahOwner = (int) DB::selectOne(
                "SELECT COUNT(*) AS total
                 FROM `user`
                 WHERE idrole = 1"
            )->total;

            if ($jumlahOwner <= 1) {
                return back()->with(
                    'error',
                    'Owner terakhir tidak boleh dihapus.'
                );
            }
        }

        // Cek penggunaan akun dalam transaksi.
        $dipakai = DB::selectOne(
            "SELECT (
                EXISTS(SELECT 1 FROM margin_penjualan WHERE iduser = ?)
                OR EXISTS(SELECT 1 FROM pengadaan WHERE user_iduser = ?)
                OR EXISTS(SELECT 1 FROM penerimaan WHERE iduser = ?)
                OR EXISTS(SELECT 1 FROM penjualan WHERE iduser = ?)
                OR EXISTS(SELECT 1 FROM retur WHERE iduser = ?)
            ) AS total",
            [$id, $id, $id, $id, $id]
        );

        if ((int) $dipakai->total === 1) {
            return back()->with(
                'error',
                'User tidak bisa dihapus karena memiliki riwayat transaksi atau margin.'
            );
        }

        try {
            DB::delete(
                "DELETE FROM `user` WHERE iduser = ?",
                [$id]
            );
        } catch (QueryException $e) {
            // Tangani relasi foreign key.
            if ($e->getCode() === '23000') {
                return back()->with(
                    'error',
                    'User tidak bisa dihapus karena masih digunakan.'
                );
            }

            throw $e;
        }

        return redirect()
            ->route('user.index')
            ->with('success', 'User berhasil dihapus.');
    }
}
