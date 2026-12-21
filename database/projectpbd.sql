-- ====================
-- 	Editable Database
-- ====================
DROP DATABASE if exists sport_store;
CREATE DATABASE if not exists sport_store;
USE sport_store;


-- =================
-- 	Membuat Tabel
-- =================
-- tabel master
CREATE TABLE satuan (
    idsatuan INT PRIMARY KEY AUTO_INCREMENT,
    nama_satuan VARCHAR(45),
    status TINYINT
);

CREATE TABLE vendor (
    idvendor INT PRIMARY KEY AUTO_INCREMENT,
    nama_vendor VARCHAR(100),
    badan_hukum CHAR(1),
    status CHAR(1)
);

CREATE TABLE `role` (
    idrole INT PRIMARY KEY AUTO_INCREMENT,
    nama_role VARCHAR(100)
);

CREATE TABLE `user` (
    iduser INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(45),
    password VARCHAR(100),
    idrole INT
);

CREATE TABLE barang (
    idbarang INT PRIMARY KEY AUTO_INCREMENT,
    jenis CHAR(1),
    nama VARCHAR(45),
    idsatuan INT,
    `status` TINYINT,
    harga INT
);

CREATE TABLE margin_penjualan (
    idmargin_penjualan INT PRIMARY KEY AUTO_INCREMENT,
    created_at TIMESTAMP,
    persen DOUBLE,
    `status` TINYINT,
    iduser INT,
    updated_at TIMESTAMP
);

-- tabel transaksi
CREATE TABLE pengadaan (
    idpengadaan BIGINT PRIMARY KEY AUTO_INCREMENT,
    `timestamp` TIMESTAMP,
    user_iduser INT,
    status CHAR(1),
    vendor_idvendor INT,
    subtotal_nilai INT,
    ppn INT,
    total_nilai INT
);

CREATE TABLE detail_pengadaan (
    iddetail_pengadaan BIGINT PRIMARY KEY AUTO_INCREMENT,
    harga_satuan INT,
    jumlah INT,
    sub_total INT,
    idbarang INT,
    idpengadaan BIGINT
);

CREATE TABLE penerimaan (
    idpenerimaan BIGINT PRIMARY KEY AUTO_INCREMENT,
    created_at TIMESTAMP,
    status CHAR(1),
    idpengadaan BIGINT,
    iduser INT
);

CREATE TABLE detail_penerimaan (
    iddetail_penerimaan BIGINT PRIMARY KEY AUTO_INCREMENT,
    idpenerimaan BIGINT,
    barang_idbarang INT,
    jumlah_terima INT,
    harga_satuan_terima INT,
    sub_total_terima INT
);

CREATE TABLE penjualan (
    idpenjualan INT PRIMARY KEY AUTO_INCREMENT,
    created_at TIMESTAMP,
    subtotal_nilai INT,
    ppn INT,
    total_nilai INT,
    iduser INT,
    idmargin_penjualan INT
);

CREATE TABLE detail_penjualan (
    iddetail_penjualan BIGINT PRIMARY KEY AUTO_INCREMENT,
    harga_satuan INT,
    jumlah INT,
    subtotal INT,
    penjualan_idpenjualan INT,
    idbarang INT
);

CREATE TABLE kartu_stok (
    idkartu_stok BIGINT PRIMARY KEY AUTO_INCREMENT,
    jenis_transaksi CHAR(1),
    masuk INT,
    keluar INT,
    stock INT,
    created_at TIMESTAMP,
    idtransaksi INT,
    idbarang INT
);

CREATE TABLE `retur` (
    idretur BIGINT PRIMARY KEY AUTO_INCREMENT,
    created_at TIMESTAMP,
    idpenerimaan BIGINT,
    iduser INT
);

CREATE TABLE detail_retur (
    iddetail_retur INT PRIMARY KEY AUTO_INCREMENT,
    jumlah INT,
    alasan VARCHAR(200),
    idretur BIGINT,
    iddetail_penerimaan BIGINT
);


-- ==============
-- 	Foreign Key
-- ==============
-- user → role
ALTER TABLE `user`
ADD CONSTRAINT fk_user_role
FOREIGN KEY (idrole)
REFERENCES `role`(idrole);

-- barang → satuan
ALTER TABLE barang
ADD CONSTRAINT fk_barang_satuan
FOREIGN KEY (idsatuan)
REFERENCES satuan(idsatuan);

-- margin_penjualan → user
ALTER TABLE margin_penjualan
ADD CONSTRAINT fk_margin_user
FOREIGN KEY (iduser)
REFERENCES `user`(iduser);

-- pengadaan → user
ALTER TABLE pengadaan
ADD CONSTRAINT fk_pengadaan_user
FOREIGN KEY (user_iduser)
REFERENCES `user`(iduser);

-- pengadaan → vendor
ALTER TABLE pengadaan
ADD CONSTRAINT fk_pengadaan_vendor
FOREIGN KEY (vendor_idvendor)
REFERENCES vendor(idvendor);

-- detail_pengadaan → barang
ALTER TABLE detail_pengadaan
ADD CONSTRAINT fk_detail_pengadaan_barang
FOREIGN KEY (idbarang)
REFERENCES barang(idbarang);

-- detail_pengadaan → pengadaan
ALTER TABLE detail_pengadaan
ADD CONSTRAINT fk_detail_pengadaan_pengadaan
FOREIGN KEY (idpengadaan)
REFERENCES pengadaan(idpengadaan);

-- penerimaan → pengadaan
ALTER TABLE penerimaan
ADD CONSTRAINT fk_penerimaan_pengadaan
FOREIGN KEY (idpengadaan)
REFERENCES pengadaan(idpengadaan);

-- penerimaan → user
ALTER TABLE penerimaan
ADD CONSTRAINT fk_penerimaan_user
FOREIGN KEY (iduser)
REFERENCES `user`(iduser);

-- detail_penerimaan → penerimaan
ALTER TABLE detail_penerimaan
ADD CONSTRAINT fk_detail_penerimaan_penerimaan
FOREIGN KEY (idpenerimaan)
REFERENCES penerimaan(idpenerimaan);

-- detail_penerimaan → barang
ALTER TABLE detail_penerimaan
ADD CONSTRAINT fk_detail_penerimaan_barang
FOREIGN KEY (barang_idbarang)
REFERENCES barang(idbarang);

-- penjualan → user
ALTER TABLE penjualan
ADD CONSTRAINT fk_penjualan_user
FOREIGN KEY (iduser)
REFERENCES `user`(iduser);

-- penjualan → margin_penjualan
ALTER TABLE penjualan
ADD CONSTRAINT fk_penjualan_margin
FOREIGN KEY (idmargin_penjualan)
REFERENCES margin_penjualan(idmargin_penjualan);

-- detail_penjualan → penjualan
ALTER TABLE detail_penjualan
ADD CONSTRAINT fk_detail_penjualan_penjualan
FOREIGN KEY (penjualan_idpenjualan)
REFERENCES penjualan(idpenjualan);

-- detail_penjualan → barang
ALTER TABLE detail_penjualan
ADD CONSTRAINT fk_detail_penjualan_barang
FOREIGN KEY (idbarang)
REFERENCES barang(idbarang);

-- kartu_stok → barang
ALTER TABLE kartu_stok
ADD CONSTRAINT fk_kartu_stok_barang
FOREIGN KEY (idbarang)
REFERENCES barang(idbarang);

-- retur → penerimaan
ALTER TABLE `retur`
ADD CONSTRAINT fk_retur_penerimaan
FOREIGN KEY (idpenerimaan)
REFERENCES penerimaan(idpenerimaan);

-- retur → user
ALTER TABLE `retur`
ADD CONSTRAINT fk_retur_user
FOREIGN KEY (iduser)
REFERENCES `user`(iduser);

-- detail_retur → retur
ALTER TABLE detail_retur
ADD CONSTRAINT fk_detail_retur_retur
FOREIGN KEY (idretur)
REFERENCES `retur`(idretur);

-- detail_retur → detail_penerimaan
ALTER TABLE detail_retur
ADD CONSTRAINT fk_detail_retur_detail_penerimaan
FOREIGN KEY (iddetail_penerimaan)
REFERENCES detail_penerimaan(iddetail_penerimaan);


-- ===================================
-- 	Menambahkan Data di Tabel Master
-- ===================================
INSERT INTO satuan (idsatuan, nama_satuan, status)
VALUES
(1, 'Pasang', 1),
(2, 'Pcs', 1),
(3, 'Set', 1),
(4, 'Pack', 1),
(5, 'Tube', 1);

-- P = PT
-- C = CV
INSERT INTO vendor (idvendor, nama_vendor, badan_hukum, status)
VALUES
(1, 'PT Sport Nusantara Distribusi', 'P', 'A'),
(2, 'CV Arena Sport Supply', 'C', 'A'),
(3, 'PT Perlengkapan Olahraga Mandiri', 'P', 'A'),
(4, 'CV Sportwear Indonesia', 'C', 'A'),
(5, 'PT Prima Sport Indonesia', 'P', 'A');

INSERT INTO `role` (idrole, nama_role)
VALUES
(1, 'Owner'),
(2, 'Admin Pengadaan'),
(3, 'Staff Gudang'),
(4, 'Admin Stok'),
(5, 'Kasir');

