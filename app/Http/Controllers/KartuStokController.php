<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Pagination\LengthAwarePaginator;

class KartuStokController extends Controller
{
    public function index(Request $request)
    {
        // =====================================
        // 1. PENCARIAN DAN FILTER
        // =====================================

        $q = trim((string) $request->query('q', ''));
        $jenis = (string) $request->query('jenis', '');
        $idbarang = max(0, (int) $request->query('barang', 0));

        if (!in_array($jenis, ['T', 'J', 'R'], true)) {
            $jenis = '';
        }

        // =====================================
        // 2. STATISTIK KARTU STOK
        // =====================================

        $statistik = DB::selectOne("
            SELECT
                COUNT(*) AS total_mutasi,
                COALESCE(SUM(`Stok Masuk`), 0) AS total_masuk,
                COALESCE(SUM(`Stok Keluar`), 0) AS total_keluar
            FROM v_kartu_stok
        ");

        // Saldo terakhir setiap barang.
        // Tidak menjumlahkan semua riwayat saldo.
        $stokSaatIni = DB::selectOne("
            SELECT
                COALESCE(SUM(ks.stock), 0) AS total_stok
            FROM kartu_stok ks
            JOIN (
                SELECT
                    idbarang,
                    MAX(idkartu_stok) AS id_terakhir
                FROM kartu_stok
                GROUP BY idbarang
            ) terbaru
                ON ks.idkartu_stok = terbaru.id_terakhir
        ");

        // =====================================
        // 3. DROPDOWN FILTER BARANG
        // =====================================

        $barangOptions = DB::select("
            SELECT idbarang, nama
            FROM barang
            ORDER BY nama ASC, idbarang ASC
        ");

        // =====================================
        // 4. KONDISI FILTER
        // =====================================

        $where = " WHERE 1 = 1 ";
        $params = [];

        // Filter jenis transaksi.
        if ($jenis !== '') {
            $namaJenis = [
                'T' => 'Penerimaan',
                'J' => 'Penjualan',
                'R' => 'Retur',
            ];

            $where .= " AND v.`Jenis Transaksi` = ?";
            $params[] = $namaJenis[$jenis];
        }

        // Filter ID barang.
        // View tidak memiliki kolom idbarang.
        if ($idbarang > 0) {
            $where .= "
                AND EXISTS (
                    SELECT 1
                    FROM kartu_stok ks
                    WHERE ks.idkartu_stok = v.`No`
                    AND ks.idbarang = ?
                )
            ";

            $params[] = $idbarang;
        }

        // =====================================
        // 5. PENCARIAN
        // =====================================

        if ($q !== '') {

            // Cari nama barang.
            $search = [
                "v.`Nama Barang` LIKE ?"
            ];

            $searchParams = [
                '%' . $q . '%'
            ];

            // Cari No Kartu Stok asli, misalnya 1 atau 12.
            if (ctype_digit($q)) {
                $search[] = "v.`No` = ?";
                $searchParams[] = (int) $q;
            }

            // Cari nomor referensi transaksi.
            // Contoh: PNM0001, PNJ0002, RTR0003.
            if (preg_match(
                '/^(PNM|PNJ|RTR)0*(\d+)$/i',
                $q,
                $match
            )) {
                $kodeJenis = [
                    'PNM' => 'Penerimaan',
                    'PNJ' => 'Penjualan',
                    'RTR' => 'Retur',
                ];

                $kode = strtoupper($match[1]);

                $search[] = "(
                    v.`Jenis Transaksi` = ?
                    AND v.`No Transaksi` = ?
                )";

                $searchParams[] = $kodeJenis[$kode];
                $searchParams[] = (int) $match[2];
            }

            $where .= " AND (" .
                implode(' OR ', $search) .
                ")";

            $params = array_merge(
                $params,
                $searchParams
            );
        }

        // =====================================
        // 6. PAGINATION 5 DATA
        // =====================================

        $perPage = 5;

        $page = max(
            1,
            (int) $request->query('page', 1)
        );

        // Hitung jumlah data setelah filter.
        $total = (int) DB::selectOne(
            "SELECT COUNT(*) AS total
             FROM v_kartu_stok v
             {$where}",
            $params
        )->total;

        $lastPage = max(
            1,
            (int) ceil($total / $perPage)
        );

        $page = min($page, $lastPage);

        $offset = ($page - 1) * $perPage;

        // =====================================
        // 7. PEMANGGILAN VIEW v_kartu_stok
        // =====================================

        // Riwayat menggunakan SELECT * dari View.
        $rows = DB::select(
            "SELECT *
             FROM v_kartu_stok v
             {$where}
             ORDER BY v.`No` DESC
             LIMIT ? OFFSET ?",
            array_merge(
                $params,
                [$perPage, $offset]
            )
        );

        $riwayat = new LengthAwarePaginator(
            $rows,
            $total,
            $perPage,
            $page,
            [
                'path' => $request->url(),
                'query' => $request->query(),
            ]
        );

        // =====================================
        // 8. KIRIM KE BLADE
        // =====================================

        return view('kartu-stok.index', compact(
            'riwayat',
            'statistik',
            'stokSaatIni',
            'barangOptions',
            'q',
            'jenis',
            'idbarang'
        ));
    }
}
