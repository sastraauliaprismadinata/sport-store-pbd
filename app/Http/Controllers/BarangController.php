<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\QueryException;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Validation\Rule;

class BarangController extends Controller
{
    // Ambil pilihan jenis dari database.
    private function pilihanJenis(): array
    {
        return DB::select("
            SELECT DISTINCT
                b.jenis AS kode,
                v.`Jenis` AS label
            FROM barang b
            JOIN v_barang v ON v.`No` = b.idbarang
            WHERE v.`Jenis` IS NOT NULL
            ORDER BY label
        ");
    }

    // READ: tampilkan View dengan pencarian, filter, dan pagination.
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $jenis = (string) $request->query('jenis', '');
        $status = (string) $request->query('status', '');

        $perPage = 10;
        $page = max(1, (int) $request->query('page', 1));

        $conditions = [];
        $params = [];

        // Cari nama barang.
        if ($q !== '') {
            $conditions[] = "`Barang` LIKE ?";
            $params[] = '%' . $q . '%';
        }

        // Filter jenis berdasarkan hasil View.
        if ($jenis !== '') {
            $conditions[] = "`Jenis` = ?";
            $params[] = $jenis;
        }

        // Filter status berdasarkan hasil View.
        if ($status !== '') {
            $conditions[] = "`status` = ?";
            $params[] = $status;
        }

        $where = $conditions
            ? ' WHERE ' . implode(' AND ', $conditions)
            : '';

        // Hitung jumlah data untuk pagination.
        $total = (int) DB::selectOne(
            "SELECT COUNT(*) AS total FROM v_barang" . $where,
            $params
        )->total;

        $lastPage = max(1, (int) ceil($total / $perPage));
        $page = min($page, $lastPage);
        $offset = ($page - 1) * $perPage;

        // Ambil semua kolom langsung dari View.
        $rows = DB::select(
            "SELECT * FROM v_barang" . $where . "
            ORDER BY `No` ASC
             LIMIT ? OFFSET ?",
            array_merge($params, [$perPage, $offset])
        );

        $barangs = new LengthAwarePaginator(
            $rows,
            $total,
            $perPage,
            $page,
            [
                'path' => $request->url(),
                'query' => $request->query(),
            ]
        );

        // Ambil pilihan filter dari View.
        $jenisFilters = DB::select(
            "SELECT DISTINCT `Jenis`
             FROM v_barang
             WHERE `Jenis` IS NOT NULL
             ORDER BY `Jenis`"
        );

        $statusFilters = DB::select(
            "SELECT DISTINCT `status`
             FROM v_barang
             WHERE `status` IS NOT NULL
             ORDER BY `status`"
        );

        return view('datamaster.barang.index', compact(
            'barangs',
            'q',
            'jenis',
            'status',
            'jenisFilters',
            'statusFilters'
        ));
    }

    // CREATE: tampilkan form dan pilihan master.
    public function create()
    {
        $satuans = DB::select(
            "SELECT * FROM satuan
             WHERE status = 1
             ORDER BY nama_satuan"
        );

        $jenisOptions = $this->pilihanJenis();

        return view('datamaster.barang.create', compact(
            'satuans',
            'jenisOptions'
        ));
    }

    // INSERT: simpan barang baru.
    public function store(Request $request)
    {
        $kodeJenis = array_map(
            fn($item) => $item->kode,
            $this->pilihanJenis()
        );

        $data = $request->validate([
            'jenis' => ['required', Rule::in($kodeJenis)],
            'nama' => 'required|string|max:45',
            'idsatuan' => 'required|integer|min:1',
            'status' => 'required|in:0,1',
            'harga' => 'required|integer|min:0|max:2147483647',
        ]);

        $nama = trim($data['nama']);

        if ($nama === '') {
            return back()
                ->withErrors(['nama' => 'Nama barang wajib diisi.'])
                ->withInput();
        }

        // Pastikan satuan tersedia dan aktif.
        $satuan = DB::selectOne(
            "SELECT * FROM satuan
             WHERE idsatuan = ? AND status = 1",
            [$data['idsatuan']]
        );

        if (!$satuan) {
            return back()
                ->withErrors([
                    'idsatuan' => 'Satuan tidak ditemukan atau tidak aktif.'
                ])
                ->withInput();
        }

        // Cegah nama barang duplikat.
        $duplicate = DB::selectOne(
            "SELECT * FROM barang
             WHERE LOWER(nama) = LOWER(?)",
            [$nama]
        );

        if ($duplicate) {
            return back()
                ->withErrors(['nama' => 'Nama barang sudah digunakan.'])
                ->withInput();
        }

        DB::insert(
            "INSERT INTO barang
             (jenis, nama, idsatuan, status, harga)
             VALUES (?, ?, ?, ?, ?)",
            [
                $data['jenis'],
                $nama,
                (int) $data['idsatuan'],
                (int) $data['status'],
                (int) $data['harga'],
            ]
        );

        return redirect()
            ->route('barang.index')
            ->with('success', 'Barang berhasil ditambahkan.');
    }