INSERT INTO `user` (iduser, username, password, idrole)
VALUES
(1, 'Aditya', 'dty123', 1),
(2, 'Bintang', 'bntng123', 2),
(3, 'Candra', 'cndr123', 3),
(4, 'Dimas', 'dms123', 4),
(5, 'Erlan', 'rln123', 5);

-- B = Bola
-- R = Raket
-- P = Pakaian Olahraga
-- S = Sepatu Olahraga
-- A = Aksesori Olahraga
INSERT INTO barang
(idbarang, jenis, nama, idsatuan, status, harga)
VALUES
(1, 'B', 'Bola Basket Size 7', 2, 1, 245000),
(2, 'R', 'Raket Badminton Carbon', 2, 1, 350000),
(3, 'P', 'Jersey Futsal Hitam Size L', 2, 1, 145000),
(4, 'S', 'Sepatu Running Navy EU 42', 1, 1, 460000),
(5, 'A', 'Kaos Kaki Sport Pack 3 Pasang', 4, 1, 75000);

INSERT INTO margin_penjualan
(idmargin_penjualan, created_at, persen, status, iduser, updated_at)
VALUES
(1, '2026-10-02 08:00:00', 10.00, 0, 1, '2026-10-02 08:00:00'),
(2, '2026-10-02 08:30:00', 20.00, 0, 1, '2026-10-02 08:30:00'),
(3, '2026-10-02 09:00:00', 30.00, 0, 1, '2026-10-02 09:00:00'),
(4, '2026-10-02 09:30:00', 40.00, 0, 1, '2026-10-02 09:30:00'),
(5, '2026-10-02 10:00:00', 50.00, 0, 1, '2026-10-02 10:00:00');


-- ==============
-- Membuat View 
-- ==============
CREATE OR REPLACE VIEW v_satuan AS
SELECT
    idsatuan AS 'No',
    nama_satuan AS 'Satuan',
    CASE
        WHEN status = 1 THEN 'Aktif'
        WHEN status = 0 THEN 'Tidak Aktif'
    END AS 'Status'
FROM satuan;

CREATE OR REPLACE VIEW v_vendor AS
SELECT
    idvendor AS 'No',
    nama_vendor AS 'Vendor',
    CASE
        WHEN badan_hukum = 'P' THEN 'PT'
        WHEN badan_hukum = 'C' THEN 'CV'
	END AS 'Badan Hukum',
    CASE
        WHEN status = 'A' THEN 'Aktif'
        ELSE 'Tidak Aktif'
    END AS 'Status'
FROM vendor;

CREATE OR REPLACE VIEW v_role AS
SELECT
    idrole AS 'No',
    nama_role AS 'Role'
FROM `role`;

CREATE OR REPLACE VIEW v_user AS
SELECT
    u.iduser AS 'No',
    u.username AS 'Nama',
    r.nama_role AS 'Role'
FROM `user` u
JOIN `role` r
    ON u.idrole = r.idrole;

CREATE OR REPLACE VIEW v_barang AS
SELECT
    b.idbarang AS 'No',
    CASE
    WHEN b.jenis = 'B' THEN 'Bola'
    WHEN b.jenis = 'R' THEN 'Raket'
    WHEN b.jenis = 'P' THEN 'Pakaian'
    WHEN b.jenis = 'S' THEN 'Sepatu'
    WHEN b.jenis = 'A' THEN 'Aksesori'
END AS 'Jenis',
    b.nama AS 'Barang',
    s.nama_satuan AS 'Satuan',
    CASE
        WHEN b.status = 1 THEN 'Tersedia'
        WHEN b.status = 0 THEN 'Tidak Tersedia'
    END AS status,
    b.harga AS "Harga"
FROM barang b
JOIN satuan s
    ON b.idsatuan = s.idsatuan;
    
CREATE OR REPLACE VIEW v_margin_penjualan AS
SELECT
    m.idmargin_penjualan AS 'No',
    m.persen AS 'Persen',
    CASE
        WHEN m.status = 1 THEN 'Aktif'
        WHEN m.status = 0 THEN 'Tidak Aktif'
    END AS 'Status',
    m.created_at AS 'Dibuat',
    m.updated_at AS 'Diupdate',
    u.username AS 'Nama User'
FROM margin_penjualan m
JOIN `user` u
	ON m.iduser = u.iduser;

CREATE OR REPLACE VIEW v_pengadaan AS
SELECT
    p.idpengadaan AS 'No',
    p.`timestamp` AS 'Tanggal Pengadaan',
    u.username AS 'Nama User',
    v.nama_vendor AS 'Nama Vendor',
    p.status AS 'Status',
    p.subtotal_nilai AS 'Subtotal',
    p.ppn AS 'PPN',
    p.total_nilai AS 'Total'
FROM pengadaan p
JOIN `user` u
    ON p.user_iduser = u.iduser
JOIN vendor v
    ON p.vendor_idvendor = v.idvendor;

CREATE OR REPLACE VIEW v_detail_pengadaan AS
SELECT
    dp.iddetail_pengadaan AS 'No Detail',
    dp.idpengadaan AS 'No Pengadaan',
    dp.idbarang AS 'No Barang',
    b.nama AS 'Nama Barang',
    s.nama_satuan AS 'Satuan',
    dp.harga_satuan AS 'Harga Satuan',
    dp.jumlah AS 'Jumlah',
    dp.sub_total AS 'Subtotal'
FROM detail_pengadaan dp
JOIN barang b
    ON dp.idbarang = b.idbarang
JOIN satuan s
    ON b.idsatuan = s.idsatuan;

CREATE OR REPLACE VIEW v_penerimaan AS
SELECT
    pn.idpenerimaan AS 'No',
    pn.created_at AS 'Tanggal Penerimaan',
    pn.idpengadaan AS 'No Pengadaan',
    v.nama_vendor AS 'Nama Vendor',
    u.username AS 'Nama User',
    pn.status AS 'Status'
FROM penerimaan pn
JOIN pengadaan p
    ON pn.idpengadaan = p.idpengadaan
JOIN vendor v
    ON p.vendor_idvendor = v.idvendor
JOIN `user` u
    ON pn.iduser = u.iduser;

CREATE OR REPLACE VIEW v_detail_penerimaan AS
SELECT
    dp.iddetail_penerimaan AS 'No Detail',
    dp.idpenerimaan AS 'No Penerimaan',
    pn.idpengadaan AS 'No Pengadaan',
    dp.barang_idbarang AS 'No Barang',
    b.nama AS 'Nama Barang',
    s.nama_satuan AS 'Satuan',
    dp.jumlah_terima AS 'Jumlah Terima',
    dp.harga_satuan_terima AS 'Harga Satuan Terima',
    dp.sub_total_terima AS 'Subtotal Terima'
FROM detail_penerimaan dp
JOIN penerimaan pn
    ON dp.idpenerimaan = pn.idpenerimaan
JOIN barang b
    ON dp.barang_idbarang = b.idbarang
JOIN satuan s
    ON b.idsatuan = s.idsatuan;

CREATE OR REPLACE VIEW v_penjualan AS
SELECT
    pj.idpenjualan AS 'No',
    pj.created_at AS 'Tanggal Penjualan',
    u.username AS 'Nama User',
    m.persen AS 'Margin (%)',
    pj.subtotal_nilai AS 'Subtotal',
    pj.ppn AS 'PPN',
    pj.total_nilai AS 'Total'
FROM penjualan pj
JOIN `user` u
    ON pj.iduser = u.iduser
JOIN margin_penjualan m
    ON pj.idmargin_penjualan = m.idmargin_penjualan;

CREATE OR REPLACE VIEW v_detail_penjualan AS
SELECT
    dp.iddetail_penjualan AS 'No Detail',
    dp.penjualan_idpenjualan AS 'No Penjualan',
    dp.idbarang AS 'No Barang',
    b.nama AS 'Nama Barang',
    s.nama_satuan AS 'Satuan',
    dp.harga_satuan AS 'Harga Satuan',
    dp.jumlah AS 'Jumlah',
    dp.subtotal AS 'Subtotal'
FROM detail_penjualan dp
JOIN barang b
    ON dp.idbarang = b.idbarang
JOIN satuan s
    ON b.idsatuan = s.idsatuan;

CREATE OR REPLACE VIEW v_retur AS
SELECT
    r.idretur AS 'No',
    r.created_at AS 'Tanggal Retur',
    r.idpenerimaan AS 'No Penerimaan',
    p.idpengadaan AS 'No Pengadaan',
    v.nama_vendor AS 'Nama Vendor',
    u.username AS 'Nama User'
FROM `retur` r
JOIN penerimaan pn
    ON r.idpenerimaan = pn.idpenerimaan
JOIN pengadaan p
    ON pn.idpengadaan = p.idpengadaan
JOIN vendor v
    ON p.vendor_idvendor = v.idvendor
JOIN `user` u
    ON r.iduser = u.iduser;

