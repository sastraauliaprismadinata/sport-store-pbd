<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\Pagination\LengthAwarePaginator;

class ReturController extends Controller
{
    // Keranjang sementara dipisahkan berdasarkan user login.
    private function cartKey(): string
    {
        return 'rtr_cart_' . (int) session('store_user.iduser');
    }

    // Ambil saldo terakhir Kartu Stok untuk barang terkait.
    private function sqlStok(): string
    {
        return "
            COALESCE((
                SELECT ks.stock
                FROM kartu_stok ks
                WHERE ks.idbarang = d.barang_idbarang
                ORDER BY ks.idkartu_stok DESC
                LIMIT 1
            ), 0)
        ";
    }

    // Semua detail dari satu PNM, termasuk yang sudah habis kuota retur.
    private function barangPenerimaan(int $idPenerimaan): array
    {
        $stokSql = $this->sqlStok();

        return DB::select(
            "SELECT
                d.iddetail_penerimaan AS iddetail,
                d.barang_idbarang AS idbarang,
                b.nama,
                s.nama_satuan,
                d.jumlah_terima AS diterima,
                fn_sisa_retur(d.iddetail_penerimaan) AS sisa_retur,
                $stokSql AS stok
             FROM detail_penerimaan d
             JOIN barang b
               ON b.idbarang = d.barang_idbarang
             JOIN satuan s
               ON s.idsatuan = b.idsatuan
             WHERE d.idpenerimaan = ?
             ORDER BY b.nama, d.iddetail_penerimaan",
            [$idPenerimaan]
        );
    }

    // Daftar PNM yang masih memiliki barang layak diretur.
    private function penerimaanOptions(): array
    {
        return DB::select(
            "SELECT
                vp.`No` AS idpenerimaan,
                vp.`No Pengadaan` AS idpengadaan,
                vp.`Nama Vendor` AS vendor
             FROM v_penerimaan vp
             WHERE EXISTS (
                SELECT 1
                FROM detail_penerimaan d
                WHERE d.idpenerimaan = vp.`No`
                  AND fn_sisa_retur(d.iddetail_penerimaan) > 0
                  AND COALESCE((
                      SELECT ks.stock
                      FROM kartu_stok ks
                      WHERE ks.idbarang = d.barang_idbarang
                      ORDER BY ks.idkartu_stok DESC
                      LIMIT 1
                  ), 0) > 0
             )
             ORDER BY vp.`No` DESC"
        );
    }

    // READ: halaman daftar Retur.
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $page = max(1, (int) $request->query('page', 1));
        $perPage = 10;

        $where = '';
        $params = [];

        if ($q !== '') {
            $conditions = [
                "`Nama Vendor` LIKE ?",
                "`Nama User` LIKE ?",
            ];

            $params = [
                '%' . $q . '%',
                '%' . $q . '%',
            ];

            // Pencarian RTR0001, PNM0001, PGD0001.
            if (preg_match('/^RTR0*(\d+)$/i', $q, $m)) {
                $conditions[] = "`No` = ?";
                $params[] = (int) $m[1];
            } elseif (preg_match('/^PNM0*(\d+)$/i', $q, $m)) {
                $conditions[] = "`No Penerimaan` = ?";
                $params[] = (int) $m[1];
            } elseif (preg_match('/^PGD0*(\d+)$/i', $q, $m)) {
                $conditions[] = "`No Pengadaan` = ?";
                $params[] = (int) $m[1];
            } elseif (ctype_digit($q)) {
                $conditions[] = "`No` = ?";
                $params[] = (int) $q;
            }

            $where = ' WHERE (' .
                implode(' OR ', $conditions) . ')';
        }

        $total = (int) DB::selectOne(
            "SELECT COUNT(*) AS total
             FROM v_retur" . $where,
            $params
        )->total;

        $lastPage = max(1, (int) ceil($total / $perPage));
        $page = min($page, $lastPage);
        $offset = ($page - 1) * $perPage;

