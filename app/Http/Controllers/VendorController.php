<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\QueryException;
use Illuminate\Pagination\LengthAwarePaginator;

class VendorController extends Controller
{
    // READ: tampilkan View, pencarian, filter, dan pagination.
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', '');

        $perPage = 10;
        $page = max(1, (int) $request->query('page', 1));

        $conditions = [];
        $params = [];

        // Cari nama vendor.
        if ($q !== '') {
            $conditions[] = "`Vendor` LIKE ?";
            $params[] = '%' . $q . '%';
        }

        // Filter status dari View.
        if ($status !== '') {
            $conditions[] = "`Status` = ?";
            $params[] = $status;
        }

        $where = $conditions
            ? ' WHERE ' . implode(' AND ', $conditions)
            : '';

        // Hitung total data.
        $total = (int) DB::selectOne(
            "SELECT COUNT(*) AS total
             FROM v_vendor" . $where,
            $params
        )->total;

        $lastPage = max(1, (int) ceil($total / $perPage));
        $page = min($page, $lastPage);
        $offset = ($page - 1) * $perPage;

        // Ambil semua kolom dari View.
        $rows = DB::select(
            "SELECT * FROM v_vendor" . $where . "
             LIMIT ? OFFSET ?",
            array_merge($params, [$perPage, $offset])
        );

        // Buat pagination.
        $vendor = new LengthAwarePaginator(
            $rows,
            $total,
            $perPage,
            $page,
            [
                'path' => $request->url(),
                'query' => $request->query(),
            ]
        );

        // Ambil pilihan status dari View.
        $statusOptions = DB::select(
            "SELECT DISTINCT `Status`
             FROM v_vendor
             WHERE `Status` IS NOT NULL
             ORDER BY `Status`"
        );

        return view('datamaster.vendor.index', compact(
            'vendor',
            'q',
            'status',
            'statusOptions'
        ));
    }

    // CREATE: tampilkan form tambah.
    public function create()
    {
        return view('datamaster.vendor.create');
    }

    // INSERT: simpan vendor baru.
    public function store(Request $request)
    {
        $data = $request->validate([
            'nama_vendor' => 'required|string|max:100',
            'badan_hukum' => 'required|in:P,C',
            'status' => 'required|in:A,N',
        ]);

        $nama = trim($data['nama_vendor']);

        if ($nama === '') {
            return back()
                ->withErrors([
                    'nama_vendor' => 'Nama vendor wajib diisi.'
                ])
                ->withInput();
        }

        // Cegah nama vendor duplikat.
        $duplicate = DB::selectOne(
            "SELECT * FROM vendor
             WHERE LOWER(nama_vendor) = LOWER(?)
             LIMIT 1",
            [$nama]
        );

        if ($duplicate) {
            return back()
                ->withErrors([
                    'nama_vendor' => 'Nama vendor sudah digunakan.'
                ])
                ->withInput();
        }

        // Simpan ke tabel vendor.
        DB::insert(
            "INSERT INTO vendor
             (nama_vendor, badan_hukum, status)
             VALUES (?, ?, ?)",
            [
                $nama,
                $data['badan_hukum'],
                $data['status'],
            ]
        );

        return redirect()
            ->route('vendor.index')
            ->with('success', 'Vendor berhasil ditambahkan.');
    }

    // EDIT: ambil data asli vendor.
    public function edit(int $id)
    {
        $vendor = DB::selectOne(
            "SELECT * FROM vendor
             WHERE idvendor = ?",
            [$id]
        );

        if (!$vendor) {
            abort(404);
        }

        return view('datamaster.vendor.edit', compact('vendor'));
    }

    // UPDATE: simpan perubahan vendor.
    public function update(Request $request, int $id)
    {
        $data = $request->validate([
            'nama_vendor' => 'required|string|max:100',
            'badan_hukum' => 'required|in:P,C',
            'status' => 'required|in:A,N',
        ]);

        // Periksa vendor.
        $vendor = DB::selectOne(
            "SELECT * FROM vendor
             WHERE idvendor = ?",
            [$id]
        );

        if (!$vendor) {
            abort(404);
        }

        $nama = trim($data['nama_vendor']);

        if ($nama === '') {
            return back()
                ->withErrors([
                    'nama_vendor' => 'Nama vendor wajib diisi.'
                ])
                ->withInput();
        }

        // Cegah nama duplikat.
        $duplicate = DB::selectOne(
            "SELECT * FROM vendor
             WHERE LOWER(nama_vendor) = LOWER(?)
               AND idvendor <> ?
             LIMIT 1",
            [$nama, $id]
        );

        if ($duplicate) {
            return back()
                ->withErrors([
                    'nama_vendor' => 'Nama vendor sudah digunakan.'
                ])
                ->withInput();
        }

        // Perbarui tabel vendor.
        DB::update(
            "UPDATE vendor
             SET nama_vendor = ?,
                 badan_hukum = ?,
                 status = ?
             WHERE idvendor = ?",
            [
                $nama,
                $data['badan_hukum'],
                $data['status'],
                $id,
            ]
        );

        return redirect()
            ->route('vendor.index')
            ->with('success', 'Vendor berhasil diperbarui.');
    }

    // DELETE: hapus vendor yang belum dipakai.
    public function destroy(int $id)
    {
        $vendor = DB::selectOne(
            "SELECT * FROM vendor
             WHERE idvendor = ?",
            [$id]
        );

        if (!$vendor) {
            abort(404);
        }

        // Periksa relasi pengadaan.
        $dipakai = DB::selectOne(
            "SELECT EXISTS(
                SELECT 1
                FROM pengadaan
                WHERE vendor_idvendor = ?
            ) AS total",
            [$id]
        );

        if ((int) $dipakai->total === 1) {
            return back()->with(
                'error',
                'Vendor tidak dapat dihapus karena sudah digunakan dalam Pengadaan.'
            );
        }

        try {
            // Hapus dari tabel vendor.
            DB::delete(
                "DELETE FROM vendor
                 WHERE idvendor = ?",
                [$id]
            );
        } catch (QueryException $e) {
            // Tangani relasi foreign key.
            if ($e->getCode() === '23000') {
                return back()->with(
                    'error',
                    'Vendor tidak dapat dihapus karena masih digunakan.'
                );
            }

            throw $e;
        }

        return redirect()
            ->route('vendor.index')
            ->with('success', 'Vendor berhasil dihapus.');
    }
}