CREATE OR REPLACE VIEW v_kartu_stok AS
SELECT
    ks.idkartu_stok AS 'No',
    ks.created_at AS 'Tanggal',
    b.nama AS 'Nama Barang',
    s.nama_satuan AS 'Satuan',
    CASE
        WHEN ks.jenis_transaksi = 'T' THEN 'Penerimaan'
        WHEN ks.jenis_transaksi = 'J' THEN 'Penjualan'
        WHEN ks.jenis_transaksi = 'R' THEN 'Retur'
    END AS 'Jenis Transaksi',
    ks.idtransaksi AS 'No Transaksi',
    ks.masuk AS 'Stok Masuk',
    ks.keluar AS 'Stok Keluar',
    ks.stock AS 'Saldo Stok'
FROM kartu_stok ks
JOIN barang b
    ON ks.idbarang = b.idbarang
JOIN satuan s
    ON b.idsatuan = s.idsatuan;

CREATE OR REPLACE VIEW v_detail_retur AS
SELECT
    dr.iddetail_retur AS 'No Detail',
    dr.idretur AS 'No Retur',
    r.idpenerimaan AS 'No Penerimaan',
    pn.idpengadaan AS 'No Pengadaan',
    dr.iddetail_penerimaan AS 'No Detail Penerimaan',
    dp.barang_idbarang AS 'No Barang',
    b.nama AS 'Nama Barang',
    s.nama_satuan AS 'Satuan',
    dr.jumlah AS 'Jumlah Retur',
    dr.alasan AS 'Alasan'
FROM detail_retur dr
JOIN retur r
    ON dr.idretur = r.idretur
JOIN detail_penerimaan dp
    ON dr.iddetail_penerimaan = dp.iddetail_penerimaan
JOIN penerimaan pn
    ON r.idpenerimaan = pn.idpenerimaan
JOIN barang b
    ON dp.barang_idbarang = b.idbarang
JOIN satuan s
    ON b.idsatuan = s.idsatuan;


-- ==========
-- Function
-- ==========
DELIMITER $$
CREATE FUNCTION fn_hitung_subtotal(
    p_harga INT,
    p_jumlah INT
)
RETURNS INT
DETERMINISTIC
BEGIN
    DECLARE hasil INT;

    -- hitung harga satuan dikali jumlah barang
    SET hasil = p_harga * p_jumlah;

    -- mengembalikan hasil subtotal
    RETURN hasil;
END$$
DELIMITER ;

DELIMITER $$
CREATE FUNCTION fn_harga_jual(
    p_harga INT,
    p_margin DOUBLE
)
RETURNS INT
DETERMINISTIC
BEGIN
    DECLARE hasil INT;

    -- harga jual = harga master + persentase margin
    SET hasil = ROUND(p_harga + (p_harga * p_margin / 100));

    -- mengembalikan harga jual per pasang
    RETURN hasil;
END$$
DELIMITER ;

DELIMITER $$
CREATE FUNCTION fn_hitung_ppn(
    p_subtotal INT
)
RETURNS INT
DETERMINISTIC
BEGIN
    DECLARE hasil INT;

    -- PPN 11% dibulatkan ke rupiah terdekat
    SET hasil = ROUND(p_subtotal * 11 / 100);

    -- mengembalikan nominal pajak (bukan persen)
    RETURN hasil;
END$$
DELIMITER ;

DELIMITER $$
CREATE FUNCTION fn_sisa_retur(
    p_iddetail_penerimaan BIGINT
)
RETURNS INT
READS SQL DATA
BEGIN
    DECLARE v_diterima INT;
    DECLARE v_diretur INT;
    DECLARE v_sisa INT;

    -- Mengambil jumlah barang yang diterima.
    SELECT COALESCE(MAX(jumlah_terima), 0)
    INTO v_diterima
    FROM detail_penerimaan
    WHERE iddetail_penerimaan = p_iddetail_penerimaan;

    -- Menghitung total barang yang sudah diretur.
    SELECT COALESCE(SUM(jumlah), 0)
    INTO v_diretur
    FROM detail_retur
    WHERE iddetail_penerimaan = p_iddetail_penerimaan;

    -- Menghitung sisa barang yang masih boleh diretur.
    SET v_sisa = v_diterima - v_diretur;

    -- Memastikan hasil perhitungan tidak negatif.
    IF v_sisa < 0 THEN
        SET v_sisa = 0;
    END IF;

    RETURN v_sisa;
END$$
DELIMITER ;


-- =================
-- Store Procedure
-- =================
-- Bagian Pengadaan
DELIMITER $$
CREATE PROCEDURE sp_pengadaan_awal(
    IN p_iduser INT,
    IN p_idvendor INT,
    OUT p_idpengadaan BIGINT
)
BEGIN
    DECLARE v_user INT;
    DECLARE v_vendor INT;

    -- Menetapkan nilai awal keluaran apabila proses gagal.
    SET p_idpengadaan = NULL;

    -- Memastikan petugas tersedia pada tabel user.
    SELECT COUNT(*) INTO v_user
    FROM `user`
    WHERE iduser = p_iduser;

    -- Memastikan vendor tersedia dan berstatus aktif.
    SELECT COUNT(*) INTO v_vendor
    FROM vendor
    WHERE idvendor = p_idvendor AND status = 'A';

    -- Membuat pengadaan hanya jika petugas terdaftar dan vendor aktif.
    IF v_user > 0 AND v_vendor > 0 THEN
        -- Membuat header pengadaan dengan vendor tetap dan total awal nol.
        INSERT INTO pengadaan (
            `timestamp`, user_iduser, status, vendor_idvendor,
            subtotal_nilai, ppn, total_nilai
        ) VALUES (
            NOW(), p_iduser, 'P', p_idvendor,
            0, 0, 0
        );

        -- Mengembalikan ID yang dibuat secara otomatis.
        SET p_idpengadaan = LAST_INSERT_ID();
    END IF;
END$$
DELIMITER ;

DELIMITER $$
CREATE PROCEDURE sp_tambah_detail_pengadaan(
    IN p_idpengadaan BIGINT,
    IN p_idbarang INT,
    IN p_jumlah INT,
    OUT p_iddetail BIGINT
)
BEGIN
    DECLARE v_harga INT;
    DECLARE v_pengadaan INT;
    DECLARE v_penerimaan INT;
    DECLARE v_total BIGINT;
    DECLARE v_tambah BIGINT;

    -- Menetapkan nilai awal keluaran apabila proses gagal.
    SET p_iddetail = NULL;

    -- Mengambil harga dari master barang yang masih aktif.
    SELECT MAX(harga) INTO v_harga
    FROM barang
    WHERE idbarang = p_idbarang AND status = 1;

    -- Memeriksa keberadaan dan status pengadaan.
    SELECT COUNT(*) INTO v_pengadaan
    FROM pengadaan
    WHERE idpengadaan = p_idpengadaan AND status = 'P';

    -- Memastikan pengadaan belum memiliki penerimaan.
    SELECT COUNT(*) INTO v_penerimaan
    FROM penerimaan
    WHERE idpengadaan = p_idpengadaan;

    -- Menghitung subtotal seluruh detail pengadaan.
    SELECT COALESCE(SUM(sub_total), 0) INTO v_total
    FROM detail_pengadaan WHERE idpengadaan = p_idpengadaan;

    -- Menghitung tambahan nilai transaksi untuk validasi batas nilai.
    SET v_tambah = v_harga * p_jumlah;

    -- Melanjutkan proses hanya jika pengadaan memenuhi aturan dan belum diterima.
    IF v_harga IS NOT NULL AND v_harga >= 0
       AND p_jumlah > 0 AND v_pengadaan > 0
       AND v_penerimaan = 0
       AND NOT EXISTS (
           SELECT 1 FROM detail_pengadaan
           WHERE idpengadaan = p_idpengadaan AND idbarang = p_idbarang
       )
       AND v_tambah <= 2147483647
       AND v_total + v_tambah + ROUND((v_total + v_tambah) * 11 / 100) <= 2147483647 THEN

        -- Menyimpan detail barang pengadaan beserta subtotalnya.
        INSERT INTO detail_pengadaan (
            harga_satuan, jumlah, sub_total, idbarang, idpengadaan
        ) VALUES (
            v_harga, p_jumlah,
            fn_hitung_subtotal(v_harga, p_jumlah),
            p_idbarang, p_idpengadaan
        );

        -- Mengembalikan ID yang dibuat secara otomatis.
        SET p_iddetail = LAST_INSERT_ID();

        -- Menghitung subtotal seluruh detail pengadaan.
        SELECT COALESCE(SUM(sub_total), 0) INTO v_total
        FROM detail_pengadaan WHERE idpengadaan = p_idpengadaan;

        -- Memperbarui subtotal, PPN, dan total pada header pengadaan.
        UPDATE pengadaan
        SET subtotal_nilai = v_total,
            ppn = fn_hitung_ppn(v_total),
            total_nilai = v_total + fn_hitung_ppn(v_total)
        WHERE idpengadaan = p_idpengadaan;
    END IF;
END$$
DELIMITER ;

