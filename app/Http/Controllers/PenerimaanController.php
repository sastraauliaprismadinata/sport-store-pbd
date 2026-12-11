<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\Pagination\LengthAwarePaginator;

class PenerimaanController extends Controller
{
    // Pisahkan keranjang berdasarkan user yang login.
    private function cartKey(): string
    {
        return 'pnm_cart_' . (int) session('store_user.iduser');
    }

    // Hitung status penerimaan keseluruhan setiap pengadaan.
    private function sqlProgresPengadaan(): string
    {
        return "
            SELECT
                p.idpengadaan,
                CASE
                    WHEN NOT EXISTS (
                        SELECT 1 FROM detail_pengadaan dp
                        WHERE dp.idpengadaan = p.idpengadaan
                    ) THEN 'Belum Diterima'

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

    // Ambil jumlah dipesan, sudah diterima, dan sisa setiap barang.
    private function barangPengadaan(int $idpengadaan): array
    {
        return DB::select(
            "SELECT
                dp.idbarang,
                b.nama,
                s.nama_satuan,
                dp.jumlah AS jumlah_pesan,
                dp.harga_satuan AS harga_pesan,
                COALESCE(r.total_diterima, 0) AS sudah_diterima,
                GREATEST(
                    dp.jumlah - COALESCE(r.total_diterima, 0),
                    0
                ) AS sisa
             FROM detail_pengadaan dp
             JOIN barang b
               ON b.idbarang = dp.idbarang
             JOIN satuan s
               ON s.idsatuan = b.idsatuan
             LEFT JOIN (
                SELECT
                    pn.idpengadaan,
                    dt.barang_idbarang,
                    SUM(dt.jumlah_terima) AS total_diterima
                FROM detail_penerimaan dt
                JOIN penerimaan pn
                  ON pn.idpenerimaan = dt.idpenerimaan
                GROUP BY pn.idpengadaan, dt.barang_idbarang
             ) r
               ON r.idpengadaan = dp.idpengadaan
              AND r.barang_idbarang = dp.idbarang
             WHERE dp.idpengadaan = ?
             ORDER BY b.nama",
            [$idpengadaan]
        );
    }

    // READ: daftar penerimaan dari View.
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $vendor = (string) $request->query('vendor', '');

        $perPage = 10;
        $page = max(1, (int) $request->query('page', 1));

        $conditions = [];
        $params = [];

        // Cari nomor PNM, PGD, vendor, atau petugas.
        if ($q !== '') {
            $search = [
                "`Nama Vendor` LIKE ?",
                "`Nama User` LIKE ?",
            ];

            $params[] = '%' . $q . '%';
            $params[] = '%' . $q . '%';

            if (preg_match('/^PNM0*(\d+)$/i', $q, $match)) {
                $search[] = "`No` = ?";
                $params[] = (int) $match[1];
            } elseif (preg_match('/^PGD0*(\d+)$/i', $q, $match)) {
                $search[] = "`No Pengadaan` = ?";
                $params[] = (int) $match[1];
            } elseif (ctype_digit($q)) {
                $search[] = "`No` = ?";
                $search[] = "`No Pengadaan` = ?";
                $params[] = (int) $q;
                $params[] = (int) $q;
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

        // Hitung jumlah hasil pencarian.
        $total = (int) DB::selectOne(
            "SELECT COUNT(*) AS total
             FROM v_penerimaan" . $where,
            $params
        )->total;

        $lastPage = max(1, (int) ceil($total / $perPage));
        $page = min($page, $lastPage);
        $offset = ($page - 1) * $perPage;

        // Baca seluruh kolom dari View Penerimaan.
        $rows = DB::select(
            "SELECT * FROM v_penerimaan"
                . $where .
                " ORDER BY `No` DESC
              LIMIT ? OFFSET ?",
            array_merge($params, [$perPage, $offset])
        );

        $penerimaan = new LengthAwarePaginator(
            $rows,
            $total,
            $perPage,
            $page,
            [
                'path' => $request->url(),
                'query' => $request->query(),
            ]
        );

        $sqlProgres = $this->sqlProgresPengadaan();

        // Statistik pertama: jumlah seluruh transaksi penerimaan.
        $totalPenerimaan = (int) DB::selectOne(
            "SELECT COUNT(*) AS total FROM v_penerimaan"
        )->total;

        // Statistik kedua: pengadaan yang masih memiliki sisa barang.
        $pengadaanMenunggu = (int) DB::selectOne(
            "SELECT COUNT(*) AS total
             FROM ($sqlProgres) AS progres
             JOIN pengadaan p
               ON p.idpengadaan = progres.idpengadaan
             WHERE p.status = 'P'
               AND progres.kondisi <> 'Selesai'
               AND EXISTS (
                   SELECT 1
                   FROM detail_pengadaan dp
                   WHERE dp.idpengadaan = p.idpengadaan
               )"
        )->total;

        // Ambil status pengadaan terkait baris di halaman ini.
        $pgdIds = array_values(array_unique(array_map(
            fn($item) => (int) $item->{'No Pengadaan'},
            $rows
        )));

        $kondisiPengadaan = [];

        if (!empty($pgdIds)) {
            $placeholders = implode(
                ',',
                array_fill(0, count($pgdIds), '?')
            );

            $statuses = DB::select(
                "SELECT * FROM ($sqlProgres) AS progres
                 WHERE idpengadaan IN ($placeholders)",
                $pgdIds
            );

            foreach ($statuses as $item) {
                $kondisiPengadaan[$item->idpengadaan] =
                    $item->kondisi;
            }
        }

        // Cek penerimaan yang sudah berhubungan dengan Retur.
        $ids = array_map(
            fn($item) => (int) $item->{'No'},
            $rows
        );

        $returIds = [];

        if (!empty($ids)) {
            $placeholders = implode(
                ',',
                array_fill(0, count($ids), '?')
            );

            $returRows = DB::select(
                "SELECT DISTINCT idpenerimaan
                 FROM retur
                 WHERE idpenerimaan IN ($placeholders)",
                $ids
            );

            $returIds = array_map(
                fn($item) => (int) $item->idpenerimaan,
                $returRows
            );
        }

        // Pilihan vendor untuk filter.
        $vendorOptions = DB::select(
            "SELECT DISTINCT `Nama Vendor`
             FROM v_penerimaan
             ORDER BY `Nama Vendor`"
        );

        return view('transaksi.penerimaan.index', compact(
            'penerimaan',
            'totalPenerimaan',
            'pengadaanMenunggu',
            'kondisiPengadaan',
            'returIds',
            'vendorOptions',
            'q',
            'vendor'
        ));
    }

    // CREATE: tampilkan form dan isi keranjang Session.
    public function create(Request $request)
    {
        $cart = session($this->cartKey(), []);
        $cartLocked = !empty($cart['items']);

        // Pengadaan dikunci setelah barang pertama ditambahkan.
        $selectedPgdId = $cartLocked
            ? (int) ($cart['idpengadaan'] ?? 0)
            : (int) old(
                'idpengadaan',
                $request->query('pgd', 0)
            );

        // Hanya PGD yang masih memiliki sisa barang.
        $pengadaanOptions = DB::select(
            "SELECT
                p.idpengadaan,
                v.nama_vendor
             FROM pengadaan p
             JOIN vendor v
               ON v.idvendor = p.vendor_idvendor
             WHERE p.status = 'P'
               AND EXISTS (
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
               )
             ORDER BY p.idpengadaan DESC"
        );

        $header = null;
        $barangPesanan = [];
        $cartItems = [];
        $cartValid = true;
        $totalNilai = 0;
        $totalUnit = 0;

        if ($selectedPgdId > 0) {
            $header = DB::selectOne(
                "SELECT * FROM v_pengadaan
                 WHERE `No` = ?",
                [$selectedPgdId]
            );

            if ($header) {
                $barangPesanan =
                    $this->barangPengadaan($selectedPgdId);
            }
        }

        if ($cartLocked && !$header) {
            $cartValid = false;
        }

        // Cocokkan seluruh barang Session dengan data pengadaan.
        $barangMap = [];

        foreach ($barangPesanan as $item) {
            $barangMap[(int) $item->idbarang] = $item;
        }

        foreach (($cart['items'] ?? []) as $idbarang => $data) {
            $idbarang = (int) $idbarang;

            if (!isset($barangMap[$idbarang])) {
                $cartValid = false;
                continue;
            }

            $barang = $barangMap[$idbarang];

            $jumlah = (int) ($data['jumlah'] ?? 0);
            $harga = (int) ($data['harga_terima'] ?? 0);

            if (
                $jumlah <= 0 ||
                $harga <= 0 ||
                $jumlah > (int) $barang->sisa ||
                $harga > intdiv(2147483647, max(1, $jumlah))
            ) {
                $cartValid = false;
                $subtotal = 0;
            } else {
                // Subtotal resmi berasal dari Function database.
                $subtotal = (int) DB::selectOne(
                    "SELECT fn_hitung_subtotal(?, ?) AS nilai",
                    [$harga, $jumlah]
                )->nilai;
            }

            $cartItems[] = (object) [
                'idbarang' => $idbarang,
                'nama' => $barang->nama,
                'satuan' => $barang->nama_satuan,
                'jumlah' => $jumlah,
                'harga_terima' => $harga,
                'subtotal' => $subtotal,
            ];

            $totalNilai += $subtotal;
            $totalUnit += $jumlah;
        }

        // Status progres PGD untuk informasi pengguna.
        $kondisi = 'Belum Diterima';

        if ($header) {
            $sqlProgres = $this->sqlProgresPengadaan();

            $hasil = DB::selectOne(
                "SELECT kondisi
                 FROM ($sqlProgres) AS progres
                 WHERE idpengadaan = ?",
                [$selectedPgdId]
            );

            $kondisi = $hasil->kondisi ?? 'Belum Diterima';
        }

        return view('transaksi.penerimaan.create', compact(
            'pengadaanOptions',
            'selectedPgdId',
            'header',
            'barangPesanan',
            'cartItems',
            'cartLocked',
            'cartValid',
            'totalNilai',
            'totalUnit',
            'kondisi'
        ));
    }

    // ADD CART: tambah barang sementara, belum masuk database.
    public function addToCart(Request $request)
    {
        $data = $request->validate([
            'idpengadaan' => 'required|integer|min:1',
            'idbarang' => 'required|integer|min:1',
            'jumlah' => 'required|integer|min:1|max:2147483647',
            'harga_terima' => 'required|integer|min:1|max:2147483647',
        ]);

        $idpengadaan = (int) $data['idpengadaan'];
        $idbarang = (int) $data['idbarang'];
        $jumlah = (int) $data['jumlah'];
        $harga = (int) $data['harga_terima'];

        $cart = session($this->cartKey(), []);

        // Satu keranjang hanya untuk satu pengadaan.
        if (
            !empty($cart['items']) &&
            (int) $cart['idpengadaan'] !== $idpengadaan
        ) {
            return back()->withErrors([
                'idpengadaan' =>
                'Keranjang sudah menggunakan pengadaan lain. Kosongkan dahulu.',
            ])->withInput();
        }

        $pengadaan = DB::selectOne(
            "SELECT idpengadaan
             FROM pengadaan
             WHERE idpengadaan = ? AND status = 'P'",
            [$idpengadaan]
        );

        if (!$pengadaan) {
            return back()->withErrors([
                'idpengadaan' => 'Pengadaan tidak valid.',
            ])->withInput();
        }

        // Periksa barang dan sisa yang belum diterima.
        $barang = null;

        foreach ($this->barangPengadaan($idpengadaan) as $item) {
            if ((int) $item->idbarang === $idbarang) {
                $barang = $item;
                break;
            }
        }

        if (!$barang || $jumlah > (int) $barang->sisa) {
            return back()->withErrors([
                'jumlah' =>
                'Jumlah melebihi sisa pesanan atau barang tidak ada dalam pengadaan.',
            ])->withInput();
        }

        // Cegah detail duplikat dalam satu penerimaan.
        if (isset($cart['items'][$idbarang])) {
            return back()->withErrors([
                'idbarang' =>
                'Barang sudah ada di daftar. Gunakan tombol Ubah.',
            ])->withInput();
        }

        // Validasi batas nilai kolom INT.
        if ($harga > intdiv(2147483647, $jumlah)) {
            return back()->withErrors([
                'harga_terima' =>
                'Nilai subtotal barang melebihi batas database.',
            ])->withInput();
        }

        if (empty($cart['items'])) {
            $cart = [
                'idpengadaan' => $idpengadaan,
                'items' => [],
            ];
        }

        // Simpan jumlah dan harga aktual di Session.
        $cart['items'][$idbarang] = [
            'jumlah' => $jumlah,
            'harga_terima' => $harga,
        ];

        session([$this->cartKey() => $cart]);

        return redirect()
            ->route('penerimaan.create')
            ->with('success', 'Barang ditambahkan ke daftar penerimaan.');
    }

    // UPDATE CART: ubah jumlah dan harga sebelum konfirmasi.
    public function updateCart(Request $request, int $idbarang)
    {
        $data = $request->validate([
            'jumlah' => 'required|integer|min:1|max:2147483647',
            'harga_terima' => 'required|integer|min:1|max:2147483647',
        ]);

        $cart = session($this->cartKey(), []);

        if (!isset($cart['items'][$idbarang])) {
            return redirect()->route('penerimaan.create')
                ->with('error', 'Barang tidak ditemukan di daftar.');
        }

        $jumlah = (int) $data['jumlah'];
        $harga = (int) $data['harga_terima'];

        // Sisa penerimaan diperiksa ulang dari database.
        $barang = null;

        foreach (
            $this->barangPengadaan((int) $cart['idpengadaan'])
            as $item
        ) {
            if ((int) $item->idbarang === $idbarang) {
                $barang = $item;
                break;
            }
        }

        if (!$barang || $jumlah > (int) $barang->sisa) {
            return back()->withErrors([
                'jumlah' => 'Jumlah melebihi sisa pengadaan.',
            ]);
        }

        if ($harga > intdiv(2147483647, $jumlah)) {
            return back()->withErrors([
                'harga_terima' => 'Subtotal melebihi batas database.',
            ]);
        }

        $cart['items'][$idbarang] = [
            'jumlah' => $jumlah,
            'harga_terima' => $harga,
        ];

        session([$this->cartKey() => $cart]);

        return redirect()
            ->route('penerimaan.create')
            ->with('success', 'Data barang berhasil diperbarui.');
    }

    // REMOVE CART: hapus satu barang dari daftar sementara.
    public function removeFromCart(int $idbarang)
    {
        $cart = session($this->cartKey(), []);

        if (!isset($cart['items'][$idbarang])) {
            return redirect()->route('penerimaan.create')
                ->with('error', 'Barang tidak ditemukan.');
        }

        unset($cart['items'][$idbarang]);

        if (empty($cart['items'])) {
            session()->forget($this->cartKey());
        } else {
            session([$this->cartKey() => $cart]);
        }

        return redirect()
            ->route('penerimaan.create')
            ->with('success', 'Barang dihapus dari daftar.');
    }

    // CLEAR CART: kosongkan seluruh daftar penerimaan sementara.
    public function clearCart()
    {
        session()->forget($this->cartKey());

        return redirect()
            ->route('penerimaan.create')
            ->with('success', 'Daftar penerimaan dikosongkan.');
    }

    // STORE: simpan satu header dan seluruh detail melalui SP.
    public function store()
    {
        $cart = session($this->cartKey(), []);

        $idpengadaan = (int) ($cart['idpengadaan'] ?? 0);
        $items = $cart['items'] ?? [];
        $iduser = (int) session('store_user.iduser');

        if ($idpengadaan <= 0 || empty($items)) {
            return redirect()
                ->route('penerimaan.create')
                ->with('error', 'Pilih pengadaan dan tambahkan barang dahulu.');
        }

        // Semua SP dijalankan dalam satu transaksi database.
        $idPenerimaan = DB::transaction(function () use (
            $idpengadaan,
            $iduser,
            $items
        ) {
            // Kunci pengadaan selama proses penerimaan.
            $pengadaan = DB::selectOne(
                "SELECT idpengadaan
                 FROM pengadaan
                 WHERE idpengadaan = ? AND status = 'P'
                 FOR UPDATE",
                [$idpengadaan]
            );

            if (!$pengadaan) {
                throw ValidationException::withMessages([
                    'idpengadaan' => 'Pengadaan tidak tersedia.',
                ]);
            }

            // Validasi ulang sisa barang pada saat konfirmasi.
            $barangMap = [];

            foreach ($this->barangPengadaan($idpengadaan) as $barang) {
                $barangMap[(int) $barang->idbarang] = $barang;
            }

            foreach ($items as $idbarang => $data) {
                $idbarang = (int) $idbarang;
                $jumlah = (int) ($data['jumlah'] ?? 0);
                $harga = (int) ($data['harga_terima'] ?? 0);

                if (
                    !isset($barangMap[$idbarang]) ||
                    $jumlah <= 0 ||
                    $harga <= 0 ||
                    $jumlah > (int) $barangMap[$idbarang]->sisa ||
                    $harga > intdiv(2147483647, max(1, $jumlah))
                ) {
                    throw ValidationException::withMessages([
                        'items' =>
                        'Isi keranjang tidak valid atau sisa pengadaan sudah berubah.',
                    ]);
                }
            }

            // Buat header penerimaan menggunakan SP.
            DB::statement('SET @pnm_id = NULL');

            DB::statement(
                'CALL sp_penerimaan_awal(?, ?, @pnm_id)',
                [$idpengadaan, $iduser]
            );

            $result = DB::selectOne(
                'SELECT @pnm_id AS id'
            );

            $id = (int) ($result->id ?? 0);

            if ($id <= 0) {
                throw ValidationException::withMessages([
                    'idpengadaan' =>
                    'Gagal membuat header penerimaan.',
                ]);
            }

            // Masukkan setiap barang ke detail penerimaan.
            foreach ($items as $idbarang => $data) {
                DB::statement('SET @pnm_detail = NULL');

                DB::statement(
                    'CALL sp_tambah_detail_penerimaan(?, ?, ?, ?, @pnm_detail)',
                    [
                        $id,
                        (int) $idbarang,
                        (int) $data['jumlah'],
                        (int) $data['harga_terima'],
                    ]
                );

                $detail = DB::selectOne(
                    'SELECT @pnm_detail AS id'
                );

                if (!$detail || !$detail->id) {
                    throw ValidationException::withMessages([
                        'items' =>
                        'Salah satu barang gagal disimpan. Seluruh penerimaan dibatalkan.',
                    ]);
                }
            }

            return $id;
        });

        // Hapus keranjang hanya setelah transaksi berhasil.
        session()->forget($this->cartKey());

        return redirect()
            ->route('penerimaan.show', $idPenerimaan)
            ->with('success', 'Penerimaan berhasil dikonfirmasi.');
    }

    // SHOW: detail penerimaan dari View.
    public function show(int $id)
    {
        $header = DB::selectOne(
            "SELECT * FROM v_penerimaan WHERE `No` = ?",
            [$id]
        );

        if (!$header) {
            abort(404);
        }

        $details = DB::select(
            "SELECT * FROM v_detail_penerimaan
             WHERE `No Penerimaan` = ?
             ORDER BY `No Detail`",
            [$id]
        );

        // Total nilai barang diterima dari View.
        $totalNilai = (int) DB::selectOne(
            "SELECT COALESCE(SUM(`Subtotal Terima`), 0) AS total
             FROM v_detail_penerimaan
             WHERE `No Penerimaan` = ?",
            [$id]
        )->total;

        $idpengadaan = (int) $header->{'No Pengadaan'};

        $barangPesanan = $this->barangPengadaan($idpengadaan);

        $sqlProgres = $this->sqlProgresPengadaan();

        $hasil = DB::selectOne(
            "SELECT kondisi
             FROM ($sqlProgres) AS progres
             WHERE idpengadaan = ?",
            [$idpengadaan]
        );

        $kondisi = $hasil->kondisi ?? 'Belum Diterima';

        // Perhitungan progres hanya untuk ditampilkan di UI.
        $jumlahDipesan = 0;
        $jumlahDiterima = 0;

        foreach ($barangPesanan as $barang) {
            $jumlahDipesan += (int) $barang->jumlah_pesan;
            $jumlahDiterima += (int) $barang->sudah_diterima;
        }

        $persenProgres = $jumlahDipesan > 0
            ? min(100, round($jumlahDiterima * 100 / $jumlahDipesan))
            : 0;

        // Periksa hubungan dengan Retur.
        $punyaRetur = (int) DB::selectOne(
            "SELECT EXISTS(
                SELECT 1 FROM retur
                WHERE idpenerimaan = ?
            ) AS ada",
            [$id]
        )->ada === 1;

        $detailReturIds = DB::select(
            "SELECT DISTINCT dr.iddetail_penerimaan
             FROM detail_retur dr
             JOIN retur r ON r.idretur = dr.idretur
             WHERE r.idpenerimaan = ?",
            [$id]
        );

        $terkunciDetailIds = array_map(
            fn($item) => (int) $item->iddetail_penerimaan,
            $detailReturIds
        );

        $canManage = in_array(
            (int) session('store_user.idrole'),
            [1, 3],
            true
        );

        return view('transaksi.penerimaan.show', compact(
            'header',
            'details',
            'barangPesanan',
            'totalNilai',
            'kondisi',
            'jumlahDipesan',
            'jumlahDiterima',
            'persenProgres',
            'punyaRetur',
            'terkunciDetailIds',
            'canManage'
        ));
    }

    // UPDATE DETAIL: ubah jumlah dan harga menggunakan SP.
    public function updateDetail(
        Request $request,
        int $id,
        int $detail
    ) {
        $data = $request->validate([
            'jumlah' => 'required|integer|min:1|max:2147483647',
            'harga_terima' => 'required|integer|min:1|max:2147483647',
        ]);

        // Pastikan detail termasuk penerimaan yang dipilih.
        $ada = DB::selectOne(
            "SELECT iddetail_penerimaan
             FROM detail_penerimaan
             WHERE idpenerimaan = ?
               AND iddetail_penerimaan = ?",
            [$id, $detail]
        );

        if (!$ada) {
            abort(404);
        }

        $jumlah = (int) $data['jumlah'];
        $harga = (int) $data['harga_terima'];

        if ($harga > intdiv(2147483647, $jumlah)) {
            return back()->with(
                'error',
                'Subtotal barang melebihi batas database.'
            );
        }

        $berhasil = DB::transaction(function () use (
            $detail,
            $jumlah,
            $harga
        ) {
            DB::statement('SET @pnm_berhasil = 0');

            DB::statement(
                'CALL sp_ubah_detail_penerimaan(?, ?, ?, @pnm_berhasil)',
                [$detail, $jumlah, $harga]
            );

            return (int) DB::selectOne(
                'SELECT @pnm_berhasil AS berhasil'
            )->berhasil;
        });

        return redirect()
            ->route('penerimaan.show', $id)
            ->with(
                $berhasil === 1 ? 'success' : 'error',
                $berhasil === 1
                    ? 'Detail penerimaan berhasil diperbarui.'
                    : 'Detail tidak dapat diubah. Periksa batas pesanan, stok, dan riwayat retur.'
            );
    }

    // DELETE DETAIL: hapus detail dan koreksi stok melalui SP/Trigger.
    public function destroyDetail(int $id, int $detail)
    {
        $ada = DB::selectOne(
            "SELECT iddetail_penerimaan
             FROM detail_penerimaan
             WHERE idpenerimaan = ?
               AND iddetail_penerimaan = ?",
            [$id, $detail]
        );

        if (!$ada) {
            abort(404);
        }

        // Jangan tinggalkan penerimaan dengan detail kosong.
        $jumlahDetail = (int) DB::selectOne(
            "SELECT COUNT(*) AS total
             FROM detail_penerimaan
             WHERE idpenerimaan = ?",
            [$id]
        )->total;

        if ($jumlahDetail <= 1) {
            return back()->with(
                'error',
                'Barang terakhir tidak dapat dihapus sendiri. Gunakan Hapus Penerimaan.'
            );
        }

        $berhasil = DB::transaction(function () use ($detail) {
            DB::statement('SET @pnm_berhasil = 0');

            DB::statement(
                'CALL sp_hapus_detail_penerimaan(?, @pnm_berhasil)',
                [$detail]
            );

            return (int) DB::selectOne(
                'SELECT @pnm_berhasil AS berhasil'
            )->berhasil;
        });

        return redirect()
            ->route('penerimaan.show', $id)
            ->with(
                $berhasil === 1 ? 'success' : 'error',
                $berhasil === 1
                    ? 'Detail penerimaan berhasil dihapus.'
                    : 'Detail tidak dapat dihapus karena stok tidak cukup atau sudah diretur.'
            );
    }

    // DELETE HEADER: hapus penerimaan melalui SP.
    public function destroy(int $id)
    {
        $ada = DB::selectOne(
            "SELECT idpenerimaan
             FROM penerimaan
             WHERE idpenerimaan = ?",
            [$id]
        );

        if (!$ada) {
            abort(404);
        }

        $berhasil = DB::transaction(function () use ($id) {
            DB::statement('SET @pnm_berhasil = 0');

            DB::statement(
                'CALL sp_hapus_penerimaan(?, @pnm_berhasil)',
                [$id]
            );

            return (int) DB::selectOne(
                'SELECT @pnm_berhasil AS berhasil'
            )->berhasil;
        });

        if ($berhasil !== 1) {
            return back()->with(
                'error',
                'Penerimaan tidak dapat dihapus karena sudah diretur atau stok tidak mencukupi.'
            );
        }

        return redirect()
            ->route('penerimaan.index')
            ->with('success', 'Penerimaan berhasil dihapus.');
    }
}
