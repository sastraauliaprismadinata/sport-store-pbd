<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\QueryException;
use Illuminate\Pagination\LengthAwarePaginator;

class MarginController extends Controller
{
    // READ: tampilkan View, pencarian, filter, dan pagination.
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', '');

        $perPage = 10;
        $page = max(1, (int) $request->query('page', 1));

        // Ambil pilihan status dari View.
        $statusOptions = DB::select(
            "SELECT DISTINCT `Status`
             FROM v_margin_penjualan
             ORDER BY `Status`"
        );

        $conditions = [];
        $params = [];

        // Cari persentase atau nama user.
        if ($q !== '') {
            $conditions[] = "(
                CAST(`Persen` AS CHAR) LIKE ?
                OR `Nama User` LIKE ?
            )";

            $params[] = '%' . $q . '%';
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
             FROM v_margin_penjualan" . $where,
            $params
        )->total;

        $lastPage = max(1, (int) ceil($total / $perPage));
        $page = min($page, $lastPage);
        $offset = ($page - 1) * $perPage;

        // Ambil seluruh kolom langsung dari View.
        $rows = DB::select(
            "SELECT * FROM v_margin_penjualan"
                . $where .
                " LIMIT ? OFFSET ?",
            array_merge($params, [$perPage, $offset])
        );

        // Buat pagination.
        $margin = new LengthAwarePaginator(
            $rows,
            $total,
            $perPage,
            $page,
            [
                'path' => $request->url(),
                'query' => $request->query(),
            ]
        );

        // Ambil margin aktif dari View.
        $activeMargin = DB::selectOne(
            "SELECT * FROM v_margin_penjualan
             WHERE `Status` = ?
             ORDER BY `No` DESC
             LIMIT 1",
            ['Aktif']
        );

        // Ambil ID margin pada halaman saat ini.
        $ids = array_map(
            fn($item) => (int) $item->{'No'},
            $rows
        );

        $usedIds = [];

        // Periksa margin yang sudah dipakai Penjualan.
        if (!empty($ids)) {
            $placeholders = implode(
                ', ',
                array_fill(0, count($ids), '?')
            );

            $used = DB::select(
                "SELECT DISTINCT idmargin_penjualan
                 FROM penjualan
                 WHERE idmargin_penjualan IN ($placeholders)",
                $ids
            );

            $usedIds = array_map(
                fn($item) => (int) $item->idmargin_penjualan,
                $used
            );
        }

        return view('datamaster.margin.index', compact(
            'margin',
            'activeMargin',
            'usedIds',
            'statusOptions',
            'q',
            'status'
        ));
    }

    // CREATE: tampilkan form tambah.
    public function create()
    {
        return view('datamaster.margin.create');
    }

    // INSERT: simpan margin baru.
    public function store(Request $request)
    {
        $data = $request->validate([
            'persen' => 'required|numeric|gt:0|decimal:0,2',
        ]);

        // Ambil ID user dari session.
        $iduser = (int) session('store_user.iduser');

        // Simpan margin dengan status tidak aktif.
        DB::insert(
            "INSERT INTO margin_penjualan
             (created_at, persen, status, iduser, updated_at)
             VALUES (NOW(), ?, 0, ?, NOW())",
            [
                (float) $data['persen'],
                $iduser,
            ]
        );

        return redirect()
            ->route('margin.index')
            ->with(
                'success',
                'Margin berhasil ditambahkan. Klik Aktifkan untuk menggunakannya.'
            );
    }

    // EDIT: ambil data asli margin.
    public function edit(int $id)
    {
        $margin = DB::selectOne(
            "SELECT * FROM margin_penjualan
             WHERE idmargin_penjualan = ?",
            [$id]
        );

        if (!$margin) {
            abort(404);
        }

        // Margin aktif tidak bisa diedit.
        if ((int) $margin->status === 1) {
            return redirect()
                ->route('margin.index')
                ->with(
                    'error',
                    'Margin aktif tidak bisa diedit.'
                );
        }

        // Margin yang sudah dipakai tidak bisa diedit.
        if ($this->sudahDipakai($id)) {
            return redirect()
                ->route('margin.index')
                ->with(
                    'error',
                    'Margin sudah digunakan dalam Penjualan.'
                );
        }

        return view('datamaster.margin.edit', compact('margin'));
    }

    // UPDATE: ubah persentase margin.
    public function update(Request $request, int $id)
    {
        $data = $request->validate([
            'persen' => 'required|numeric|gt:0|decimal:0,2',
        ]);

        $margin = DB::selectOne(
            "SELECT * FROM margin_penjualan
             WHERE idmargin_penjualan = ?",
            [$id]
        );

        if (!$margin) {
            abort(404);
        }

        // Cegah perubahan margin aktif.
        if ((int) $margin->status === 1) {
            return back()->with(
                'error',
                'Margin aktif tidak bisa diedit.'
            );
        }

        // Cegah perubahan margin yang sudah dipakai.
        if ($this->sudahDipakai($id)) {
            return back()->with(
                'error',
                'Margin sudah digunakan dalam Penjualan.'
            );
        }

        // Simpan perubahan persentase.
        DB::update(
            "UPDATE margin_penjualan
             SET persen = ?, updated_at = NOW()
             WHERE idmargin_penjualan = ?
               AND status = 0
               AND NOT EXISTS (
                   SELECT 1 FROM penjualan
                   WHERE idmargin_penjualan = ?
               )",
            [
                (float) $data['persen'],
                $id,
                $id,
            ]
        );

        return redirect()
            ->route('margin.index')
            ->with('success', 'Margin berhasil diperbarui.');
    }

    // DELETE: hapus margin yang belum dipakai.
    public function destroy(int $id)
    {
        $margin = DB::selectOne(
            "SELECT * FROM margin_penjualan
             WHERE idmargin_penjualan = ?",
            [$id]
        );

        if (!$margin) {
            abort(404);
        }

        // Cegah hapus margin aktif.
        if ((int) $margin->status === 1) {
            return back()->with(
                'error',
                'Margin aktif tidak boleh dihapus.'
            );
        }

        // Cegah hapus margin yang sudah dipakai.
        if ($this->sudahDipakai($id)) {
            return back()->with(
                'error',
                'Margin sudah digunakan dalam Penjualan.'
            );
        }

        try {
            // Hapus margin yang tidak digunakan.
            $deleted = DB::delete(
                "DELETE FROM margin_penjualan
                 WHERE idmargin_penjualan = ?
                   AND status = 0
                   AND NOT EXISTS (
                       SELECT 1 FROM penjualan
                       WHERE idmargin_penjualan = ?
                   )",
                [$id, $id]
            );
        } catch (QueryException $e) {
            // Tangani relasi foreign key.
            if ($e->getCode() === '23000') {
                return back()->with(
                    'error',
                    'Margin tidak dapat dihapus karena masih digunakan.'
                );
            }

            throw $e;
        }

        if ($deleted === 0) {
            return back()->with(
                'error',
                'Margin tidak dapat dihapus.'
            );
        }

        return redirect()
            ->route('margin.index')
            ->with('success', 'Margin berhasil dihapus.');
    }

    // ACTIVATE: aktifkan margin menggunakan Stored Procedure.
    public function activate(int $id)
    {
        $margin = DB::selectOne(
            "SELECT * FROM margin_penjualan
             WHERE idmargin_penjualan = ?",
            [$id]
        );

        if (!$margin) {
            abort(404);
        }

        // Cegah aktivasi ulang.
        if ((int) $margin->status === 1) {
            return redirect()
                ->route('margin.index')
                ->with('success', 'Margin tersebut sudah aktif.');
        }

        // Siapkan parameter OUTPUT.
        DB::statement('SET @margin_berhasil = 0');

        // Panggil Stored Procedure.
        DB::statement(
            'CALL sp_margin_aktif(?, @margin_berhasil)',
            [$id]
        );

        // Baca hasil Stored Procedure.
        $result = DB::selectOne(
            'SELECT @margin_berhasil AS berhasil'
        );

        if ((int) $result->berhasil !== 1) {
            return back()->with(
                'error',
                'Margin gagal diaktifkan.'
            );
        }

        return redirect()
            ->route('margin.index')
            ->with('success', 'Margin berhasil diaktifkan.');
    }

    // Periksa pemakaian margin di Penjualan.
    private function sudahDipakai(int $id): bool
    {
        $dipakai = DB::selectOne(
            "SELECT EXISTS(
                SELECT 1 FROM penjualan
                WHERE idmargin_penjualan = ?
            ) AS total",
            [$id]
        );

        return (int) $dipakai->total === 1;
    }
}
