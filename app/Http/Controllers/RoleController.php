<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\QueryException;
use Illuminate\Pagination\LengthAwarePaginator;

class RoleController extends Controller
{
    // READ: tampilkan View, search, dan pagination.
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));

        $perPage = 10;
        $page = max(1, (int) $request->query('page', 1));

        $where = '';
        $params = [];

        // Cari nama role.
        if ($q !== '') {
            $where = " WHERE `Role` LIKE ?";
            $params[] = '%' . $q . '%';
        }

        // Hitung total data.
        $total = (int) DB::selectOne(
            "SELECT COUNT(*) AS total FROM v_role" . $where,
            $params
        )->total;

        $lastPage = max(1, (int) ceil($total / $perPage));
        $page = min($page, $lastPage);
        $offset = ($page - 1) * $perPage;

        // Ambil seluruh kolom View.
        $rows = DB::select(
            "SELECT * FROM v_role" . $where . "
             LIMIT ? OFFSET ?",
            array_merge($params, [$perPage, $offset])
        );

        // Buat pagination.
        $role = new LengthAwarePaginator(
            $rows,
            $total,
            $perPage,
            $page,
            [
                'path' => $request->url(),
                'query' => $request->query(),
            ]
        );

        return view('datamaster.role.index', compact('role', 'q'));
    }

    // CREATE: tampilkan form tambah.
    public function create()
    {
        return view('datamaster.role.create');
    }

    // INSERT: simpan role baru.
    public function store(Request $request)
    {
        $data = $request->validate([
            'nama_role' => 'required|string|max:100',
        ]);

        $nama = trim($data['nama_role']);

        if ($nama === '') {
            return back()
                ->withErrors(['nama_role' => 'Nama role wajib diisi.'])
                ->withInput();
        }

        // Cegah nama role duplikat.
        $duplicate = DB::selectOne(
            "SELECT * FROM `role`
             WHERE LOWER(nama_role) = LOWER(?)
             LIMIT 1",
            [$nama]
        );

        if ($duplicate) {
            return back()
                ->withErrors(['nama_role' => 'Nama role sudah digunakan.'])
                ->withInput();
        }

        DB::insert(
            "INSERT INTO `role` (nama_role) VALUES (?)",
            [$nama]
        );

        return redirect()
            ->route('role.index')
            ->with('success', 'Role berhasil ditambahkan.');
    }

    // EDIT: ambil data asli role.
    public function edit(int $id)
    {
        $role = DB::selectOne(
            "SELECT * FROM `role` WHERE idrole = ?",
            [$id]
        );

        if (!$role) {
            abort(404);
        }

        return view('datamaster.role.edit', compact('role'));
    }

    // UPDATE: simpan perubahan role.
    public function update(Request $request, int $id)
    {
        $data = $request->validate([
            'nama_role' => 'required|string|max:100',
        ]);

        $role = DB::selectOne(
            "SELECT * FROM `role` WHERE idrole = ?",
            [$id]
        );

        if (!$role) {
            abort(404);
        }

        $nama = trim($data['nama_role']);

        if ($nama === '') {
            return back()
                ->withErrors(['nama_role' => 'Nama role wajib diisi.'])
                ->withInput();
        }

        // Cegah nama duplikat dengan role lain.
        $duplicate = DB::selectOne(
            "SELECT * FROM `role`
             WHERE LOWER(nama_role) = LOWER(?)
               AND idrole <> ?
             LIMIT 1",
            [$nama, $id]
        );

        if ($duplicate) {
            return back()
                ->withErrors(['nama_role' => 'Nama role sudah digunakan.'])
                ->withInput();
        }

        DB::update(
            "UPDATE `role`
             SET nama_role = ?
             WHERE idrole = ?",
            [$nama, $id]
        );

        return redirect()
            ->route('role.index')
            ->with('success', 'Role berhasil diperbarui.');
    }

    // DELETE: hapus role tambahan yang belum dipakai.
    public function destroy(int $id)
    {
        $role = DB::selectOne(
            "SELECT * FROM `role` WHERE idrole = ?",
            [$id]
        );

        if (!$role) {
            abort(404);
        }

        // Lindungi lima role utama.
        if (in_array($id, [1, 2, 3, 4, 5], true)) {
            return back()->with(
                'error',
                'Role utama SUS Store tidak boleh dihapus.'
            );
        }

        // Cek pemakaian role pada User.
        $dipakai = DB::selectOne(
            "SELECT EXISTS(
                SELECT 1 FROM `user`
                WHERE idrole = ?
            ) AS total",
            [$id]
        );

        if ((int) $dipakai->total === 1) {
            return back()->with(
                'error',
                'Role tidak bisa dihapus karena sudah digunakan User.'
            );
        }

        try {
            DB::delete(
                "DELETE FROM `role` WHERE idrole = ?",
                [$id]
            );
        } catch (QueryException $e) {
            // Tangani relasi foreign key.
            if ($e->getCode() === '23000') {
                return back()->with(
                    'error',
                    'Role tidak bisa dihapus karena masih digunakan.'
                );
            }

            throw $e;
        }

        return redirect()
            ->route('role.index')
            ->with('success', 'Role berhasil dihapus.');
    }
}
