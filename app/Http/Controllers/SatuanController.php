<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\QueryException;
use Illuminate\Pagination\LengthAwarePaginator;

class SatuanController extends Controller
{
    // READ: tampilkan View, search, dan pagination.
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));

        $perPage = 10;
        $page = max(1, (int) $request->query('page', 1));

        $where = '';
        $params = [];

        // Cari nama satuan.
        if ($q !== '') {
            $where = " WHERE `Satuan` LIKE ?";
            $params[] = '%' . $q . '%';
        }

        // Hitung total data.
        $total = (int) DB::selectOne(
            "SELECT COUNT(*) AS total FROM v_satuan" . $where,
            $params
        )->total;

        $lastPage = max(1, (int) ceil($total / $perPage));
        $page = min($page, $lastPage);
        $offset = ($page - 1) * $perPage;

        // Ambil seluruh kolom View.
        $rows = DB::select(
            "SELECT * FROM v_satuan" . $where . "
             LIMIT ? OFFSET ?",
            array_merge($params, [$perPage, $offset])
        );

        // Buat pagination.
        $satuan = new LengthAwarePaginator(
            $rows,
            $total,
            $perPage,
            $page,
            [
                'path' => $request->url(),
                'query' => $request->query(),
            ]
        );

        return view('datamaster.satuan.index', compact('satuan', 'q'));
    }

    // CREATE: tampilkan form tambah.
    public function create()
    {
        return view('datamaster.satuan.create');
    }

    // INSERT: simpan satuan baru.
    public function store(Request $request)
    {
        $data = $request->validate([
            'nama_satuan' => 'required|string|max:45',
            'status' => 'required|in:0,1',
        ]);

        $nama = trim($data['nama_satuan']);

        if ($nama === '') {
            return back()
                ->withErrors(['nama_satuan' => 'Nama satuan wajib diisi.'])
                ->withInput();
        }

        // Cegah nama satuan duplikat.
        $duplicate = DB::selectOne(
            "SELECT * FROM satuan
             WHERE LOWER(nama_satuan) = LOWER(?)
             LIMIT 1",
            [$nama]
        );

        if ($duplicate) {
            return back()
                ->withErrors(['nama_satuan' => 'Nama satuan sudah digunakan.'])
                ->withInput();
        }

        DB::insert(
            "INSERT INTO satuan (nama_satuan, status)
             VALUES (?, ?)",
            [
                $nama,
                (int) $data['status'],
            ]
        );

        return redirect()
            ->route('satuan.index')
            ->with('success', 'Satuan berhasil ditambahkan.');
    }

    // EDIT: ambil data asli satuan.
    public function edit(int $id)
    {
        $satuan = DB::selectOne(
            "SELECT * FROM satuan WHERE idsatuan = ?",
            [$id]
        );

        if (!$satuan) {
            abort(404);
        }

        return view('datamaster.satuan.edit', compact('satuan'));
    }

    // UPDATE: simpan perubahan satuan.
    public function update(Request $request, int $id)
    {
        $data = $request->validate([
            'nama_satuan' => 'required|string|max:45',
            'status' => 'required|in:0,1',
        ]);

        $satuan = DB::selectOne(
            "SELECT * FROM satuan WHERE idsatuan = ?",
            [$id]
        );

        if (!$satuan) {
            abort(404);
        }

        $nama = trim($data['nama_satuan']);

        if ($nama === '') {
            return back()
                ->withErrors(['nama_satuan' => 'Nama satuan wajib diisi.'])
                ->withInput();
        }

        // Cegah nama duplikat dengan satuan lain.
        $duplicate = DB::selectOne(
            "SELECT * FROM satuan
             WHERE LOWER(nama_satuan) = LOWER(?)
               AND idsatuan <> ?
             LIMIT 1",
            [$nama, $id]
        );

        if ($duplicate) {
            return back()
                ->withErrors(['nama_satuan' => 'Nama satuan sudah digunakan.'])
                ->withInput();
        }

        DB::update(
            "UPDATE satuan
             SET nama_satuan = ?, status = ?
             WHERE idsatuan = ?",
            [
                $nama,
                (int) $data['status'],
                $id,
            ]
        );

        return redirect()
            ->route('satuan.index')
            ->with('success', 'Satuan berhasil diperbarui.');
    }

    // DELETE: hapus satuan yang belum dipakai barang.
    public function destroy(int $id)
    {
        $satuan = DB::selectOne(
            "SELECT * FROM satuan WHERE idsatuan = ?",
            [$id]
        );

        if (!$satuan) {
            abort(404);
        }

        // Cek pemakaian pada Barang.
        $dipakai = DB::selectOne(
            "SELECT EXISTS(
                SELECT 1 FROM barang
                WHERE idsatuan = ?
            ) AS total",
            [$id]
        );

        if ((int) $dipakai->total === 1) {
            return back()->with(
                'error',
                'Satuan tidak bisa dihapus karena sudah digunakan Barang.'
            );
        }

        try {
            DB::delete(
                "DELETE FROM satuan WHERE idsatuan = ?",
                [$id]
            );
        } catch (QueryException $e) {
            // Tangani relasi foreign key.
            if ($e->getCode() === '23000') {
                return back()->with(
                    'error',
                    'Satuan tidak bisa dihapus karena masih digunakan.'
                );
            }

            throw $e;
        }

        return redirect()
            ->route('satuan.index')
            ->with('success', 'Satuan berhasil dihapus.');
    }
}