DELIMITER $$
CREATE PROCEDURE sp_ubah_detail_pengadaan(
    IN p_iddetail BIGINT,
    IN p_jumlah_baru INT,
    OUT p_berhasil INT
)
BEGIN
    DECLARE v_idpengadaan BIGINT;
    DECLARE v_harga INT;
    DECLARE v_ada INT;
    DECLARE v_terima INT;
    DECLARE v_total BIGINT;
    DECLARE v_baru BIGINT;

    -- Menetapkan nilai awal keluaran apabila proses gagal.
    SET p_berhasil = 0;
    -- Mengambil ID pengadaan serta harga pada detail yang akan diubah.
    SELECT MAX(idpengadaan), MAX(harga_satuan)
    INTO v_idpengadaan, v_harga
    FROM detail_pengadaan WHERE iddetail_pengadaan = p_iddetail;

    -- Memastikan data yang akan dihapus atau diperbarui tersedia.
    SELECT COUNT(*) INTO v_ada FROM pengadaan
    WHERE idpengadaan = v_idpengadaan AND status = 'P';
    -- Memastikan pengadaan belum memiliki penerimaan.
    SELECT COUNT(*) INTO v_terima FROM penerimaan
    WHERE idpengadaan = v_idpengadaan;

    -- Menghitung subtotal seluruh detail pengadaan.
    SELECT COALESCE(SUM(sub_total),0) INTO v_total
    FROM detail_pengadaan WHERE idpengadaan = v_idpengadaan
      AND iddetail_pengadaan <> p_iddetail;
    -- Menghitung subtotal baru agar tidak melebihi kapasitas kolom.
    SET v_baru = v_harga * p_jumlah_baru;

    -- Melanjutkan proses hanya jika pengadaan memenuhi aturan dan belum diterima.
    IF v_idpengadaan IS NOT NULL AND v_ada > 0
       AND v_terima = 0 AND p_jumlah_baru > 0
       AND v_baru <= 2147483647
       AND v_total + v_baru + ROUND((v_total + v_baru) * 11 / 100) <= 2147483647 THEN
        -- Memperbarui jumlah pesanan dan subtotal detail.
        UPDATE detail_pengadaan
        SET jumlah = p_jumlah_baru,
            sub_total = fn_hitung_subtotal(v_harga, p_jumlah_baru)
        WHERE iddetail_pengadaan = p_iddetail;

        -- Menghitung subtotal seluruh detail pengadaan.
        SELECT COALESCE(SUM(sub_total),0) INTO v_total
        FROM detail_pengadaan WHERE idpengadaan = v_idpengadaan;
        -- Memperbarui subtotal, PPN, dan total pada header pengadaan.
        UPDATE pengadaan
        SET subtotal_nilai = v_total,
            ppn = fn_hitung_ppn(v_total),
            total_nilai = v_total + fn_hitung_ppn(v_total)
        WHERE idpengadaan = v_idpengadaan;
        -- Menandakan bahwa proses berhasil.
        SET p_berhasil = 1;
    END IF;
END$$
DELIMITER ;

DELIMITER $$
CREATE PROCEDURE sp_hapus_detail_pengadaan(
    IN p_iddetail BIGINT,
    OUT p_berhasil INT
)
BEGIN
    DECLARE v_idpengadaan BIGINT;
    DECLARE v_ada INT;
    DECLARE v_terima INT;
    DECLARE v_total BIGINT;

    -- Menetapkan nilai awal keluaran apabila proses gagal.
    SET p_berhasil = 0;
    -- Mengambil pengadaan asal detail yang akan dihapus.
    SELECT MAX(idpengadaan) INTO v_idpengadaan
    FROM detail_pengadaan WHERE iddetail_pengadaan = p_iddetail;
    -- Memastikan data yang akan dihapus atau diperbarui tersedia.
    SELECT COUNT(*) INTO v_ada FROM pengadaan
    WHERE idpengadaan = v_idpengadaan AND status = 'P';
    -- Memastikan pengadaan belum memiliki penerimaan.
    SELECT COUNT(*) INTO v_terima FROM penerimaan
    WHERE idpengadaan = v_idpengadaan;

    -- Melanjutkan proses hanya jika pengadaan memenuhi aturan dan belum diterima.
    IF v_idpengadaan IS NOT NULL AND v_ada > 0 AND v_terima = 0 THEN
        -- Menghapus detail pesanan yang belum pernah diterima.
        DELETE FROM detail_pengadaan
        WHERE iddetail_pengadaan = p_iddetail;
        -- Menghitung subtotal seluruh detail pengadaan.
        SELECT COALESCE(SUM(sub_total),0) INTO v_total
        FROM detail_pengadaan WHERE idpengadaan = v_idpengadaan;
        -- Memperbarui subtotal, PPN, dan total pada header pengadaan.
        UPDATE pengadaan
        SET subtotal_nilai = v_total,
            ppn = fn_hitung_ppn(v_total),
            total_nilai = v_total + fn_hitung_ppn(v_total)
        WHERE idpengadaan = v_idpengadaan;
        -- Menandakan bahwa proses berhasil.
        SET p_berhasil = 1;
    END IF;
END$$
DELIMITER ;

DELIMITER $$
CREATE PROCEDURE sp_hapus_pengadaan(
    IN p_idpengadaan BIGINT,
    OUT p_berhasil INT
)
BEGIN
    DECLARE v_ada INT;
    DECLARE v_terima INT;

    -- Menetapkan nilai awal keluaran apabila proses gagal.
    SET p_berhasil = 0;
    -- Memastikan data yang akan dihapus atau diperbarui tersedia.
    SELECT COUNT(*) INTO v_ada FROM pengadaan
    WHERE idpengadaan = p_idpengadaan AND status = 'P';
    -- Memastikan pengadaan belum memiliki penerimaan.
    SELECT COUNT(*) INTO v_terima FROM penerimaan
    WHERE idpengadaan = p_idpengadaan;

    -- Melanjutkan proses hanya jika pengadaan memenuhi aturan dan belum diterima.
    IF v_ada > 0 AND v_terima = 0 THEN
        -- Menghapus detail pesanan yang belum pernah diterima.
        DELETE FROM detail_pengadaan WHERE idpengadaan = p_idpengadaan;
        -- Menghapus header pengadaan setelah seluruh detail dihapus.
        DELETE FROM pengadaan WHERE idpengadaan = p_idpengadaan;
        -- Menandakan bahwa proses berhasil.
        SET p_berhasil = 1;
    END IF;
END$$
DELIMITER ;

-- Bagian Penerimaan
DELIMITER $$
CREATE PROCEDURE sp_penerimaan_awal(
    IN p_idpengadaan BIGINT,
    IN p_iduser INT,
    OUT p_idpenerimaan BIGINT
)
BEGIN
    DECLARE v_pengadaan INT;
    DECLARE v_user INT;
    DECLARE v_sisa INT;

    -- Menetapkan nilai awal keluaran apabila proses gagal.
    SET p_idpenerimaan = NULL;

    -- Memeriksa keberadaan dan status pengadaan.
    SELECT COUNT(*) INTO v_pengadaan
    FROM pengadaan
    WHERE idpengadaan = p_idpengadaan AND status = 'P';

    -- Memastikan petugas tersedia pada tabel user.
    SELECT COUNT(*) INTO v_user
    FROM `user`
    WHERE iduser = p_iduser;

    -- Menghitung apakah masih ada pesanan yang belum sepenuhnya diterima.
    SELECT COUNT(*) INTO v_sisa
    FROM detail_pengadaan dp
    WHERE dp.idpengadaan = p_idpengadaan
    AND (
        SELECT COALESCE(SUM(dp2.jumlah), 0)
        FROM detail_pengadaan dp2
        WHERE dp2.idpengadaan = dp.idpengadaan
          AND dp2.idbarang = dp.idbarang
    ) > (
        SELECT COALESCE(SUM(dt.jumlah_terima), 0)
        FROM detail_penerimaan dt
        JOIN penerimaan pn
          ON dt.idpenerimaan = pn.idpenerimaan
        WHERE pn.idpengadaan = dp.idpengadaan
          AND dt.barang_idbarang = dp.idbarang
    );

    -- Melanjutkan proses hanya jika batas penerimaan dan data terkait valid.
    IF v_pengadaan > 0
       AND v_user > 0
       AND v_sisa > 0 THEN

        -- Membuat header penerimaan untuk pengadaan yang dipilih.
        INSERT INTO penerimaan (
            created_at,
            status,
            idpengadaan,
            iduser
        ) VALUES (
            NOW(),
            'P',
            p_idpengadaan,
            p_iduser
        );

        -- Mengembalikan ID yang dibuat secara otomatis.
        SET p_idpenerimaan = LAST_INSERT_ID();

    END IF;
END$$
DELIMITER ;

