<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\Pagination\LengthAwarePaginator;

class PenjualanController extends Controller
{
    // Keranjang sementara berdasarkan ID user login.
    private function cartKey(): string
    {
        return 'pnj_cart_' . (int) session('store_user.iduser');
    }

    // Ambil margin aktif; harus tepat satu.
    private function marginAktif(): ?float
    {
        $margin = DB::selectOne(
            "SELECT
                COUNT(*) AS jumlah,
                MAX(persen) AS persen
             FROM margin_penjualan
             WHERE status = 1"
        );

        return $margin && (int) $margin->jumlah === 1
            ? (float) $margin->persen
            : null;
    }

    // Ekspresi stok terakhir dari Kartu Stok.
    private function sqlStok(): string
    {
        return "
            COALESCE((
                SELECT ks.stock
                FROM kartu_stok ks
                WHERE ks.idbarang = b.idbarang
                ORDER BY ks.idkartu_stok DESC
                LIMIT 1
            ), 0)
        ";
    }

    // READ: daftar Penjualan dari View.
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $page = max(1, (int) $request->query('page', 1));
        $perPage = 10;

        $where = '';
        $params = [];

        // Cari berdasarkan kasir dan nomor PNJ.
        if ($q !== '') {
            $conditions = ["`Nama User` LIKE ?"];
            $params[] = '%' . $q . '%';

            if (preg_match('/^(?:PNJ)?0*(\d+)$/i', $q, $match)) {
                $conditions[] = "`No` = ?";
                $params[] = (int) $match[1];
            }

            $where = ' WHERE (' . implode(' OR ', $conditions) . ')';
        }

        // Jumlah data sesuai pencarian.
        $total = (int) DB::selectOne(
            "SELECT COUNT(*) AS total
             FROM v_penjualan" . $where,
            $params
        )->total;

        $lastPage = max(1, (int) ceil($total / $perPage));
        $page = min($page, $lastPage);
        $offset = ($page - 1) * $perPage;

        // Data utama diambil dari View.
        $rows = DB::select(
            "SELECT * FROM v_penjualan"
                . $where .
                " ORDER BY `No` DESC
              LIMIT ? OFFSET ?",
            array_merge($params, [$perPage, $offset])
        );

        $penjualan = new LengthAwarePaginator(
            $rows,
            $total,
            $perPage,
            $page,
            [
                'path' => $request->url(),
                'query' => $request->query(),
            ]
        );

        // Statistik dari View Penjualan.
        $statistik = DB::selectOne(
            "SELECT
                COUNT(*) AS total_penjualan,
                COALESCE(SUM(`Total`), 0) AS nilai_penjualan
             FROM v_penjualan"
        );

        $canManage = in_array(
            (int) session('store_user.idrole'),
            [1, 5],
            true
        );