    // EDIT: ambil data asli barang.
    public function edit(int $id)
    {
        $barang = DB::selectOne(
            "SELECT * FROM barang WHERE idbarang = ?",
            [$id]
        );

        if (!$barang) {
            abort(404);
        }

        // Ambil satuan aktif dan satuan lama.
        $satuans = DB::select(
            "SELECT * FROM satuan
             WHERE status = 1 OR idsatuan = ?
             ORDER BY nama_satuan",
            [$barang->idsatuan]
        );

        $jenisOptions = $this->pilihanJenis();

        return view('datamaster.barang.edit', compact(
            'barang',
            'satuans',
            'jenisOptions'
        ));
    }

    // UPDATE: simpan perubahan barang.
    public function update(Request $request, int $id)
    {
        $kodeJenis = array_map(
            fn($item) => $item->kode,
            $this->pilihanJenis()
        );

        $data = $request->validate([
            'jenis' => ['required', Rule::in($kodeJenis)],
            'nama' => 'required|string|max:45',
            'idsatuan' => 'required|integer|min:1',
            'status' => 'required|in:0,1',
            'harga' => 'required|integer|min:0|max:2147483647',
        ]);

        $barang = DB::selectOne(
            "SELECT * FROM barang WHERE idbarang = ?",
            [$id]
        );

        if (!$barang) {
            abort(404);
        }

        $nama = trim($data['nama']);

        if ($nama === '') {
            return back()
                ->withErrors(['nama' => 'Nama barang wajib diisi.'])
                ->withInput();
        }

        // Periksa satuan yang dipilih.
        $satuan = DB::selectOne(
            "SELECT * FROM satuan WHERE idsatuan = ?",
            [$data['idsatuan']]
        );

        if (!$satuan) {
            return back()
                ->withErrors(['idsatuan' => 'Satuan tidak ditemukan.'])
                ->withInput();
        }

        // Satuan nonaktif hanya boleh dipertahankan.
        if (
            (int) $satuan->status !== 1 &&
            (int) $barang->idsatuan !== (int) $data['idsatuan']
        ) {
            return back()
                ->withErrors([
                    'idsatuan' => 'Satuan baru harus aktif.'
                ])
                ->withInput();
        }

        // Cegah nama duplikat dengan barang lain.
        $duplicate = DB::selectOne(
            "SELECT * FROM barang
             WHERE LOWER(nama) = LOWER(?)
             AND idbarang <> ?",
            [$nama, $id]
        );

        if ($duplicate) {
            return back()
                ->withErrors(['nama' => 'Nama barang sudah digunakan.'])
                ->withInput();
        }

        DB::update(
            "UPDATE barang
             SET jenis = ?, nama = ?, idsatuan = ?,
                 status = ?, harga = ?
             WHERE idbarang = ?",
            [
                $data['jenis'],
                $nama,
                (int) $data['idsatuan'],
                (int) $data['status'],
                (int) $data['harga'],
                $id,
            ]
        );

        return redirect()
            ->route('barang.index')
            ->with('success', 'Barang berhasil diperbarui.');
    }

    // DELETE: hapus barang yang belum memiliki riwayat.
    public function destroy(int $id)
    {
        $barang = DB::selectOne(
            "SELECT * FROM barang WHERE idbarang = ?",
            [$id]
        );

        if (!$barang) {
            abort(404);
        }

        // Cek pemakaian pada transaksi dan kartu stok.
        $dipakai = DB::selectOne(
            "SELECT (
                EXISTS(
                    SELECT 1 FROM detail_pengadaan
                    WHERE idbarang = ?
                )
                OR EXISTS(
                    SELECT 1 FROM detail_penerimaan
                    WHERE barang_idbarang = ?
                )
                OR EXISTS(
                    SELECT 1 FROM detail_penjualan
                    WHERE idbarang = ?
                )
                OR EXISTS(
                    SELECT 1 FROM kartu_stok
                    WHERE idbarang = ?
                )
            ) AS total",
            [$id, $id, $id, $id]
        );

        if ((int) $dipakai->total === 1) {
            return back()->with(
                'error',
                'Barang sudah memiliki riwayat. Gunakan status Tidak Tersedia.'
            );
        }

        try {
            DB::delete(
                "DELETE FROM barang WHERE idbarang = ?",
                [$id]
            );
        } catch (QueryException $e) {
            // Tangani barang yang masih digunakan.
            if ($e->getCode() === '23000') {
                return back()->with(
                    'error',
                    'Barang tidak dapat dihapus karena masih digunakan.'
                );
            }

            throw $e;
        }

        return redirect()
            ->route('barang.index')
            ->with('success', 'Barang berhasil dihapus.');
    }
}