DELIMITER $$
CREATE PROCEDURE sp_tambah_detail_penerimaan(
    IN p_idpenerimaan BIGINT,
    IN p_idbarang INT,
    IN p_jumlah INT,
    IN p_harga_terima INT,
    OUT p_iddetail BIGINT
)
BEGIN
    DECLARE v_idpengadaan BIGINT;
    DECLARE v_dipesan INT;
    DECLARE v_diterima INT;
    DECLARE v_status CHAR(1);
    DECLARE v_subtotal BIGINT;

    -- Menetapkan nilai awal apabila penambahan detail gagal.
    SET p_iddetail = NULL;

    -- Mengambil pengadaan dan status dari header penerimaan.
    SELECT MAX(idpengadaan), MAX(status)
    INTO v_idpengadaan, v_status
    FROM penerimaan
    WHERE idpenerimaan = p_idpenerimaan;

    -- Menghitung jumlah barang yang dipesan.
    SELECT COALESCE(SUM(jumlah), 0) INTO v_dipesan
    FROM detail_pengadaan
    WHERE idpengadaan = v_idpengadaan
      AND idbarang = p_idbarang;

    -- Menghitung total penerimaan untuk barang dalam pengadaan yang sama.
    SELECT COALESCE(SUM(d.jumlah_terima), 0) INTO v_diterima
    FROM detail_penerimaan d
    JOIN penerimaan pn ON d.idpenerimaan = pn.idpenerimaan
    WHERE pn.idpengadaan = v_idpengadaan
      AND d.barang_idbarang = p_idbarang;

    -- Menghitung subtotal untuk memastikan tidak melebihi kapasitas INT.
    SET v_subtotal = p_harga_terima * p_jumlah;

    -- Menambah detail hanya jika jumlah, harga, dan pengadaan valid.
    IF v_idpengadaan IS NOT NULL
       AND v_status = 'P'
       AND v_dipesan > 0
       AND p_jumlah > 0
       AND p_harga_terima > 0
       AND v_diterima + p_jumlah <= v_dipesan
       AND p_idpenerimaan <= 2147483647
       AND v_subtotal <= 2147483647 THEN

        -- Mencatat barang diterima; Trigger INSERT menambah Kartu Stok.
        INSERT INTO detail_penerimaan (
            idpenerimaan, barang_idbarang, jumlah_terima,
            harga_satuan_terima, sub_total_terima
        ) VALUES (
            p_idpenerimaan, p_idbarang, p_jumlah,
            p_harga_terima,
            fn_hitung_subtotal(p_harga_terima, p_jumlah)
        );

        -- Mengambil ID detail penerimaan baru.
        SET p_iddetail = LAST_INSERT_ID();

        -- Memperbarui harga master dengan harga aktual penerimaan terbaru.
        UPDATE barang
        SET harga = p_harga_terima
        WHERE idbarang = p_idbarang;
    END IF;
END$$
DELIMITER ;

DELIMITER $$
CREATE PROCEDURE sp_ubah_detail_penerimaan(
    IN p_iddetail BIGINT,
    IN p_jumlah_baru INT,
    IN p_harga_baru INT,
    OUT p_berhasil INT
)
BEGIN
    DECLARE v_jumlah_lama INT;
    DECLARE v_idpenerimaan BIGINT;
    DECLARE v_idpengadaan BIGINT;
    DECLARE v_idbarang INT;
    DECLARE v_status CHAR(1);
    DECLARE v_dipesan INT;
    DECLARE v_diterima INT;
    DECLARE v_retur INT;
    DECLARE v_stok INT;
    DECLARE v_selisih INT;
    DECLARE v_subtotal BIGINT;

    -- Menetapkan nilai awal apabila perubahan detail gagal.
    SET p_berhasil = 0;

    -- Mengambil data detail penerimaan sebelum diedit.
    SELECT MAX(jumlah_terima), MAX(idpenerimaan), MAX(barang_idbarang)
    INTO v_jumlah_lama, v_idpenerimaan, v_idbarang
    FROM detail_penerimaan
    WHERE iddetail_penerimaan = p_iddetail;

    -- Mengambil pengadaan dan status penerimaan terkait.
    SELECT MAX(idpengadaan), MAX(status)
    INTO v_idpengadaan, v_status
    FROM penerimaan
    WHERE idpenerimaan = v_idpenerimaan;

    -- Memastikan detail yang sudah diretur tidak dapat diedit.
    SELECT COUNT(*) INTO v_retur
    FROM detail_retur
    WHERE iddetail_penerimaan = p_iddetail;

    -- Menghitung total barang yang dipesan.
    SELECT COALESCE(SUM(jumlah), 0) INTO v_dipesan
    FROM detail_pengadaan
    WHERE idpengadaan = v_idpengadaan AND idbarang = v_idbarang;

    -- Menghitung seluruh barang yang sudah diterima dari pengadaan itu.
    SELECT COALESCE(SUM(d.jumlah_terima), 0) INTO v_diterima
    FROM detail_penerimaan d
    JOIN penerimaan pn ON d.idpenerimaan = pn.idpenerimaan
    WHERE pn.idpengadaan = v_idpengadaan
      AND d.barang_idbarang = v_idbarang;

    -- Mengambil stok terakhir untuk validasi pengurangan penerimaan.
    SELECT COALESCE((
        SELECT stock FROM kartu_stok
        WHERE idbarang = v_idbarang
        ORDER BY idkartu_stok DESC LIMIT 1
    ), 0) INTO v_stok;

    -- Menghitung selisih barang dan subtotal baru.
    SET v_selisih = p_jumlah_baru - v_jumlah_lama;
    SET v_subtotal = p_harga_baru * p_jumlah_baru;

    -- Memastikan stok, batas pesanan, dan aturan retur tetap terpenuhi.
    IF v_jumlah_lama IS NOT NULL
       AND v_status = 'P'
       AND v_retur = 0
       AND p_jumlah_baru > 0
       AND p_harga_baru > 0
       AND v_diterima - v_jumlah_lama + p_jumlah_baru <= v_dipesan
       AND (v_selisih >= 0 OR v_stok >= (0 - v_selisih))
       AND v_subtotal <= 2147483647 THEN

        -- Mengubah detail; Trigger UPDATE mengoreksi stok jika jumlah berubah.
        UPDATE detail_penerimaan
        SET jumlah_terima = p_jumlah_baru,
            harga_satuan_terima = p_harga_baru,
            sub_total_terima = fn_hitung_subtotal(p_harga_baru, p_jumlah_baru)
        WHERE iddetail_penerimaan = p_iddetail;

        -- Menggunakan harga dari detail penerimaan terbaru yang masih tercatat.
        UPDATE barang b
        SET b.harga = (
            SELECT d.harga_satuan_terima
            FROM detail_penerimaan d
            WHERE d.barang_idbarang = v_idbarang
            ORDER BY d.iddetail_penerimaan DESC
            LIMIT 1
        )
        WHERE b.idbarang = v_idbarang;

        -- Menandakan perubahan berhasil.
        SET p_berhasil = 1;
    END IF;
END$$
DELIMITER ;

DELIMITER $$
CREATE PROCEDURE sp_hapus_detail_penerimaan(
    IN p_iddetail BIGINT,
    OUT p_berhasil INT
)
BEGIN
    DECLARE v_idpenerimaan BIGINT;
    DECLARE v_idbarang INT;
    DECLARE v_jumlah INT;
    DECLARE v_status CHAR(1);
    DECLARE v_stok INT;
    DECLARE v_retur INT;

    -- Menetapkan nilai awal apabila penghapusan detail gagal.
    SET p_berhasil = 0;

    -- Mengambil penerimaan, barang, dan jumlah dari detail yang akan dihapus.
    SELECT MAX(idpenerimaan), MAX(barang_idbarang), MAX(jumlah_terima)
    INTO v_idpenerimaan, v_idbarang, v_jumlah
    FROM detail_penerimaan
    WHERE iddetail_penerimaan = p_iddetail;

    -- Memeriksa status penerimaan dan riwayat retur detail.
    SELECT MAX(status) INTO v_status
    FROM penerimaan WHERE idpenerimaan = v_idpenerimaan;

    SELECT COUNT(*) INTO v_retur
    FROM detail_retur WHERE iddetail_penerimaan = p_iddetail;

    -- Mengambil saldo stok terakhir barang terkait.
    SELECT COALESCE((
        SELECT stock FROM kartu_stok
        WHERE idbarang = v_idbarang
        ORDER BY idkartu_stok DESC LIMIT 1
    ), 0) INTO v_stok;

    -- Memastikan belum ada retur dan pembatalan stok masih memungkinkan.
    IF v_idpenerimaan IS NOT NULL
       AND v_status = 'P'
       AND v_retur = 0
       AND v_stok >= v_jumlah THEN

        -- Menghapus detail; Trigger DELETE membatalkan stok penerimaan.
        DELETE FROM detail_penerimaan
        WHERE iddetail_penerimaan = p_iddetail;

        -- Menetapkan harga dari penerimaan terakhir yang masih ada,
        -- atau harga pada pengadaan asal jika tidak ada lagi penerimaan.
        UPDATE barang b
        SET b.harga = COALESCE(
            (
                SELECT d.harga_satuan_terima
                FROM detail_penerimaan d
                WHERE d.barang_idbarang = v_idbarang
                ORDER BY d.iddetail_penerimaan DESC LIMIT 1
            ),
            (
                SELECT dp.harga_satuan
                FROM detail_pengadaan dp
                JOIN penerimaan pn ON dp.idpengadaan = pn.idpengadaan
                WHERE pn.idpenerimaan = v_idpenerimaan
                  AND dp.idbarang = v_idbarang
                ORDER BY dp.iddetail_pengadaan DESC LIMIT 1
            ),
            b.harga
        )
        WHERE b.idbarang = v_idbarang;

        -- Menandakan penghapusan berhasil.
        SET p_berhasil = 1;
    END IF;
END$$
DELIMITER ;

