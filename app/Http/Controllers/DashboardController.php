<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        // ==========================================
        // 1. IDENTIFIKASI ROLE LOGIN
        // ==========================================

        $role = (int) session('store_user.idrole', 0);

        abort_unless(
            in_array($role, [1, 2, 3, 4, 5], true),
            403
        );

        $namaRole = match ($role) {
            1 => 'Owner',
            2 => 'Admin Pengadaan',
            3 => 'Staff Gudang',
            4 => 'Admin Stok',
            5 => 'Kasir',
        };

        // ==========================================
        // 2. JUMLAH TRANSAKSI SESUAI ROLE
        // ==========================================

        $jumlah = [
            'pengadaan' => 0,
            'penerimaan' => 0,
            'penjualan' => 0,
            'retur' => 0,
        ];

        // Daftar tabel yang dibutuhkan masing-masing role.
        $tabelRole = match ($role) {
            1 => [
                'pengadaan',
                'penerimaan',
                'penjualan',
                'retur',
            ],
            2 => [
                'pengadaan',
                'penerimaan',
            ],
            3 => [
                'penerimaan',
                'retur',
            ],
            4 => [],
            5 => [
                'penjualan',
            ],
        };

        foreach ($tabelRole as $tabel) {
            // Nama tabel berasal dari daftar tetap di atas.
            $hasil = DB::selectOne(
                "SELECT COUNT(*) AS total FROM `{$tabel}`"
            );

            $jumlah[$tabel] = (int) $hasil->total;
        }

        // ==========================================
        // 3. TOTAL BARANG
        // ==========================================

        $totalBarang = 0;

        if (in_array($role, [1, 4], true)) {
            $hasil = DB::selectOne("
                SELECT COUNT(*) AS total
                FROM barang
            ");

            $totalBarang = (int) $hasil->total;
        }

        // ==========================================
        // 4. TOTAL STOK SAAT INI
        // ==========================================

        $totalStok = 0;

        if (in_array($role, [1, 3, 4, 5], true)) {

            // Ambil saldo terakhir setiap barang.
            // Jangan SUM semua baris riwayat stok.
            $hasil = DB::selectOne("
                SELECT
                    COALESCE(SUM(ks.stock), 0)
                        AS total_stok
                FROM kartu_stok ks
                JOIN (
                    SELECT
                        idbarang,
                        MAX(idkartu_stok) AS id_terakhir
                    FROM kartu_stok
                    GROUP BY idbarang
                ) terakhir
                    ON ks.idkartu_stok =
                       terakhir.id_terakhir
            ");

            $totalStok = (int) $hasil->total_stok;
        }

        // ==========================================
        // 5. KARTU STATISTIK SESUAI ROLE
        // ==========================================

        $kartu = match ($role) {

            // OWNER
            1 => [
                [
                    'judul' => 'Total Barang',
                    'nilai' => $totalBarang,
                    'keterangan' => 'Jenis barang terdaftar',
                ],
                [
                    'judul' => 'Total Stok Saat Ini',
                    'nilai' => $totalStok,
                    'keterangan' => 'Unit tersedia di gudang',
                ],
            ],

            // ADMIN PENGADAAN
            2 => [
                [
                    'judul' => 'Total Pengadaan',
                    'nilai' => $jumlah['pengadaan'],
                    'keterangan' => 'Transaksi pengadaan tercatat',
                ],
                [
                    'judul' => 'Total Penerimaan',
                    'nilai' => $jumlah['penerimaan'],
                    'keterangan' => 'Transaksi penerimaan tercatat',
                ],
            ],

            // STAFF GUDANG
            3 => [
                [
                    'judul' => 'Total Stok Saat Ini',
                    'nilai' => $totalStok,
                    'keterangan' => 'Unit tersedia di gudang',
                ],
                [
                    'judul' => 'Total Penerimaan',
                    'nilai' => $jumlah['penerimaan'],
                    'keterangan' => 'Transaksi penerimaan tercatat',
                ],
                [
                    'judul' => 'Total Retur',
                    'nilai' => $jumlah['retur'],
                    'keterangan' => 'Transaksi retur ke vendor',
                ],
            ],

            // ADMIN STOK
            4 => [
                [
                    'judul' => 'Total Barang',
                    'nilai' => $totalBarang,
                    'keterangan' => 'Jenis barang terdaftar',
                ],
                [
                    'judul' => 'Total Stok Saat Ini',
                    'nilai' => $totalStok,
                    'keterangan' => 'Unit tersedia di gudang',
                ],
            ],

            // KASIR
            5 => [
                [
                    'judul' => 'Total Penjualan',
                    'nilai' => $jumlah['penjualan'],
                    'keterangan' => 'Transaksi penjualan tercatat',
                ],
                [
                    'judul' => 'Total Stok Saat Ini',
                    'nilai' => $totalStok,
                    'keterangan' => 'Unit tersedia untuk dijual',
                ],
            ],
        };

        // ==========================================
        // 6. RINGKASAN PERGERAKAN STOK
        // ==========================================

        $ringkasanStok = null;

        if (in_array($role, [1, 4], true)) {

            $ringkasanStok = DB::selectOne("
                SELECT
                    COALESCE(SUM(`Stok Masuk`), 0)
                        AS total_masuk,
                    COALESCE(SUM(`Stok Keluar`), 0)
                        AS total_keluar
                FROM v_kartu_stok
            ");
        }

        // ==========================================
        // 7. AKTIVITAS TRANSAKSI TERBARU
        // ==========================================

        $aktivitas = [];

        // Jenis transaksi yang ditampilkan tiap role.
        $aktivitasRole = match ($role) {
            1 => [
                'pengadaan',
                'penerimaan',
                'penjualan',
                'retur',
            ],
            2 => [
                'pengadaan',
                'penerimaan',
            ],
            3 => [
                'penerimaan',
                'retur',
            ],
            4 => [],
            5 => [
                'penjualan',
            ],
        };

        // Query dari View transaksi yang telah tersedia.
        $queryAktivitas = [

            'pengadaan' => "
                SELECT
                    `Tanggal Pengadaan` AS tanggal,
                    'Pengadaan' AS jenis,
                    `No` AS nomor,
                    `Nama User` AS petugas
                FROM v_pengadaan
            ",

            'penerimaan' => "
                SELECT
                    `Tanggal Penerimaan` AS tanggal,
                    'Penerimaan' AS jenis,
                    `No` AS nomor,
                    `Nama User` AS petugas
                FROM v_penerimaan
            ",

            'penjualan' => "
                SELECT
                    `Tanggal Penjualan` AS tanggal,
                    'Penjualan' AS jenis,
                    `No` AS nomor,
                    `Nama User` AS petugas
                FROM v_penjualan
            ",

            'retur' => "
                SELECT
                    `Tanggal Retur` AS tanggal,
                    'Retur' AS jenis,
                    `No` AS nomor,
                    `Nama User` AS petugas
                FROM v_retur
            ",
        ];

        if (!empty($aktivitasRole)) {

            $queryBagian = [];

            foreach ($aktivitasRole as $jenis) {
                $queryBagian[] = $queryAktivitas[$jenis];
            }

            // Gabungkan data dari beberapa View.
            // Urutkan paling baru, tampilkan maksimal 5.
            $sql = "
                SELECT *
                FROM (
                    " . implode(
                " UNION ALL ",
                $queryBagian
            ) . "
                ) AS aktivitas
                ORDER BY tanggal DESC, nomor DESC
                LIMIT 5
            ";

            $aktivitas = DB::select($sql);
        }

        // ==========================================
        // 8. MUTASI TERBARU ADMIN STOK
        // ==========================================

        $mutasiTerbaru = [];

        if ($role === 4) {

            // Langsung mengambil data dari View.
            $mutasiTerbaru = DB::select("
                SELECT *
                FROM v_kartu_stok
                ORDER BY `No` DESC
                LIMIT 5
            ");
        }

        // ==========================================
        // 9. KIRIM DATA KE BLADE
        // ==========================================

        return view('dashboard.index', compact(
            'role',
            'namaRole',
            'jumlah',
            'kartu',
            'ringkasanStok',
            'aktivitas',
            'mutasiTerbaru'
        ));
    }
}
