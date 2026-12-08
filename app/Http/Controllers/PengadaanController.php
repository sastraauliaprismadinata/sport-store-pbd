<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\Pagination\LengthAwarePaginator;

class PengadaanController extends Controller
{
    // Keranjang sementara khusus transaksi Pengadaan.
    private const CART_KEY = 'pgd_cart';

    // Hitung kondisi penerimaan berdasarkan seluruh barang pesanan.
    private function sqlKondisiPenerimaan(): string
    {
        return "
            SELECT
                p.idpengadaan,
                CASE
                    WHEN NOT EXISTS (
                        SELECT 1
                        FROM detail_pengadaan dp
                        WHERE dp.idpengadaan = p.idpengadaan
                    ) THEN 'Belum Ada Barang'

                    WHEN NOT EXISTS (
                        SELECT 1
                        FROM detail_pengadaan dp
                        WHERE dp.idpengadaan = p.idpengadaan
                          AND dp.jumlah > COALESCE((
                              SELECT SUM(dt.jumlah_terima)
                              FROM detail_penerimaan dt
                              JOIN penerimaan pn
                                ON pn.idpenerimaan = dt.idpenerimaan
                              WHERE pn.idpengadaan = p.idpengadaan
                                AND dt.barang_idbarang = dp.idbarang
                          ), 0)
                    ) THEN 'Selesai'

                    WHEN EXISTS (
                        SELECT 1
                        FROM detail_penerimaan dt
                        JOIN penerimaan pn
                          ON pn.idpenerimaan = dt.idpenerimaan
                        WHERE pn.idpengadaan = p.idpengadaan
                    ) THEN 'Sebagian'

                    ELSE 'Belum Diterima'
                END AS kondisi
            FROM pengadaan p
        ";
    }

    // READ: daftar dari View, pencarian, filter, statistik, pagination.
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $vendor = (string) $request->query('vendor', '');

        $perPage = 10;
        $page = max(1, (int) $request->query('page', 1));

        $conditions = [];
        $params = [];

        // Cari vendor, petugas, atau nomor PGD.
        if ($q !== '') {
            $search = [
                "`Nama Vendor` LIKE ?",
                "`Nama User` LIKE ?",
            ];

            $params[] = '%' . $q . '%';
            $params[] = '%' . $q . '%';

            if (preg_match('/^(?:PGD)?0*(\d+)$/i', $q, $match)) {
                $search[] = "`No` = ?";
                $params[] = (int) $match[1];
            }

            $conditions[] = '(' . implode(' OR ', $search) . ')';
        }

        // Filter vendor dari View.
        if ($vendor !== '') {
            $conditions[] = "`Nama Vendor` = ?";
            $params[] = $vendor;
        }

        $where = $conditions
            ? ' WHERE ' . implode(' AND ', $conditions)
            : '';

        // Hitung jumlah data sesuai filter.
        $total = (int) DB::selectOne(
            "SELECT COUNT(*) AS total
             FROM v_pengadaan" . $where,
            $params
        )->total;

        $lastPage = max(1, (int) ceil($total / $perPage));
        $page = min($page, $lastPage);
        $offset = ($page - 1) * $perPage;

        // Ambil data langsung dari View.
        $rows = DB::select(
            "SELECT * FROM v_pengadaan"
                . $where .
                " ORDER BY `No` DESC
              LIMIT ? OFFSET ?",
            array_merge($params, [$perPage, $offset])
        );

        $pengadaan = new LengthAwarePaginator(
            $rows,
            $total,
            $perPage,
            $page,
            [
                'path' => $request->url(),
                'query' => $request->query(),
            ]
        );

        // Statistik semua pengadaan dan pengadaan selesai.
        $sqlKondisi = $this->sqlKondisiPenerimaan();