DELIMITER $$
CREATE PROCEDURE sp_hapus_penerimaan(
    IN p_idpenerimaan BIGINT,
    OUT p_berhasil INT
)
BEGIN
    DECLARE v_ada INT;
    DECLARE v_retur INT;
    DECLARE v_stok_kurang INT;

    -- Menetapkan nilai awal apabila penghapusan penerimaan gagal.
    SET p_berhasil = 0;

    -- Memastikan header penerimaan tersedia dan belum terkunci.
    SELECT COUNT(*) INTO v_ada
    FROM penerimaan
    WHERE idpenerimaan = p_idpenerimaan AND status = 'P';

    SELECT COUNT(*) INTO v_retur
    FROM retur
    WHERE idpenerimaan = p_idpenerimaan;

    -- Memastikan pembatalan seluruh barang tidak membuat stok negatif.
    SELECT COUNT(*) INTO v_stok_kurang
    FROM (
        SELECT barang_idbarang, SUM(jumlah_terima) AS total_diterima
        FROM detail_penerimaan
        WHERE idpenerimaan = p_idpenerimaan
        GROUP BY barang_idbarang
    ) AS d
    WHERE d.total_diterima > COALESCE((
        SELECT stock FROM kartu_stok
        WHERE idbarang = d.barang_idbarang
        ORDER BY idkartu_stok DESC LIMIT 1
    ), 0);

    -- Menghapus penerimaan hanya apabila tidak memiliki retur dan stok aman.
    IF v_ada > 0 AND v_retur = 0 AND v_stok_kurang = 0 THEN

        -- Menentukan harga baru tiap barang yang terlibat dalam penerimaan.
        -- Penerimaan yang akan dihapus dikecualikan dari perhitungan.
        UPDATE barang b
        JOIN (
            SELECT DISTINCT barang_idbarang AS idbarang
            FROM detail_penerimaan
            WHERE idpenerimaan = p_idpenerimaan
        ) AS terdampak ON terdampak.idbarang = b.idbarang
        SET b.harga = COALESCE(
            (
                SELECT d.harga_satuan_terima
                FROM detail_penerimaan d
                WHERE d.barang_idbarang = b.idbarang
                  AND d.idpenerimaan <> p_idpenerimaan
                ORDER BY d.iddetail_penerimaan DESC LIMIT 1
            ),
            (
                SELECT dp.harga_satuan
                FROM detail_pengadaan dp
                JOIN penerimaan pn ON dp.idpengadaan = pn.idpengadaan
                WHERE pn.idpenerimaan = p_idpenerimaan
                  AND dp.idbarang = b.idbarang
                ORDER BY dp.iddetail_pengadaan DESC LIMIT 1
            ),
            b.harga
        );

        -- Menghapus seluruh detail; Trigger DELETE membatalkan stok masuk.
        DELETE FROM detail_penerimaan
        WHERE idpenerimaan = p_idpenerimaan;

        -- Menghapus header penerimaan setelah semua detail terhapus.
        DELETE FROM penerimaan
        WHERE idpenerimaan = p_idpenerimaan;

        -- Menandakan penghapusan berhasil.
        SET p_berhasil = 1;
    END IF;
END$$
DELIMITER ;

-- Bagian Penjualan
DELIMITER $$
CREATE PROCEDURE sp_penjualan_awal(
    IN p_iduser INT,
    OUT p_idpenjualan INT
)
BEGIN
    DECLARE v_jumlah INT;
    DECLARE v_user INT;
    DECLARE v_idmargin INT;

    -- Menetapkan nilai awal keluaran apabila proses gagal.
    SET p_idpenjualan = NULL;

    -- Memeriksa jumlah margin penjualan yang aktif.
    SELECT COUNT(*) INTO v_jumlah
    FROM margin_penjualan WHERE status = 1;

    -- Memastikan petugas tersedia pada tabel user.
    SELECT COUNT(*) INTO v_user
    FROM `user` WHERE iduser = p_iduser;

    -- Memastikan hanya ada satu margin aktif dan petugas terdaftar.
    IF v_jumlah = 1 AND v_user > 0 THEN
        -- Mengambil ID margin yang sedang aktif.
        SELECT MAX(idmargin_penjualan) INTO v_idmargin
        FROM margin_penjualan WHERE status = 1;

        -- Membuat header penjualan dengan margin saat transaksi dibuat.
        INSERT INTO penjualan (
            created_at, subtotal_nilai, ppn, total_nilai,
            iduser, idmargin_penjualan
        ) VALUES (
            NOW(), 0, 0, 0, p_iduser, v_idmargin
        );

        -- Mengembalikan ID yang dibuat secara otomatis.
        SET p_idpenjualan = LAST_INSERT_ID();
    END IF;
END$$
DELIMITER ;

DELIMITER $$
CREATE PROCEDURE sp_tambah_detail_penjualan(
    IN p_idpenjualan INT,
    IN p_idbarang INT,
    IN p_jumlah INT,
    OUT p_iddetail BIGINT
)
BEGIN
    DECLARE v_harga INT;
    DECLARE v_margin DOUBLE;
    DECLARE v_harga_jual INT;
    DECLARE v_stok INT;
    DECLARE v_total BIGINT;
    DECLARE v_tambah BIGINT;

    -- Menetapkan nilai awal keluaran apabila proses gagal.
    SET p_iddetail = NULL;

    -- Mengambil harga dari master barang yang masih aktif.
    SELECT MAX(harga) INTO v_harga
    FROM barang
    WHERE idbarang = p_idbarang
      AND status = 1;

    -- Mengambil persentase margin yang tersimpan pada header penjualan.
    SELECT MAX(m.persen) INTO v_margin
    FROM penjualan p
    JOIN margin_penjualan m
      ON p.idmargin_penjualan = m.idmargin_penjualan
    WHERE p.idpenjualan = p_idpenjualan;

    -- Mengambil saldo terakhir Kartu Stok untuk barang terkait.
    SELECT COALESCE((
        SELECT stock
        FROM kartu_stok
        WHERE idbarang = p_idbarang
        ORDER BY idkartu_stok DESC
        LIMIT 1
    ), 0) INTO v_stok;

    -- Memastikan barang aktif, margin tersedia, dan stok mencukupi.
    IF v_harga IS NOT NULL
       AND v_harga >= 0
       AND v_margin IS NOT NULL
       AND p_jumlah > 0
       AND v_stok >= p_jumlah THEN

        -- Menghitung harga jual dengan Function berdasarkan margin transaksi.
        SET v_harga_jual = fn_harga_jual(
            v_harga, v_margin
        );

        -- Menghitung subtotal seluruh detail penjualan.
        SELECT COALESCE(SUM(subtotal), 0) INTO v_total
        FROM detail_penjualan WHERE penjualan_idpenjualan = p_idpenjualan;

        -- Menghitung tambahan nilai transaksi untuk validasi batas nilai.
        SET v_tambah = v_harga_jual * p_jumlah;

        -- Memastikan nilai transaksi aman dan barang belum dicatat dua kali.
        IF v_tambah <= 2147483647
           AND v_total + v_tambah + ROUND((v_total + v_tambah) * 11 / 100) <= 2147483647
           AND NOT EXISTS (
              SELECT 1 FROM detail_penjualan
              WHERE penjualan_idpenjualan = p_idpenjualan AND idbarang = p_idbarang
           ) THEN

        -- Mencatat barang terjual; Trigger INSERT akan mengurangi Kartu Stok.
        INSERT INTO detail_penjualan (
            harga_satuan,
            jumlah,
            subtotal,
            penjualan_idpenjualan,
            idbarang
        ) VALUES (
            v_harga_jual,
            p_jumlah,
            fn_hitung_subtotal(v_harga_jual, p_jumlah),
            p_idpenjualan,
            p_idbarang
        );

        -- Mengembalikan ID yang dibuat secara otomatis.
        SET p_iddetail = LAST_INSERT_ID();

        -- Menghitung subtotal seluruh detail penjualan.
        SELECT COALESCE(SUM(subtotal), 0) INTO v_total
        FROM detail_penjualan WHERE penjualan_idpenjualan = p_idpenjualan;

        -- Memperbarui subtotal, PPN, dan total pada header penjualan.
        UPDATE penjualan
        SET subtotal_nilai = v_total,
            ppn = fn_hitung_ppn(v_total),
            total_nilai = v_total + fn_hitung_ppn(v_total)
        WHERE idpenjualan = p_idpenjualan;

        END IF;

    END IF;
END$$
DELIMITER ;