        return view('transaksi.penjualan.index', compact(
            'penjualan',
            'statistik',
            'q',
            'canManage'
        ));
    }

    // CREATE: tampilkan katalog dan keranjang Session.
    public function create(Request $request)
    {
        $q = trim((string) $request->query('q', ''));

        $margin = $this->marginAktif();
        $marginValid = $margin !== null;
        $stokSql = $this->sqlStok();

        // Katalog: seluruh barang aktif, termasuk stok nol.
        $whereCari = '';
        $params = [
            $marginValid ? 1 : 0,
            $margin ?? 0,
        ];

        if ($q !== '') {
            $whereCari = " AND b.nama LIKE ?";
            $params[] = '%' . $q . '%';
        }

        // Harga jual diproses oleh Function database.
        $barangs = DB::select(
            "SELECT
                b.idbarang,
                b.nama,
                b.jenis,
                s.nama_satuan,
                b.harga AS harga_master,
                $stokSql AS stok,
                CASE
                    WHEN ? = 1
                    THEN fn_harga_jual(b.harga, ?)
                    ELSE NULL
                END AS harga_jual
             FROM barang b
             JOIN satuan s
               ON s.idsatuan = b.idsatuan
             WHERE b.status = 1
               $whereCari
             ORDER BY b.nama",
            $params
        );

        // Keranjang sementara belum membuat transaksi DB.
        $cart = session($this->cartKey(), []);
        $cartItems = [];
        $cartValid = $marginValid;

        $subtotal = 0;
        $ppn = 0;
        $total = 0;
        $totalUnit = 0;

        foreach ($cart as $idbarang => $jumlah) {
            $idbarang = (int) $idbarang;
            $jumlah = (int) $jumlah;

            // Cek barang dan stok teraktual.
            $barang = DB::selectOne(
                "SELECT
                    b.idbarang,
                    b.nama,
                    b.harga,
                    b.status,
                    s.nama_satuan,
                    $stokSql AS stok
                 FROM barang b
                 JOIN satuan s
                   ON s.idsatuan = b.idsatuan
                 WHERE b.idbarang = ?",
                [$idbarang]
            );

            if (!$barang) {
                $cartValid = false;
                continue;
            }

            $hargaJual = null;
            $subtotalItem = 0;

            if ($marginValid) {
                $hasilHarga = DB::selectOne(
                    "SELECT fn_harga_jual(?, ?) AS harga",
                    [(int) $barang->harga, $margin]
                );

                $hargaJual = (int) $hasilHarga->harga;
            }

            // Harga dan jumlah harus tetap aman untuk kolom INT.
            $validItem = (
                (int) $barang->status === 1 &&
                $jumlah > 0 &&
                $jumlah <= (int) $barang->stok &&
                $hargaJual !== null &&
                $hargaJual >= 0 &&
                $hargaJual <= 2147483647 &&
                (
                    $hargaJual === 0 ||
                    $jumlah <= intdiv(2147483647, $hargaJual)
                )
            );

            if (!$validItem) {
                $cartValid = false;
            } else {
                // Subtotal setiap barang dari Function database.
                $subtotalItem = (int) DB::selectOne(
                    "SELECT fn_hitung_subtotal(?, ?) AS nilai",
                    [$hargaJual, $jumlah]
                )->nilai;
            }

            $cartItems[] = (object) [
                'idbarang' => $idbarang,
                'nama' => $barang->nama,
                'satuan' => $barang->nama_satuan,
                'stok' => (int) $barang->stok,
                'status' => (int) $barang->status,
                'harga_jual' => $hargaJual,
                'jumlah' => $jumlah,
                'subtotal' => $subtotalItem,
                'valid' => $validItem,
            ];

            $subtotal += $subtotalItem;
            $totalUnit += $jumlah;
        }

        // PPN menggunakan Function MySQL, bukan rumus PHP.
        if ($subtotal <= 2147483647) {
            $ppn = (int) DB::selectOne(
                "SELECT fn_hitung_ppn(?) AS nilai",
                [$subtotal]
            )->nilai;

            $total = $subtotal + $ppn;
        } else {
            $cartValid = false;
        }

        if ($total > 2147483647) {
            $cartValid = false;
        }

        if (count($cartItems) !== count($cart)) {
            $cartValid = false;
        }

        return view('transaksi.penjualan.create', compact(
            'barangs',
            'cartItems',
            'cartValid',
            'margin',
            'marginValid',
            'subtotal',
            'ppn',
            'total',
            'totalUnit',
            'q'
        ));
    }

    // ADD CART: klik kartu produk untuk menambah satu unit.
    public function addToCart(Request $request)
    {
        $data = $request->validate([
            'idbarang' => 'required|integer|min:1',
        ]);

        $idbarang = (int) $data['idbarang'];

        // Penjualan memerlukan tepat satu margin aktif.
        if ($this->marginAktif() === null) {
            return back()->with(
                'error',
                'Tidak ada satu margin aktif yang valid. Hubungi Owner.'
            );
        }

        $stokSql = $this->sqlStok();

        $barang = DB::selectOne(
            "SELECT
                b.idbarang,
                b.nama,
                $stokSql AS stok
             FROM barang b
             WHERE b.idbarang = ?
               AND b.status = 1",
            [$idbarang]
        );

        if (!$barang) {
            return back()->with(
                'error',
                'Barang tidak ditemukan atau tidak aktif.'
            );
        }

        $cart = session($this->cartKey(), []);
        $jumlahLama = (int) ($cart[$idbarang] ?? 0);
        $jumlahBaru = $jumlahLama + 1;

        // Stok tidak boleh kosong atau kurang.
        if (
            (int) $barang->stok <= 0 ||
            $jumlahBaru > (int) $barang->stok
        ) {
            return back()->with(
                'error',
                'Stok ' . $barang->nama . ' tidak mencukupi.'
            );
        }

        $cart[$idbarang] = $jumlahBaru;

        session([$this->cartKey() => $cart]);

        return back()->with(
            'success',
            $barang->nama . ' ditambahkan ke keranjang.'
        );
    }

    // UPDATE CART: ubah jumlah sebelum konfirmasi.
    public function updateCart(Request $request, int $idbarang)
    {
        $data = $request->validate([
            'jumlah' => 'required|integer|min:1|max:2147483647',
        ]);

        $cart = session($this->cartKey(), []);

        if (!array_key_exists($idbarang, $cart)) {
            return redirect()
                ->route('penjualan.create')
                ->with('error', 'Barang tidak ada dalam keranjang.');
        }

        $stokSql = $this->sqlStok();

        $barang = DB::selectOne(
            "SELECT
                b.idbarang,
                $stokSql AS stok
             FROM barang b
             WHERE b.idbarang = ?
               AND b.status = 1",
            [$idbarang]
        );

        $jumlah = (int) $data['jumlah'];

        if (
            !$barang ||
            $jumlah > (int) $barang->stok
        ) {
            return back()->withErrors([
                'jumlah' =>
                'Jumlah melebihi stok yang tersedia.',
            ]);
        }

        $cart[$idbarang] = $jumlah;

        session([$this->cartKey() => $cart]);

        return back()->with(
            'success',
            'Jumlah barang berhasil diperbarui.'
        );
    }

    // REMOVE CART: hapus barang sebelum konfirmasi.
    public function removeFromCart(int $idbarang)
    {
        $cart = session($this->cartKey(), []);

        if (!array_key_exists($idbarang, $cart)) {
            return back()->with(
                'error',
                'Barang tidak ditemukan di keranjang.'
            );
        }

        unset($cart[$idbarang]);

        if (empty($cart)) {
            session()->forget($this->cartKey());
        } else {
            session([$this->cartKey() => $cart]);
        }

        return back()->with(
            'success',
            'Barang berhasil dihapus dari keranjang.'
        );
    }

    // CLEAR CART: batalkan seluruh keranjang sementara.
    public function clearCart()
    {
        session()->forget($this->cartKey());

        return redirect()
            ->route('penjualan.create')
            ->with('success', 'Keranjang berhasil dikosongkan.');
    }

    // STORE: konfirmasi penjualan secara atomik melalui SP.
    public function store()
    {
        $cart = session($this->cartKey(), []);
        $iduser = (int) session('store_user.iduser');

        if (empty($cart)) {
            return redirect()
                ->route('penjualan.create')
                ->with('error', 'Tambahkan barang sebelum konfirmasi.');
        }

        // Urutkan ID barang untuk mengurangi risiko deadlock.
        ksort($cart, SORT_NUMERIC);

        $idPenjualan = DB::transaction(function () use (
            $cart,
            $iduser
        ) {
            // Margin harus tersedia.
            if ($this->marginAktif() === null) {
                throw ValidationException::withMessages([
                    'margin' =>
                    'Margin aktif tidak valid. Periksa Data Master Margin.',
                ]);
            }

            $stokSql = $this->sqlStok();

            // Validasi stok dan kunci baris barang selama transaksi.
            foreach ($cart as $idbarang => $jumlah) {
                $idbarang = (int) $idbarang;
                $jumlah = (int) $jumlah;

                $barang = DB::selectOne(
                    "SELECT
                        b.idbarang,
                        b.status,
                        $stokSql AS stok
                     FROM barang b
                     WHERE b.idbarang = ?
                     FOR UPDATE",
                    [$idbarang]
                );

                if (
                    !$barang ||
                    (int) $barang->status !== 1 ||
                    $jumlah <= 0 ||
                    $jumlah > 2147483647 ||
                    $jumlah > (int) $barang->stok
                ) {
                    throw ValidationException::withMessages([
                        'items' =>
                        'Stok atau status barang telah berubah. Periksa keranjang sebelum konfirmasi.',
                    ]);
                }
            }

            // SP pertama: buat satu header penjualan.
            DB::statement('SET @pnj_id = NULL');

            DB::statement(
                'CALL sp_penjualan_awal(?, @pnj_id)',
                [$iduser]
            );

            $hasil = DB::selectOne(
                'SELECT @pnj_id AS id'
            );

            $id = (int) ($hasil->id ?? 0);

            if ($id <= 0) {
                throw ValidationException::withMessages([
                    'items' =>
                    'Gagal membuat header penjualan.',
                ]);
            }

            // SP kedua: simpan seluruh detail penjualan.
            foreach ($cart as $idbarang => $jumlah) {
                DB::statement('SET @pnj_detail = NULL');

                DB::statement(
                    'CALL sp_tambah_detail_penjualan(?, ?, ?, @pnj_detail)',
                    [
                        $id,
                        (int) $idbarang,
                        (int) $jumlah,
                    ]
                );

                $detail = DB::selectOne(
                    'SELECT @pnj_detail AS id'
                );

                // Seluruh transaksi rollback jika satu barang gagal.
                if (!$detail || !$detail->id) {
                    throw ValidationException::withMessages([
                        'items' =>
                        'Salah satu barang gagal diproses. Periksa stok, margin, dan batas nilai transaksi.',
                    ]);
                }
            }

            return $id;
        });

        // Session hanya dihapus setelah seluruh SP berhasil.
        session()->forget($this->cartKey());

        return redirect()
            ->route('penjualan.show', $idPenjualan)
            ->with('success', 'Penjualan berhasil dikonfirmasi.');
    }

    // SHOW: detail transaksi yang sudah selesai (read-only).
    public function show(int $id)
    {
        $header = DB::selectOne(
            "SELECT * FROM v_penjualan WHERE `No` = ?",
            [$id]
        );

        if (!$header) {
            abort(404);
        }

        $details = DB::select(
            "SELECT * FROM v_detail_penjualan
             WHERE `No Penjualan` = ?
             ORDER BY `No Detail`",
            [$id]
        );

        return view('transaksi.penjualan.show', compact(
            'header',
            'details'
        ));
    }

    // NOTA: tampilan khusus cetak.
    public function nota(int $id)
    {
        $header = DB::selectOne(
            "SELECT * FROM v_penjualan WHERE `No` = ?",
            [$id]
        );

        if (!$header) {
            abort(404);
        }

        $details = DB::select(
            "SELECT * FROM v_detail_penjualan
             WHERE `No Penjualan` = ?
             ORDER BY `No Detail`",
            [$id]
        );

        return view('transaksi.penjualan.nota', compact(
            'header',
            'details'
        ));
    }
}