        $statistik = DB::selectOne(
            "SELECT
                COUNT(*) AS total_pengadaan,
                COALESCE(
                    SUM(
                        CASE WHEN kondisi = 'Selesai'
                        THEN 1 ELSE 0 END
                    ), 0
                ) AS pengadaan_selesai
             FROM ($sqlKondisi) AS hasil"
        );

        // Ambil ID pengadaan di halaman saat ini.
        $ids = array_map(
            fn($item) => (int) $item->{'No'},
            $rows
        );

        $kondisiPengadaan = [];
        $terkunciIds = [];

        if (!empty($ids)) {
            $placeholders = implode(
                ',',
                array_fill(0, count($ids), '?')
            );

            // Ambil kondisi penerimaan per pengadaan.
            $statuses = DB::select(
                "SELECT * FROM ($sqlKondisi) AS hasil
                 WHERE idpengadaan IN ($placeholders)",
                $ids
            );

            foreach ($statuses as $item) {
                $kondisiPengadaan[$item->idpengadaan] = $item->kondisi;
            }

            // Pengadaan terkunci setelah ada header penerimaan.
            $terkunciRows = DB::select(
                "SELECT DISTINCT idpengadaan
                 FROM penerimaan
                 WHERE idpengadaan IN ($placeholders)",
                $ids
            );

            $terkunciIds = array_map(
                fn($item) => (int) $item->idpengadaan,
                $terkunciRows
            );
        }

        // Filter vendor dari View.
        $vendorOptions = DB::select(
            "SELECT DISTINCT `Nama Vendor`
             FROM v_pengadaan
             ORDER BY `Nama Vendor`"
        );