-- Bagian Retur
DELIMITER $$
CREATE PROCEDURE sp_retur_awal(
    IN p_idpenerimaan BIGINT,
    IN p_iduser INT,
    OUT p_idretur BIGINT
)
BEGIN
    DECLARE v_ada_penerimaan INT;
    DECLARE v_ada_user INT;
    DECLARE v_ada_detail INT;
    DECLARE v_bisa_retur INT;

    -- Menetapkan nilai awal keluaran apabila proses gagal.
    SET p_idretur = NULL;

    -- Memeriksa apakah penerimaan yang dipilih tersedia.
    SELECT COUNT(*) INTO v_ada_penerimaan
    FROM penerimaan
    WHERE idpenerimaan = p_idpenerimaan;

    -- Memastikan petugas tersedia pada tabel user.
    SELECT COUNT(*) INTO v_ada_user
    FROM `user`
    WHERE iduser = p_iduser;

    -- Memeriksa apakah penerimaan memiliki detail barang.
    SELECT COUNT(*) INTO v_ada_detail
    FROM detail_penerimaan
    WHERE idpenerimaan = p_idpenerimaan;

    -- Memeriksa apakah ada barang yang masih bisa diretur dan stoknya tersedia.
    SELECT COUNT(*) INTO v_bisa_retur
    FROM detail_penerimaan d
    WHERE d.idpenerimaan = p_idpenerimaan
      AND fn_sisa_retur(d.iddetail_penerimaan) > 0
      AND COALESCE((
          SELECT stock FROM kartu_stok
          WHERE idbarang = d.barang_idbarang
          ORDER BY idkartu_stok DESC LIMIT 1
      ), 0) > 0;

    -- Melanjutkan proses hanya jika data dan syarat retur terpenuhi.
    IF v_ada_penerimaan > 0
       AND v_ada_user > 0
       AND v_ada_detail > 0
       AND v_bisa_retur > 0 THEN

        -- Menyimpan header retur berdasarkan penerimaan yang dipilih.
        INSERT INTO retur (created_at, idpenerimaan, iduser)
        VALUES (NOW(), p_idpenerimaan, p_iduser);

        -- Mengembalikan ID yang dibuat secara otomatis.
        SET p_idretur = LAST_INSERT_ID();
    END IF;
END$$
DELIMITER ;

DELIMITER $$
CREATE PROCEDURE sp_tambah_detail_retur(
    IN p_idretur BIGINT,
    IN p_iddetail_penerimaan BIGINT,
    IN p_jumlah INT,
    IN p_alasan VARCHAR(200),
    OUT p_iddetail_retur INT
)
BEGIN
    DECLARE v_penerimaan_header BIGINT;
    DECLARE v_penerimaan_detail BIGINT;
    DECLARE v_idbarang INT;
    DECLARE v_sisa INT;
    DECLARE v_stok INT;

    -- Menetapkan nilai awal keluaran apabila proses gagal.
    SET p_iddetail_retur = NULL;

    -- Mengambil nomor penerimaan yang menjadi asal header retur.
    SELECT MAX(idpenerimaan) INTO v_penerimaan_header
    FROM retur
    WHERE idretur = p_idretur;

    -- Memastikan detail yang diretur berasal dari penerimaan yang sama.
    SELECT MAX(idpenerimaan), MAX(barang_idbarang)
    INTO v_penerimaan_detail, v_idbarang
    FROM detail_penerimaan
    WHERE iddetail_penerimaan = p_iddetail_penerimaan;

    -- Menghitung sisa barang yang masih boleh diretur.
    SET v_sisa = fn_sisa_retur(p_iddetail_penerimaan);

    -- Mengambil saldo terakhir Kartu Stok untuk barang terkait.
    SELECT COALESCE((
        SELECT stock
        FROM kartu_stok
        WHERE idbarang = v_idbarang
        ORDER BY idkartu_stok DESC
        LIMIT 1
    ), 0) INTO v_stok;

    -- Memastikan retur berasal dari penerimaan yang tepat, kuota dan stok cukup.
    IF v_penerimaan_header IS NOT NULL
       AND v_penerimaan_header = v_penerimaan_detail
       AND v_idbarang IS NOT NULL
       AND p_idretur <= 2147483647
       AND p_jumlah > 0
       AND p_jumlah <= v_sisa
       AND p_jumlah <= v_stok
       AND p_alasan IS NOT NULL
       AND CHAR_LENGTH(TRIM(p_alasan)) > 0 THEN

        -- Mencatat barang yang dikembalikan; Trigger INSERT akan mengurangi stok.
        INSERT INTO detail_retur (
            jumlah, alasan, idretur, iddetail_penerimaan
        ) VALUES (
            p_jumlah, TRIM(p_alasan), p_idretur, p_iddetail_penerimaan
        );

        -- Mengembalikan ID yang dibuat secara otomatis.
        SET p_iddetail_retur = LAST_INSERT_ID();
    END IF;
END$$
DELIMITER ;

DELIMITER $$
CREATE PROCEDURE sp_ubah_detail_retur(
    IN p_iddetail_retur INT,
    IN p_jumlah_baru INT,
    IN p_alasan_baru VARCHAR(200),
    OUT p_berhasil INT
)
BEGIN
    DECLARE v_jumlah_lama INT;
    DECLARE v_iddetail_penerimaan BIGINT;
    DECLARE v_idbarang INT;
    DECLARE v_sisa INT;
    DECLARE v_stok INT;
    DECLARE v_selisih INT;

    -- Menetapkan nilai awal keluaran apabila proses gagal.
    SET p_berhasil = 0;

    -- Mengambil jumlah retur lama dan barang yang terkait.
    SELECT MAX(dr.jumlah), MAX(dr.iddetail_penerimaan),
           MAX(dp.barang_idbarang)
    INTO v_jumlah_lama, v_iddetail_penerimaan, v_idbarang
    FROM detail_retur dr
    JOIN detail_penerimaan dp
      ON dr.iddetail_penerimaan = dp.iddetail_penerimaan
    WHERE dr.iddetail_retur = p_iddetail_retur;

    -- Menghitung selisih jumlah baru dan jumlah lama untuk koreksi stok.
    SET v_selisih = p_jumlah_baru - v_jumlah_lama;

    -- Menghitung sisa barang yang masih boleh diretur.
    SET v_sisa = fn_sisa_retur(v_iddetail_penerimaan);

    -- Mengambil saldo terakhir Kartu Stok untuk barang terkait.
    SELECT COALESCE((
        SELECT stock
        FROM kartu_stok
        WHERE idbarang = v_idbarang
        ORDER BY idkartu_stok DESC
        LIMIT 1
    ), 0) INTO v_stok;

    -- Memastikan jumlah dan alasan baru valid serta stok mencukupi.
    IF v_jumlah_lama IS NOT NULL
       AND p_jumlah_baru > 0
       AND p_jumlah_baru <= v_sisa + v_jumlah_lama
       AND v_selisih <= v_stok
       AND p_alasan_baru IS NOT NULL
       AND CHAR_LENGTH(TRIM(p_alasan_baru)) > 0 THEN

        -- Memperbarui jumlah atau alasan retur; Trigger UPDATE mengoreksi stok.
        UPDATE detail_retur
        SET jumlah = p_jumlah_baru,
            alasan = TRIM(p_alasan_baru)
        WHERE iddetail_retur = p_iddetail_retur;

        -- Menandakan bahwa proses berhasil.
        SET p_berhasil = 1;
    END IF;
END$$
DELIMITER ;

DELIMITER $$
CREATE PROCEDURE sp_hapus_detail_retur(
    IN p_iddetail_retur INT,
    OUT p_berhasil INT
)
BEGIN
    DECLARE v_ada INT;

    -- Menetapkan nilai awal keluaran apabila proses gagal.
    SET p_berhasil = 0;

    -- Memastikan data yang akan dihapus atau diperbarui tersedia.
    SELECT COUNT(*) INTO v_ada
    FROM detail_retur
    WHERE iddetail_retur = p_iddetail_retur;

    -- Melanjutkan proses hanya jika data dan syarat retur terpenuhi.
    IF v_ada > 0 THEN
        -- Menghapus detail; Trigger DELETE mengembalikan barang ke saldo stok.
        DELETE FROM detail_retur
        WHERE iddetail_retur = p_iddetail_retur;

        -- Menandakan bahwa proses berhasil.
        SET p_berhasil = 1;
    END IF;
END$$
DELIMITER ;

DELIMITER $$
CREATE PROCEDURE sp_hapus_retur(
    IN p_idretur BIGINT,
    OUT p_berhasil INT
)
BEGIN
    DECLARE v_ada INT;

    -- Menetapkan nilai awal keluaran apabila proses gagal.
    SET p_berhasil = 0;

    -- Memastikan data yang akan dihapus atau diperbarui tersedia.
    SELECT COUNT(*) INTO v_ada
    FROM retur
    WHERE idretur = p_idretur;

    -- Melanjutkan proses hanya jika data dan syarat retur terpenuhi.
    IF v_ada > 0 THEN
        -- Menghapus detail; Trigger DELETE mengembalikan barang ke saldo stok.
        DELETE FROM detail_retur
        WHERE idretur = p_idretur;

        -- Menghapus header retur setelah seluruh detail dihapus.
        DELETE FROM retur
        WHERE idretur = p_idretur;

        -- Menandakan bahwa proses berhasil.
        SET p_berhasil = 1;
    END IF;
END$$
DELIMITER ;

-- Bagian MP
DELIMITER $$
CREATE PROCEDURE sp_margin_aktif(
    IN p_idmargin INT,
    OUT p_berhasil INT
)
BEGIN
    DECLARE v_jumlah INT;

    -- Nilai awal 0 berarti proses belum berhasil.
    SET p_berhasil = 0;

    -- Memeriksa apakah margin tersedia.
    SELECT COUNT(*) INTO v_jumlah
    FROM margin_penjualan
    WHERE idmargin_penjualan = p_idmargin;

    IF v_jumlah > 0 THEN
        -- Mengaktifkan margin pilihan dan
        -- menonaktifkan margin aktif lainnya.
        UPDATE margin_penjualan
        SET status = CASE
                WHEN idmargin_penjualan = p_idmargin
                THEN 1
                ELSE 0
            END,
            updated_at = NOW()
        WHERE status = 1
           OR idmargin_penjualan = p_idmargin;

        -- Memberikan hasil berhasil.
        SET p_berhasil = 1;

    END IF;