        // READ melalui View Retur.
        $rows = DB::select(
            "SELECT * FROM v_retur"
                . $where .
                " ORDER BY `No` DESC
              LIMIT ? OFFSET ?",
            array_merge($params, [$perPage, $offset])
        );

        $retur = new LengthAwarePaginator(
            $rows,
            $total,
            $perPage,
            $page,
            [
                'path' => $request->url(),
                'query' => $request->query(),
            ]
        );

        // Statistik transaksi dan unit barang yang masih tercatat.
        $totalRetur = (int) DB::selectOne(
            "SELECT COUNT(*) AS total FROM v_retur"
        )->total;

        $totalBarangRetur = (int) DB::selectOne(
            "SELECT COALESCE(SUM(jumlah), 0) AS total
             FROM detail_retur"
        )->total;

        $canManage = in_array(
            (int) session('store_user.idrole'),
            [1, 3],
            true
        );

        return view('transaksi.retur.index', compact(
            'retur',
            'totalRetur',
            'totalBarangRetur',
            'canManage',
            'q'
        ));
    }

    // CREATE: form tambah dan keranjang Retur.
    public function create(Request $request)
    {
        $cart = session($this->cartKey(), []);
        $cartLocked = !empty($cart['items']);

        // PNM terkunci jika keranjang sudah memiliki barang.
        $selectedPnmId = $cartLocked
            ? (int) ($cart['idpenerimaan'] ?? 0)
            : (int) old(
                'idpenerimaan',
                $request->query('pnm', 0)
            );

        $penerimaanOptions = $this->penerimaanOptions();

        $header = null;
        $barangPenerimaan = [];
        $cartItems = [];
        $cartValid = true;

        $totalUnit = 0;

        if ($selectedPnmId > 0) {
            $header = DB::selectOne(
                "SELECT * FROM v_penerimaan
                 WHERE `No` = ?",
                [$selectedPnmId]
            );

            if ($header) {
                $barangPenerimaan =
                    $this->barangPenerimaan($selectedPnmId);
            }
        }

        if ($cartLocked && !$header) {
            $cartValid = false;
        }

        // Peta detail penerimaan berdasarkan ID detail.
        $detailMap = [];

        foreach ($barangPenerimaan as $barang) {
            $detailMap[(int) $barang->iddetail] = $barang;
        }

        // Validasi seluruh item Session.
        $jumlahPerBarang = [];
        $jumlahSesuaiStok = [];

        foreach (($cart['items'] ?? []) as $iddetail => $data) {
            $iddetail = (int) $iddetail;

            if (!isset($detailMap[$iddetail])) {
                $cartValid = false;
                continue;
            }

            $barang = $detailMap[$iddetail];

            $jumlah = (int) ($data['jumlah'] ?? 0);
            $alasan = trim((string) ($data['alasan'] ?? ''));

            $idbarang = (int) $barang->idbarang;

            $validItem =
                $jumlah > 0 &&
                $jumlah <= (int) $barang->sisa_retur &&
                $alasan !== '' &&
                mb_strlen($alasan) <= 200;

            if (!$validItem) {
                $cartValid = false;
            }

            $jumlahPerBarang[$idbarang] =
                ($jumlahPerBarang[$idbarang] ?? 0) + $jumlah;

            $jumlahSesuaiStok[$idbarang] = (int) $barang->stok;

            $cartItems[] = (object) [
                'iddetail' => $iddetail,
                'nama' => $barang->nama,
                'satuan' => $barang->nama_satuan,
                'jumlah' => $jumlah,
                'alasan' => $alasan,
                'stok' => (int) $barang->stok,
                'sisa_retur' => (int) $barang->sisa_retur,
                'valid' => $validItem,
            ];

            $totalUnit += $jumlah;
        }

        // Jika satu barang memiliki beberapa detail penerimaan,
        // kuantitas gabungan tetap tidak boleh melebihi stok.
        foreach ($jumlahPerBarang as $idbarang => $jumlah) {
            if ($jumlah > $jumlahSesuaiStok[$idbarang]) {
                $cartValid = false;
            }
        }

        if (count($cartItems) !== count($cart['items'] ?? [])) {
            $cartValid = false;
        }

        return view('transaksi.retur.create', compact(
            'penerimaanOptions',
            'selectedPnmId',
            'header',
            'barangPenerimaan',
            'cartItems',
            'cartLocked',
            'cartValid',
            'totalUnit'
        ));
    }

    // ADD CART: simpan barang Retur sementara di Session.
    public function addToCart(Request $request)
    {
        $data = $request->validate([
            'idpenerimaan' => 'required|integer|min:1',
            'iddetail' => 'required|integer|min:1',
            'jumlah' => 'required|integer|min:1|max:2147483647',
            'alasan' => 'required|string|max:200',
        ]);

        $idPenerimaan = (int) $data['idpenerimaan'];
        $idDetail = (int) $data['iddetail'];
        $jumlah = (int) $data['jumlah'];
        $alasan = trim($data['alasan']);

        if ($alasan === '') {
            return back()->withErrors([
                'alasan' => 'Alasan retur wajib diisi.',
            ])->withInput();
        }

        $cart = session($this->cartKey(), []);

        // Satu keranjang hanya boleh memakai satu PNM.
        if (
            !empty($cart['items']) &&
            (int) $cart['idpenerimaan'] !== $idPenerimaan
        ) {
            return back()->withErrors([
                'idpenerimaan' =>
                'PNM sudah terkunci. Kosongkan keranjang dahulu.',
            ])->withInput();
        }

        $header = DB::selectOne(
            "SELECT idpenerimaan
             FROM penerimaan
             WHERE idpenerimaan = ?",
            [$idPenerimaan]
        );

        if (!$header) {
            return back()->withErrors([
                'idpenerimaan' => 'Penerimaan tidak ditemukan.',
            ])->withInput();
        }

        $detailMap = [];

        foreach ($this->barangPenerimaan($idPenerimaan) as $barang) {
            $detailMap[(int) $barang->iddetail] = $barang;
        }

        if (!isset($detailMap[$idDetail])) {
            return back()->withErrors([
                'iddetail' =>
                'Barang tidak berasal dari penerimaan yang dipilih.',
            ])->withInput();
        }

        if (isset($cart['items'][$idDetail])) {
            return back()->withErrors([
                'iddetail' =>
                'Barang sudah di daftar retur. Gunakan tombol Ubah.',
            ])->withInput();
        }

        $barang = $detailMap[$idDetail];

        if ($jumlah > (int) $barang->sisa_retur) {
            return back()->withErrors([
                'jumlah' => 'Jumlah melebihi sisa hak retur.',
            ])->withInput();
        }

        // Hitung stok yang sudah dialokasikan oleh item lain
        // dalam keranjang dengan ID barang yang sama.
        $dialokasikan = 0;

        foreach (($cart['items'] ?? []) as $key => $item) {
            if (
                isset($detailMap[(int) $key]) &&
                (int) $detailMap[(int) $key]->idbarang
                === (int) $barang->idbarang
            ) {
                $dialokasikan += (int) $item['jumlah'];
            }
        }

        if (
            $jumlah + $dialokasikan > (int) $barang->stok
        ) {
            return back()->withErrors([
                'jumlah' =>
                'Jumlah retur melebihi stok tersedia.',
            ])->withInput();
        }

        if (empty($cart['items'])) {
            $cart = [
                'idpenerimaan' => $idPenerimaan,
                'items' => [],
            ];
        }

        $cart['items'][$idDetail] = [
            'jumlah' => $jumlah,
            'alasan' => $alasan,
        ];

        session([$this->cartKey() => $cart]);

        return redirect()
            ->route('retur.create')
            ->with('success', 'Barang ditambahkan ke daftar retur.');
    }

    // UPDATE CART: ubah jumlah dan alasan sementara.
    public function updateCart(Request $request, int $iddetail)
    {
        $data = $request->validate([
            'jumlah' => 'required|integer|min:1|max:2147483647',
            'alasan' => 'required|string|max:200',
        ]);

        $cart = session($this->cartKey(), []);

        if (!isset($cart['items'][$iddetail])) {
            return redirect()
                ->route('retur.create')
                ->with('error', 'Barang tidak ditemukan di daftar retur.');
        }

        $jumlah = (int) $data['jumlah'];
        $alasan = trim($data['alasan']);

        if ($alasan === '') {
            return back()->withErrors([
                'alasan' => 'Alasan retur wajib diisi.',
            ]);
        }

        $detailMap = [];

        foreach (
            $this->barangPenerimaan((int) $cart['idpenerimaan'])
            as $barang
        ) {
            $detailMap[(int) $barang->iddetail] = $barang;
        }

        if (!isset($detailMap[$iddetail])) {
            return back()->withErrors([
                'jumlah' => 'Barang sudah tidak tersedia.',
            ]);
        }

        $barang = $detailMap[$iddetail];

        if ($jumlah > (int) $barang->sisa_retur) {
            return back()->withErrors([
                'jumlah' => 'Jumlah melebihi sisa hak retur.',
            ]);
        }

        $dialokasikan = 0;

        foreach ($cart['items'] as $key => $item) {
            if (
                (int) $key !== $iddetail &&
                isset($detailMap[(int) $key]) &&
                (int) $detailMap[(int) $key]->idbarang
                === (int) $barang->idbarang
            ) {
                $dialokasikan += (int) $item['jumlah'];
            }
        }

        if ($jumlah + $dialokasikan > (int) $barang->stok) {
            return back()->withErrors([
                'jumlah' => 'Jumlah retur melebihi stok.',
            ]);
        }

        $cart['items'][$iddetail] = [
            'jumlah' => $jumlah,
            'alasan' => $alasan,
        ];

        session([$this->cartKey() => $cart]);

        return redirect()
            ->route('retur.create')
            ->with('success', 'Daftar retur berhasil diperbarui.');
    }

    // REMOVE CART: hapus satu item sementara.
    public function removeFromCart(int $iddetail)
    {
        $cart = session($this->cartKey(), []);

        if (!isset($cart['items'][$iddetail])) {
            return redirect()
                ->route('retur.create')
                ->with('error', 'Barang tidak ditemukan.');
        }

        $idPenerimaan = (int) $cart['idpenerimaan'];

        unset($cart['items'][$iddetail]);

        if (empty($cart['items'])) {
            session()->forget($this->cartKey());

            return redirect()
                ->route('retur.create', ['pnm' => $idPenerimaan])
                ->with('success', 'Barang dihapus dari daftar.');
        }

        session([$this->cartKey() => $cart]);

        return redirect()
            ->route('retur.create')
            ->with('success', 'Barang dihapus dari daftar.');
    }

    // CLEAR CART: kosongkan keranjang sementara.
    public function clearCart()
    {
        session()->forget($this->cartKey());

        return redirect()
            ->route('retur.create')
            ->with('success', 'Daftar retur dikosongkan.');
    }

    // STORE: buat header dan detail melalui SP dalam transaksi.
    public function store()
    {
        $cart = session($this->cartKey(), []);

        $idPenerimaan = (int) ($cart['idpenerimaan'] ?? 0);
        $items = $cart['items'] ?? [];
        $idUser = (int) session('store_user.iduser');

        if ($idPenerimaan <= 0 || empty($items)) {
            return redirect()
                ->route('retur.create')
                ->with('error', 'Pilih PNM dan tambahkan barang dahulu.');
        }

        ksort($items, SORT_NUMERIC);

        $idRetur = DB::transaction(function () use (
            $idPenerimaan,
            $idUser,
            $items
        ) {
            // Kunci header PNM saat mengonfirmasi retur.
            $penerimaan = DB::selectOne(
                "SELECT idpenerimaan
                 FROM penerimaan
                 WHERE idpenerimaan = ?
                 FOR UPDATE",
                [$idPenerimaan]
            );

            if (!$penerimaan || $idUser <= 0) {
                throw ValidationException::withMessages([
                    'idpenerimaan' =>
                    'Penerimaan atau petugas tidak valid.',
                ]);
            }

            $detailMap = [];

            foreach ($this->barangPenerimaan($idPenerimaan) as $barang) {
                $detailMap[(int) $barang->iddetail] = $barang;
            }

            $jumlahPerBarang = [];
            $idBarangUntukLock = [];

            // Validasi isi Session terhadap penerimaan terkini.
            foreach ($items as $idDetail => $item) {
                $idDetail = (int) $idDetail;
                $jumlah = (int) ($item['jumlah'] ?? 0);
                $alasan = trim((string) ($item['alasan'] ?? ''));

                if (!isset($detailMap[$idDetail])) {
                    throw ValidationException::withMessages([
                        'items' => 'Detail penerimaan tidak valid.',
                    ]);
                }

                $barang = $detailMap[$idDetail];
                $idBarang = (int) $barang->idbarang;

                if (
                    $jumlah <= 0 ||
                    $jumlah > (int) $barang->sisa_retur ||
                    $alasan === '' ||
                    mb_strlen($alasan) > 200
                ) {
                    throw ValidationException::withMessages([
                        'items' =>
                        'Jumlah atau alasan retur tidak valid.',
                    ]);
                }

                $jumlahPerBarang[$idBarang] =
                    ($jumlahPerBarang[$idBarang] ?? 0) + $jumlah;

                $idBarangUntukLock[$idBarang] = $idBarang;
            }

            // Kunci baris Master Barang sebagai pengaman
            // transaksi yang terjadi bersamaan.
            sort($idBarangUntukLock, SORT_NUMERIC);

            $placeholders = implode(
                ',',
                array_fill(0, count($idBarangUntukLock), '?')
            );

            DB::select(
                "SELECT idbarang FROM barang
                 WHERE idbarang IN ($placeholders)
                 ORDER BY idbarang
                 FOR UPDATE",
                $idBarangUntukLock
            );

            // Cek stok terbaru setelah lock.
            foreach ($jumlahPerBarang as $idBarang => $jumlah) {
                $stok = (int) DB::selectOne(
                    "SELECT COALESCE((
                        SELECT stock FROM kartu_stok
                        WHERE idbarang = ?
                        ORDER BY idkartu_stok DESC LIMIT 1
                     ), 0) AS stok",
                    [$idBarang]
                )->stok;

                if ($jumlah > $stok) {
                    throw ValidationException::withMessages([
                        'items' =>
                        'Stok berubah atau tidak mencukupi untuk retur.',
                    ]);
                }
            }

            // Periksa kembali kuota retur per detail.
            foreach ($items as $idDetail => $item) {
                $sisa = (int) DB::selectOne(
                    "SELECT fn_sisa_retur(?) AS sisa",
                    [(int) $idDetail]
                )->sisa;

                if ((int) $item['jumlah'] > $sisa) {
                    throw ValidationException::withMessages([
                        'items' =>
                        'Kuota retur berubah. Periksa keranjang.',
                    ]);
                }
            }

            // SP pertama: buat header retur.
            DB::statement('SET @rtr_id = NULL');

            DB::statement(
                'CALL sp_retur_awal(?, ?, @rtr_id)',
                [$idPenerimaan, $idUser]
            );

            $hasil = DB::selectOne(
                'SELECT @rtr_id AS id'
            );

            $id = (int) ($hasil->id ?? 0);

            if ($id <= 0 || $id > 2147483647) {
                throw ValidationException::withMessages([
                    'items' => 'Gagal membuat header retur.',
                ]);
            }

            // SP kedua: simpan seluruh detail barang retur.
            foreach ($items as $idDetail => $item) {
                DB::statement('SET @rtr_detail = NULL');

                DB::statement(
                    'CALL sp_tambah_detail_retur(?, ?, ?, ?, @rtr_detail)',
                    [
                        $id,
                        (int) $idDetail,
                        (int) $item['jumlah'],
                        trim((string) $item['alasan']),
                    ]
                );

                $hasilDetail = DB::selectOne(
                    'SELECT @rtr_detail AS id'
                );

                if (!$hasilDetail || !$hasilDetail->id) {
                    throw ValidationException::withMessages([
                        'items' =>
                        'Salah satu barang gagal diretur. Seluruh transaksi dibatalkan.',
                    ]);
                }
            }

            return $id;
        });

        // Session dihapus hanya setelah seluruh transaksi berhasil.
        session()->forget($this->cartKey());

        return redirect()
            ->route('retur.show', $idRetur)
            ->with('success', 'Retur berhasil dikonfirmasi.');
    }

    // SHOW: header dan detail Retur dari View.
    public function show(int $id)
    {
        $header = DB::selectOne(
            "SELECT * FROM v_retur WHERE `No` = ?",
            [$id]
        );

        if (!$header) {
            abort(404);
        }

        $details = DB::select(
            "SELECT * FROM v_detail_retur
             WHERE `No Retur` = ?
             ORDER BY `No Detail`",
            [$id]
        );

        $totalUnit = (int) DB::selectOne(
            "SELECT COALESCE(SUM(`Jumlah Retur`), 0) AS total
             FROM v_detail_retur
             WHERE `No Retur` = ?",
            [$id]
        )->total;

        // Informasi stok dan sisa retur untuk validasi edit.
        $detailInfo = DB::select(
            "SELECT
                dr.iddetail_retur,
                dp.iddetail_penerimaan,
                fn_sisa_retur(dp.iddetail_penerimaan)
                    AS sisa_retur,
                COALESCE((
                    SELECT ks.stock
                    FROM kartu_stok ks
                    WHERE ks.idbarang = dp.barang_idbarang
                    ORDER BY ks.idkartu_stok DESC
                    LIMIT 1
                ), 0) AS stok
             FROM detail_retur dr
             JOIN detail_penerimaan dp
               ON dp.iddetail_penerimaan = dr.iddetail_penerimaan
             WHERE dr.idretur = ?",
            [$id]
        );

        $infoMap = [];

        foreach ($detailInfo as $item) {
            $infoMap[(int) $item->iddetail_retur] = $item;
        }

        $canManage = in_array(
            (int) session('store_user.idrole'),
            [1, 3],
            true
        );

        return view('transaksi.retur.show', compact(
            'header',
            'details',
            'totalUnit',
            'infoMap',
            'canManage'
        ));
    }

    // UPDATE DETAIL: ubah jumlah atau alasan melalui SP.
    public function updateDetail(
        Request $request,
        int $id,
        int $detail
    ) {
        $data = $request->validate([
            'jumlah' => 'required|integer|min:1|max:2147483647',
            'alasan' => 'required|string|max:200',
        ]);

        $jumlah = (int) $data['jumlah'];
        $alasan = trim($data['alasan']);

        if ($alasan === '') {
            return back()->withErrors([
                'alasan' => 'Alasan retur wajib diisi.',
            ]);
        }

        $berhasil = DB::transaction(function () use (
            $id,
            $detail,
            $jumlah,
            $alasan
        ) {
            // Pastikan detail milik header yang dipilih.
            $row = DB::selectOne(
                "SELECT
                    dr.iddetail_retur,
                    dp.barang_idbarang
                 FROM detail_retur dr
                 JOIN detail_penerimaan dp
                   ON dp.iddetail_penerimaan = dr.iddetail_penerimaan
                 WHERE dr.idretur = ?
                   AND dr.iddetail_retur = ?
                 FOR UPDATE",
                [$id, $detail]
            );

            if (!$row) {
                abort(404);
            }

            // Kunci barang sebelum SP membaca stok terbaru.
            DB::selectOne(
                "SELECT idbarang FROM barang
                 WHERE idbarang = ? FOR UPDATE",
                [(int) $row->barang_idbarang]
            );

            DB::statement('SET @rtr_berhasil = 0');

            DB::statement(
                'CALL sp_ubah_detail_retur(?, ?, ?, @rtr_berhasil)',
                [$detail, $jumlah, $alasan]
            );

            return (int) DB::selectOne(
                'SELECT @rtr_berhasil AS berhasil'
            )->berhasil;
        });

        return redirect()
            ->route('retur.show', $id)
            ->with(
                $berhasil === 1 ? 'success' : 'error',
                $berhasil === 1
                    ? 'Detail retur berhasil diperbarui.'
                    : 'Detail tidak dapat diubah. Periksa kuota retur dan stok.'
            );
    }

    // DELETE DETAIL: hapus detail via SP, trigger kembalikan stok.
    public function destroyDetail(int $id, int $detail)
    {
        $berhasil = DB::transaction(function () use ($id, $detail) {
            $header = DB::selectOne(
                "SELECT idretur FROM retur
                 WHERE idretur = ? FOR UPDATE",
                [$id]
            );

            if (!$header) {
                abort(404);
            }

            $row = DB::selectOne(
                "SELECT iddetail_retur
                 FROM detail_retur
                 WHERE idretur = ?
                   AND iddetail_retur = ?",
                [$id, $detail]
            );

            if (!$row) {
                abort(404);
            }

            // Jangan tinggalkan header RTR tanpa detail.
            $jumlahDetail = (int) DB::selectOne(
                "SELECT COUNT(*) AS total
                 FROM detail_retur
                 WHERE idretur = ?",
                [$id]
            )->total;

            if ($jumlahDetail <= 1) {
                throw ValidationException::withMessages([
                    'detail' =>
                    'Barang terakhir tidak dapat dihapus sendiri. Gunakan Hapus Retur.',
                ]);
            }

            DB::statement('SET @rtr_berhasil = 0');

            DB::statement(
                'CALL sp_hapus_detail_retur(?, @rtr_berhasil)',
                [$detail]
            );

            return (int) DB::selectOne(
                'SELECT @rtr_berhasil AS berhasil'
            )->berhasil;
        });

        return redirect()
            ->route('retur.show', $id)
            ->with(
                $berhasil === 1 ? 'success' : 'error',
                $berhasil === 1
                    ? 'Detail retur berhasil dihapus. Stok dikembalikan.'
                    : 'Detail retur gagal dihapus.'
            );
    }

    // DELETE HEADER: hapus seluruh retur lewat SP.
    public function destroy(int $id)
    {
        $berhasil = DB::transaction(function () use ($id) {
            $header = DB::selectOne(
                "SELECT idretur FROM retur
                 WHERE idretur = ? FOR UPDATE",
                [$id]
            );

            if (!$header) {
                abort(404);
            }

            DB::statement('SET @rtr_berhasil = 0');

            DB::statement(
                'CALL sp_hapus_retur(?, @rtr_berhasil)',
                [$id]
            );

            return (int) DB::selectOne(
                'SELECT @rtr_berhasil AS berhasil'
            )->berhasil;
        });

        if ($berhasil !== 1) {
            return back()->with(
                'error',
                'Retur gagal dihapus.'
            );
        }

        return redirect()
            ->route('retur.index')
            ->with(
                'success',
                'Retur berhasil dihapus. Stok sudah dikembalikan.'
            );
    }
}