        return view('transaksi.pengadaan.index', compact(
            'pengadaan',
            'statistik',
            'kondisiPengadaan',
            'terkunciIds',
            'vendorOptions',
            'q',
            'vendor'
        ));
    }

    // CREATE: tampilkan form dan keranjang dari Laravel Session.
    public function create()
    {
        // Vendor aktif untuk dipilih saat keranjang kosong.
        $vendors = DB::select(
            "SELECT idvendor, nama_vendor
             FROM vendor
             WHERE status = 'A'
             ORDER BY nama_vendor"
        );

        // Barang tersedia untuk dipesan.
        $barangs = DB::select(
            "SELECT idbarang, nama, harga
             FROM barang
             WHERE status = 1
             ORDER BY nama"
        );

        // Petugas berasal dari akun login.
        $petugas = DB::selectOne(
            "SELECT username
             FROM `user`
             WHERE iduser = ?",
            [session('store_user.iduser')]
        );

        // Baca keranjang sementara.
        $cart = session(self::CART_KEY, []);

        $cartVendorId = (int) ($cart['vendor_id'] ?? 0);
        $cartVendor = null;
        $cartItems = [];
        $cartValid = true;

        $subtotal = 0;
        $ppn = 0;
        $total = 0;

        // Tampilkan vendor yang dikunci pada keranjang.
        if ($cartVendorId > 0) {
            $cartVendor = DB::selectOne(
                "SELECT idvendor, nama_vendor, status
                 FROM vendor
                 WHERE idvendor = ?",
                [$cartVendorId]
            );

            if (!$cartVendor || $cartVendor->status !== 'A') {
                $cartValid = false;
            }
        }

        // Tampilkan barang serta subtotal melalui Function.
        foreach (($cart['items'] ?? []) as $idbarang => $jumlah) {
            $item = DB::selectOne(
                "SELECT
                    b.idbarang,
                    b.nama,
                    b.harga,
                    b.status,
                    s.nama_satuan,
                    fn_hitung_subtotal(b.harga, ?) AS subtotal
                 FROM barang b
                 JOIN satuan s ON s.idsatuan = b.idsatuan
                 WHERE b.idbarang = ?",
                [(int) $jumlah, (int) $idbarang]
            );

            if (!$item) {
                $cartValid = false;
                continue;
            }

            $item->jumlah = (int) $jumlah;

            if ((int) $item->status !== 1) {
                $cartValid = false;
            }

            $cartItems[] = $item;
            $subtotal += (int) $item->subtotal;
        }

        // Hitung PPN menggunakan Function di database.
        if ($subtotal >= 0 && $subtotal <= 2147483647) {
            $ppn = (int) DB::selectOne(
                "SELECT fn_hitung_ppn(?) AS hasil",
                [$subtotal]
            )->hasil;

            $total = $subtotal + $ppn;
        } else {
            $cartValid = false;
        }

        if ($total > 2147483647) {
            $cartValid = false;
        }

        if (count($cartItems) !== count($cart['items'] ?? [])) {
            $cartValid = false;
        }

        return view('transaksi.pengadaan.create', compact(
            'vendors',
            'barangs',
            'petugas',
            'cartVendor',
            'cartVendorId',
            'cartItems',
            'cartValid',
            'subtotal',
            'ppn',
            'total'
        ));
    }

    // ADD TO CART: simpan barang sementara dalam Session.
    public function addToCart(Request $request)
    {
        $data = $request->validate([
            'vendor_id' => 'required|integer|min:1',
            'idbarang' => 'required|integer|min:1',
            'jumlah' => 'required|integer|min:1|max:2147483647',
        ]);

        $idvendor = (int) $data['vendor_id'];
        $idbarang = (int) $data['idbarang'];
        $jumlah = (int) $data['jumlah'];

        // Pastikan vendor masih aktif.
        $vendor = DB::selectOne(
            "SELECT idvendor
             FROM vendor
             WHERE idvendor = ? AND status = 'A'",
            [$idvendor]
        );

        if (!$vendor) {
            return back()
                ->withErrors([
                    'vendor_id' => 'Vendor tidak ditemukan atau tidak aktif.',
                ])
                ->withInput();
        }

        // Pastikan barang tersedia.
        $barang = DB::selectOne(
            "SELECT idbarang
             FROM barang
             WHERE idbarang = ? AND status = 1",
            [$idbarang]
        );

        if (!$barang) {
            return back()
                ->withErrors([
                    'idbarang' => 'Barang tidak ditemukan atau tidak tersedia.',
                ])
                ->withInput();
        }

        $cart = session(self::CART_KEY, []);

        // Satu keranjang hanya boleh menggunakan satu vendor.
        if (
            !empty($cart['items']) &&
            (int) $cart['vendor_id'] !== $idvendor
        ) {
            return back()
                ->withErrors([
                    'vendor_id' => 'Keranjang sudah berisi barang dari vendor lain. Kosongkan keranjang jika ingin mengganti vendor.',
                ])
                ->withInput();
        }

        // Tetapkan vendor saat barang pertama ditambahkan.
        if (empty($cart['items'])) {
            $cart = [
                'vendor_id' => $idvendor,
                'items' => [],
            ];
        }

        // Gabungkan jumlah jika barang yang sama dipilih lagi.
        $jumlahLama = (int) ($cart['items'][$idbarang] ?? 0);
        $jumlahBaru = $jumlahLama + $jumlah;

        if ($jumlahBaru > 2147483647) {
            return back()
                ->withErrors([
                    'jumlah' => 'Jumlah barang melebihi batas.',
                ])
                ->withInput();
        }

        // Simpan di Session, belum masuk tabel Pengadaan.
        $cart['items'][$idbarang] = $jumlahBaru;

        session([self::CART_KEY => $cart]);

        return redirect()
            ->route('pengadaan.create')
            ->with('success', 'Barang berhasil ditambahkan ke daftar pesanan.');
    }

    // UPDATE CART: ubah jumlah sebelum konfirmasi.
    public function updateCart(Request $request, int $idbarang)
    {
        $data = $request->validate([
            'jumlah' => 'required|integer|min:1|max:2147483647',
        ]);

        $cart = session(self::CART_KEY, []);

        if (!array_key_exists($idbarang, $cart['items'] ?? [])) {
            return redirect()
                ->route('pengadaan.create')
                ->with('error', 'Barang tidak ditemukan dalam keranjang.');
        }

        // Ubah jumlah dalam Session.
        $cart['items'][$idbarang] = (int) $data['jumlah'];

        session([self::CART_KEY => $cart]);

        return redirect()
            ->route('pengadaan.create')
            ->with('success', 'Jumlah barang berhasil diperbarui.');
    }

    // REMOVE CART: hapus satu barang dari keranjang.
    public function removeFromCart(int $idbarang)
    {
        $cart = session(self::CART_KEY, []);

        if (!array_key_exists($idbarang, $cart['items'] ?? [])) {
            return redirect()
                ->route('pengadaan.create')
                ->with('error', 'Barang tidak ditemukan dalam keranjang.');
        }

        unset($cart['items'][$idbarang]);

        // Jika kosong, vendor tidak lagi dikunci.
        if (empty($cart['items'])) {
            session()->forget(self::CART_KEY);
        } else {
            session([self::CART_KEY => $cart]);
        }

        return redirect()
            ->route('pengadaan.create')
            ->with('success', 'Barang berhasil dihapus dari daftar pesanan.');
    }

    // CLEAR CART: batalkan seluruh daftar pesanan sementara.
    public function clearCart()
    {
        session()->forget(self::CART_KEY);

        return redirect()
            ->route('pengadaan.create')
            ->with('success', 'Daftar pesanan berhasil dikosongkan.');
    }

    // STORE: konfirmasi satu pengadaan dengan banyak barang.
    public function store()
    {
        $cart = session(self::CART_KEY, []);

        $idvendor = (int) ($cart['vendor_id'] ?? 0);
        $items = $cart['items'] ?? [];

        // Tidak boleh konfirmasi keranjang kosong.
        if ($idvendor <= 0 || empty($items)) {
            return redirect()
                ->route('pengadaan.create')
                ->with('error', 'Pilih vendor dan tambahkan barang sebelum konfirmasi.');
        }

        $iduser = (int) session('store_user.iduser');

        // Header dan semua detail disimpan dalam satu transaksi.
        $idPengadaan = DB::transaction(function () use (
            $iduser,
            $idvendor,
            $items
        ) {
            // Pastikan petugas terdaftar.
            $user = DB::selectOne(
                "SELECT iduser
                 FROM `user`
                 WHERE iduser = ?",
                [$iduser]
            );

            // Pastikan vendor masih aktif.
            $vendor = DB::selectOne(
                "SELECT idvendor
                 FROM vendor
                 WHERE idvendor = ? AND status = 'A'",
                [$idvendor]
            );

            if (!$user || !$vendor) {
                throw ValidationException::withMessages([
                    'vendor_id' => 'Petugas atau vendor tidak valid.',
                ]);
            }

            // SP pertama: membuat satu header pengadaan.
            DB::statement('SET @pgd_id = NULL');

            DB::statement(
                'CALL sp_pengadaan_awal(?, ?, @pgd_id)',
                [$iduser, $idvendor]
            );

            $hasil = DB::selectOne('SELECT @pgd_id AS id');
            $id = (int) ($hasil->id ?? 0);

            if ($id <= 0) {
                throw ValidationException::withMessages([
                    'vendor_id' => 'Gagal membuat header pengadaan.',
                ]);
            }

            // SP kedua: setiap barang masuk sebagai detail.
            foreach ($items as $idbarang => $jumlah) {
                $idbarang = (int) $idbarang;
                $jumlah = (int) $jumlah;

                if ($idbarang <= 0 || $jumlah <= 0) {
                    throw ValidationException::withMessages([
                        'items' => 'Data barang dalam keranjang tidak valid.',
                    ]);
                }

                DB::statement('SET @pgd_detail = NULL');

                DB::statement(
                    'CALL sp_tambah_detail_pengadaan(?, ?, ?, @pgd_detail)',
                    [$id, $idbarang, $jumlah]
                );

                $detail = DB::selectOne(
                    'SELECT @pgd_detail AS id'
                );

                // Jika satu detail gagal, semua proses di-rollback.
                if (!$detail || !$detail->id) {
                    throw ValidationException::withMessages([
                        'items' => 'Salah satu barang gagal disimpan. Periksa status barang, jumlah, dan batas nilai pengadaan.',
                    ]);
                }
            }

            return $id;
        });

        // Keranjang dihapus hanya setelah seluruh SP berhasil.
        session()->forget(self::CART_KEY);

        return redirect()
            ->route('pengadaan.show', $idPengadaan)
            ->with('success', 'Pengadaan berhasil dikonfirmasi.');
    }

    // SHOW: tampilkan header dan detail dari View.
    public function show(int $id)
    {
        $header = DB::selectOne(
            "SELECT * FROM v_pengadaan WHERE `No` = ?",
            [$id]
        );

        if (!$header) {
            abort(404);
        }

        $details = DB::select(
            "SELECT * FROM v_detail_pengadaan
             WHERE `No Pengadaan` = ?
             ORDER BY `No Detail`",
            [$id]
        );

        // Sesuai SP, sudah ada penerimaan berarti terkunci.
        $cek = DB::selectOne(
            "SELECT EXISTS(
                SELECT 1 FROM penerimaan
                WHERE idpengadaan = ?
            ) AS terkunci",
            [$id]
        );

        $terkunci = (int) $cek->terkunci === 1;

        // Barang lain yang boleh ditambahkan sebelum terkunci.
        $barangs = $terkunci ? [] : DB::select(
            "SELECT b.idbarang, b.nama, b.harga
             FROM barang b
             WHERE b.status = 1
               AND NOT EXISTS (
                   SELECT 1 FROM detail_pengadaan dp
                   WHERE dp.idpengadaan = ?
                     AND dp.idbarang = b.idbarang
               )
             ORDER BY b.nama",
            [$id]
        );

        $sqlKondisi = $this->sqlKondisiPenerimaan();

        $hasil = DB::selectOne(
            "SELECT kondisi
             FROM ($sqlKondisi) AS hasil
             WHERE idpengadaan = ?",
            [$id]
        );

        $kondisi = $hasil->kondisi ?? 'Belum Diterima';

        $canManage = in_array(
            (int) session('store_user.idrole'),
            [1, 2],
            true
        );

        return view('transaksi.pengadaan.show', compact(
            'header',
            'details',
            'barangs',
            'terkunci',
            'kondisi',
            'canManage'
        ));
    }

    // ADD DETAIL: tambah barang setelah pengadaan tersimpan.
    public function storeDetail(Request $request, int $id)
    {
        $data = $request->validate([
            'idbarang' => 'required|integer|min:1',
            'jumlah' => 'required|integer|min:1|max:2147483647',
        ]);

        $header = DB::selectOne(
            "SELECT idpengadaan
             FROM pengadaan
             WHERE idpengadaan = ?",
            [$id]
        );

        if (!$header) {
            abort(404);
        }

        $berhasil = DB::transaction(function () use ($id, $data) {
            DB::statement('SET @pgd_detail = NULL');

            DB::statement(
                'CALL sp_tambah_detail_pengadaan(?, ?, ?, @pgd_detail)',
                [
                    $id,
                    (int) $data['idbarang'],
                    (int) $data['jumlah'],
                ]
            );

            $hasil = DB::selectOne(
                'SELECT @pgd_detail AS id'
            );

            return $hasil->id ?? null;
        });

        if (!$berhasil) {
            return back()
                ->withInput()
                ->with(
                    'error',
                    'Barang gagal ditambahkan. Periksa pengadaan atau kemungkinan barang sudah ada.'
                );
        }

        return redirect()
            ->route('pengadaan.show', $id)
            ->with('success', 'Barang berhasil ditambahkan.');
    }

    // UPDATE DETAIL: ubah jumlah barang menggunakan SP.
    public function updateDetail(
        Request $request,
        int $id,
        int $detail
    ) {
        $data = $request->validate([
            'jumlah' => 'required|integer|min:1|max:2147483647',
        ]);

        $ada = DB::selectOne(
            "SELECT iddetail_pengadaan
             FROM detail_pengadaan
             WHERE idpengadaan = ?
               AND iddetail_pengadaan = ?",
            [$id, $detail]
        );

        if (!$ada) {
            abort(404);
        }

        $berhasil = DB::transaction(function () use ($detail, $data) {
            DB::statement('SET @pgd_berhasil = 0');

            DB::statement(
                'CALL sp_ubah_detail_pengadaan(?, ?, @pgd_berhasil)',
                [$detail, (int) $data['jumlah']]
            );

            return (int) DB::selectOne(
                'SELECT @pgd_berhasil AS berhasil'
            )->berhasil;
        });

        return redirect()
            ->route('pengadaan.show', $id)
            ->with(
                $berhasil === 1 ? 'success' : 'error',
                $berhasil === 1
                    ? 'Jumlah barang berhasil diperbarui.'
                    : 'Jumlah tidak dapat diubah karena pengadaan terkunci atau nilainya tidak valid.'
            );
    }

    // DELETE DETAIL: hapus barang menggunakan SP.
    public function destroyDetail(int $id, int $detail)
    {
        $ada = DB::selectOne(
            "SELECT iddetail_pengadaan
             FROM detail_pengadaan
             WHERE idpengadaan = ?
               AND iddetail_pengadaan = ?",
            [$id, $detail]
        );

        if (!$ada) {
            abort(404);
        }

        // Hindari pengadaan tanpa detail barang.
        $jumlahDetail = DB::selectOne(
            "SELECT COUNT(*) AS total
             FROM detail_pengadaan
             WHERE idpengadaan = ?",
            [$id]
        );

        if ((int) $jumlahDetail->total <= 1) {
            return back()->with(
                'error',
                'Barang terakhir tidak dapat dihapus sendiri. Gunakan Hapus Pengadaan.'
            );
        }

        $berhasil = DB::transaction(function () use ($detail) {
            DB::statement('SET @pgd_berhasil = 0');

            DB::statement(
                'CALL sp_hapus_detail_pengadaan(?, @pgd_berhasil)',
                [$detail]
            );

            return (int) DB::selectOne(
                'SELECT @pgd_berhasil AS berhasil'
            )->berhasil;
        });

        return redirect()
            ->route('pengadaan.show', $id)
            ->with(
                $berhasil === 1 ? 'success' : 'error',
                $berhasil === 1
                    ? 'Barang berhasil dihapus.'
                    : 'Barang tidak dapat dihapus karena pengadaan terkunci.'
            );
    }

    // DELETE: hapus seluruh pengadaan menggunakan SP.
    public function destroy(int $id)
    {
        $ada = DB::selectOne(
            "SELECT idpengadaan
             FROM pengadaan
             WHERE idpengadaan = ?",
            [$id]
        );

        if (!$ada) {
            abort(404);
        }

        $berhasil = DB::transaction(function () use ($id) {
            DB::statement('SET @pgd_berhasil = 0');

            DB::statement(
                'CALL sp_hapus_pengadaan(?, @pgd_berhasil)',
                [$id]
            );

            return (int) DB::selectOne(
                'SELECT @pgd_berhasil AS berhasil'
            )->berhasil;
        });

        if ($berhasil !== 1) {
            return back()->with(
                'error',
                'Pengadaan tidak dapat dihapus karena sudah memiliki penerimaan.'
            );
        }

        return redirect()
            ->route('pengadaan.index')
            ->with('success', 'Pengadaan berhasil dihapus.');
    }
}