END$$
DELIMITER ;


-- =========
-- Trigger
-- =========
-- T = Penerimaan
-- J = Penjualan
-- R = Retur
DELIMITER $$
CREATE TRIGGER trg_insert_penerimaan
AFTER INSERT ON detail_penerimaan
FOR EACH ROW
BEGIN
    DECLARE v_stok INT;

    -- Mengambil stok terakhir barang sebelum penerimaan.
    SELECT COALESCE((
        SELECT stock FROM kartu_stok
        WHERE idbarang = NEW.barang_idbarang
        ORDER BY idkartu_stok DESC LIMIT 1
    ), 0) INTO v_stok;

    -- Memasukkan pergerakan stok tanpa mengisi ID (AUTO_INCREMENT).
    INSERT INTO kartu_stok (
        jenis_transaksi, masuk, keluar, stock,
        created_at, idtransaksi, idbarang
    ) VALUES (
        'T', NEW.jumlah_terima, 0, v_stok + NEW.jumlah_terima,
        NOW(), NEW.idpenerimaan, NEW.barang_idbarang
    );
END$$
DELIMITER ;

DELIMITER $$
CREATE TRIGGER trg_update_penerimaan
AFTER UPDATE ON detail_penerimaan
FOR EACH ROW
BEGIN
    DECLARE v_stok INT;
    DECLARE v_selisih INT;

    -- Memeriksa apakah jumlah penerimaan berubah.
    IF OLD.jumlah_terima <> NEW.jumlah_terima THEN
        -- Menghitung selisih jumlah penerimaan baru dan lama.
        SET v_selisih = NEW.jumlah_terima - OLD.jumlah_terima;

        -- Mengambil saldo stok terakhir barang terkait.
        SELECT COALESCE((
            SELECT stock FROM kartu_stok
            WHERE idbarang = NEW.barang_idbarang
            ORDER BY idkartu_stok DESC LIMIT 1
        ), 0) INTO v_stok;

        IF v_selisih > 0 THEN
            -- Jika penerimaan bertambah, catat tambahan stok masuk.
            INSERT INTO kartu_stok (
                jenis_transaksi, masuk, keluar, stock,
                created_at, idtransaksi, idbarang
            ) VALUES (
                'T', v_selisih, 0, v_stok + v_selisih,
                NOW(), NEW.idpenerimaan, NEW.barang_idbarang
            );
        ELSE
            -- Jika penerimaan berkurang, catat koreksi stok keluar.
            INSERT INTO kartu_stok (
                jenis_transaksi, masuk, keluar, stock,
                created_at, idtransaksi, idbarang
            ) VALUES (
                'T', 0, 0 - v_selisih, v_stok + v_selisih,
                NOW(), NEW.idpenerimaan, NEW.barang_idbarang
            );
        END IF;
    END IF;
END$$
DELIMITER ;

DELIMITER $$
CREATE TRIGGER trg_delete_penerimaan
AFTER DELETE ON detail_penerimaan
FOR EACH ROW
BEGIN
    DECLARE v_stok INT;

    -- Mengambil saldo terakhir barang yang penerimaannya dihapus.
    SELECT COALESCE((
        SELECT stock FROM kartu_stok
        WHERE idbarang = OLD.barang_idbarang
        ORDER BY idkartu_stok DESC LIMIT 1
    ), 0) INTO v_stok;

    -- Mencatat pengurangan stok tanpa menghapus riwayat lama.
    INSERT INTO kartu_stok (
        jenis_transaksi, masuk, keluar, stock,
        created_at, idtransaksi, idbarang
    ) VALUES (
        'T', 0, OLD.jumlah_terima, v_stok - OLD.jumlah_terima,
        NOW(), OLD.idpenerimaan, OLD.barang_idbarang
    );
END$$
DELIMITER ;

DELIMITER $$
CREATE TRIGGER trg_insert_penjualan
AFTER INSERT ON detail_penjualan
FOR EACH ROW
BEGIN
    DECLARE v_stok INT;

    -- Mengambil saldo stok sebelum penjualan.
    SELECT COALESCE((
        SELECT stock FROM kartu_stok
        WHERE idbarang = NEW.idbarang
        ORDER BY idkartu_stok DESC LIMIT 1
    ), 0) INTO v_stok;

    -- Mencatat stok keluar; ID kartu stok dibuat otomatis.
    INSERT INTO kartu_stok (
        jenis_transaksi, masuk, keluar, stock,
        created_at, idtransaksi, idbarang
    ) VALUES (
        'J', 0, NEW.jumlah, v_stok - NEW.jumlah,
        NOW(), NEW.penjualan_idpenjualan, NEW.idbarang
    );
END$$
DELIMITER ;

DELIMITER $$
CREATE TRIGGER trg_insert_retur
AFTER INSERT ON detail_retur
FOR EACH ROW
BEGIN
    DECLARE v_idbarang INT;
    DECLARE v_stok INT;

    -- Menemukan ID barang dari detail penerimaan yang diretur.
    SELECT MAX(barang_idbarang) INTO v_idbarang
    FROM detail_penerimaan
    WHERE iddetail_penerimaan = NEW.iddetail_penerimaan;

    -- Mengambil saldo terakhir barang sebelum retur.
    SELECT COALESCE((
        SELECT stock
        FROM kartu_stok
        WHERE idbarang = v_idbarang
        ORDER BY idkartu_stok DESC
        LIMIT 1
    ), 0) INTO v_stok;

    -- Mencatat stok keluar sesuai jumlah barang yang dikembalikan.
    INSERT INTO kartu_stok (
        jenis_transaksi, masuk, keluar, stock,
        created_at, idtransaksi, idbarang
    ) VALUES (
        'R', 0, NEW.jumlah, v_stok - NEW.jumlah,
        NOW(), NEW.idretur, v_idbarang
    );
END$$
DELIMITER ;

DELIMITER $$
CREATE TRIGGER trg_update_retur
AFTER UPDATE ON detail_retur
FOR EACH ROW
BEGIN
    DECLARE v_idbarang INT;
    DECLARE v_stok INT;
    DECLARE v_selisih INT;

    -- Jika hanya alasan yang diubah, stok tidak perlu berubah.
    IF OLD.jumlah <> NEW.jumlah THEN
        SET v_selisih = NEW.jumlah - OLD.jumlah;

        -- Mengambil ID barang yang diretur.
        SELECT MAX(barang_idbarang) INTO v_idbarang
        FROM detail_penerimaan
        WHERE iddetail_penerimaan = NEW.iddetail_penerimaan;

        -- Mengambil stok terakhir sebelum koreksi.
        SELECT COALESCE((
            SELECT stock
            FROM kartu_stok
            WHERE idbarang = v_idbarang
            ORDER BY idkartu_stok DESC
            LIMIT 1
        ), 0) INTO v_stok;

        IF v_selisih > 0 THEN
            -- Jumlah retur bertambah: ada tambahan stok keluar.
            INSERT INTO kartu_stok (
                jenis_transaksi, masuk, keluar, stock,
                created_at, idtransaksi, idbarang
            ) VALUES (
                'R', 0, v_selisih, v_stok - v_selisih,
                NOW(), NEW.idretur, v_idbarang
            );
        ELSE
            -- Jumlah retur berkurang: stok dikembalikan.
            INSERT INTO kartu_stok (
                jenis_transaksi, masuk, keluar, stock,
                created_at, idtransaksi, idbarang
            ) VALUES (
                'R', 0 - v_selisih, 0, v_stok - v_selisih,
                NOW(), NEW.idretur, v_idbarang
            );
        END IF;
    END IF;
END$$
DELIMITER ;

DELIMITER $$
CREATE TRIGGER trg_delete_retur
AFTER DELETE ON detail_retur
FOR EACH ROW
BEGIN
    DECLARE v_idbarang INT;
    DECLARE v_stok INT;

    -- Mengambil ID barang dari detail yang sebelumnya diretur.
    SELECT MAX(barang_idbarang) INTO v_idbarang
    FROM detail_penerimaan
    WHERE iddetail_penerimaan = OLD.iddetail_penerimaan;

    -- Mengambil stok terakhir sebelum pembatalan retur.
    SELECT COALESCE((
        SELECT stock
        FROM kartu_stok
        WHERE idbarang = v_idbarang
        ORDER BY idkartu_stok DESC
        LIMIT 1
    ), 0) INTO v_stok;

    -- Mengembalikan stok sebanyak jumlah yang tadinya diretur.
    INSERT INTO kartu_stok (
        jenis_transaksi, masuk, keluar, stock,
        created_at, idtransaksi, idbarang
    ) VALUES (
        'R', OLD.jumlah, 0, v_stok + OLD.jumlah,
        NOW(), OLD.idretur, v_idbarang
    );
END$$
DELIMITER ;