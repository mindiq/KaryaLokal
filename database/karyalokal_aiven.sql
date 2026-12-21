-- =====================================================================
--  KaryaLokal — Database (disinkronkan dengan Laporan Tugas Proyek
--  Digital Bisnis, Bab 7: ERD, Class Diagram, Use Case)
--  Stack laporan : Laravel (PHP) + MySQL + Laragon
--  Target        : MySQL 8.0+ / MariaDB 10.5+ (InnoDB, utf8mb4)
--
--  A. 7 ENTITAS INTI (persis ERD laporan, nama tabel & kolom sama)
--     user_client, admin, kategori, produk, pesanan, pembayaran, ulasan
--  B. TABEL TAMBAHAN (tidak ada di ERD, dibutuhkan use case / prototype):
--     pembeli          -> use case 1 "Register/Login pembeli" & atribut
--                         buyer_id pada Class Diagram (Order, Review)
--     produk_foto      -> prototype: maks. 5 foto per produk (kolom
--                         produk.foto tetap menyimpan foto utama)
--     keranjang        -> prototype: halaman keranjang
--     banner           -> use case 11 "Mengelola konten/banner"
--     log_aktivitas_admin -> "Aktivitas terbaru" pada dashboard admin
--
--  Catatan Laravel: kunci utama memakai nama dari ERD (id_client, id_produk,
--  dst.), jadi di Model tambahkan  protected $primaryKey = 'id_produk';
--  Kolom created_at/updated_at kompatibel dengan timestamps Laravel.
--  Seluruh data seed = data contoh dari prototype Figma.
-- =====================================================================

DROP DATABASE IF EXISTS karyalokal;
CREATE DATABASE karyalokal CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE karyalokal;

SET FOREIGN_KEY_CHECKS = 0;

-- ---------------------------------------------------------------------
-- A1. ADMIN  (id_admin, username, password)
--     Use case: login admin; tidak ada pendaftaran admin publik.
-- ---------------------------------------------------------------------
CREATE TABLE admin (
  id_admin   BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  username   VARCHAR(50)  NOT NULL,
  password   VARCHAR(255) NOT NULL,
  nama       VARCHAR(100) NULL,                      -- tampilan "Dewi · Administrator"
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id_admin),
  UNIQUE KEY uq_admin_username (username)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- A2. USER_CLIENT = klien / penjual
--     ERD: id_client, nama_pemilik, nama_toko, email, password,
--          status_akun, no_hp
--     Kolom setelah "no_hp" = tambahan untuk halaman profil toko (Figma).
-- ---------------------------------------------------------------------
CREATE TABLE user_client (
  id_client        BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  nama_pemilik     VARCHAR(120) NOT NULL,
  nama_toko        VARCHAR(120) NOT NULL,
  email            VARCHAR(150) NOT NULL,
  password         VARCHAR(255) NOT NULL,
  status_akun      ENUM('Menunggu Verifikasi','Aktif','Nonaktif')
                   NOT NULL DEFAULT 'Menunggu Verifikasi',
  no_hp            VARCHAR(20)  NOT NULL,             -- WhatsApp / telepon
  -- tambahan profil toko
  kode_toko        VARCHAR(12)  NULL,                 -- contoh EFF-008
  deskripsi_usaha  TEXT NULL,
  alamat_usaha     VARCHAR(255) NULL,
  kota             VARCHAR(80)  NULL,
  provinsi         VARCHAR(80)  NULL,
  logo_toko        MEDIUMTEXT NULL,
  tahun_berdiri    SMALLINT UNSIGNED NULL,
  hari_operasional VARCHAR(60)  NULL,
  jam_buka         TIME NULL,
  jam_tutup        TIME NULL,
  alasan_nonaktif  VARCHAR(500) NULL,
  diverifikasi_oleh BIGINT UNSIGNED NULL,             -- admin yang memverifikasi akun
  waktu_verifikasi DATETIME NULL,
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id_client),
  UNIQUE KEY uq_client_email (email),
  UNIQUE KEY uq_client_kode (kode_toko),
  KEY ix_client_status (status_akun),
  CONSTRAINT fk_client_admin FOREIGN KEY (diverifikasi_oleh) REFERENCES admin(id_admin)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- B1. PEMBELI (tambahan) — pengunjung yang mendaftar untuk berbelanja
-- ---------------------------------------------------------------------
CREATE TABLE pembeli (
  id_pembeli   BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  nama_pembeli VARCHAR(120) NOT NULL,
  email        VARCHAR(150) NOT NULL,
  password     VARCHAR(255) NOT NULL,
  no_hp        VARCHAR(20)  NOT NULL,
  foto_pembeli MEDIUMTEXT NULL,
  created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id_pembeli),
  UNIQUE KEY uq_pembeli_email (email)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- A3. KATEGORI  (id_kategori, nama_kategori, deskripsi)
--     Kategori yang masih dipakai produk tidak bisa dihapus (RESTRICT).
-- ---------------------------------------------------------------------
CREATE TABLE kategori (
  id_kategori   BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  nama_kategori VARCHAR(80)  NOT NULL,
  deskripsi     VARCHAR(255) NOT NULL,
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id_kategori),
  UNIQUE KEY uq_kategori_nama (nama_kategori)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- A4. PRODUK
--     ERD: id_produk, client_id, category_id, nama_produk, deskripsi,
--          stok, status_produk, harga, foto
--     Relasi ERD: diunggah user_client (1:N), dikelompokkan kategori (1:N),
--                 DIVERIFIKASI admin (1:N) -> kolom verified_by
--     status_produk: Aktif / Disembunyikan
-- ---------------------------------------------------------------------
CREATE TABLE produk (
  id_produk     BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  client_id     BIGINT UNSIGNED NOT NULL,
  category_id   BIGINT UNSIGNED NOT NULL,
  nama_produk   VARCHAR(150) NOT NULL,
  deskripsi     TEXT NOT NULL,
  stok          INT UNSIGNED NOT NULL DEFAULT 0,
  status_produk ENUM('Aktif','Disembunyikan') NOT NULL DEFAULT 'Aktif',
  harga         DECIMAL(12,0) NOT NULL,
  foto          MEDIUMTEXT NULL,                      -- foto utama
  -- tambahan alur verifikasi (activity & sequence diagram)
  verified_by   BIGINT UNSIGNED NULL,                 -- admin pemverifikasi (relasi "memverifikasi")
  catatan_admin VARCHAR(500) NULL,                    -- catatan perbaikan saat ditolak
  diajukan_pada DATETIME NULL,
  disetujui_pada DATETIME NULL,
  unggulan      TINYINT(1) NOT NULL DEFAULT 0,        -- "Pilihan minggu ini"
  deleted_at    DATETIME NULL,                        -- hapus lunak (riwayat pesanan aman)
  alasan_hapus  VARCHAR(500) NULL,
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id_produk),
  KEY ix_produk_client   (client_id, status_produk),
  KEY ix_produk_kategori (category_id, status_produk),
  KEY ix_produk_status   (status_produk, diajukan_pada),
  FULLTEXT KEY ft_produk_cari (nama_produk, deskripsi),
  CONSTRAINT fk_produk_client   FOREIGN KEY (client_id)   REFERENCES user_client(id_client),
  CONSTRAINT fk_produk_kategori FOREIGN KEY (category_id) REFERENCES kategori(id_kategori) ON DELETE RESTRICT,
  CONSTRAINT fk_produk_admin    FOREIGN KEY (verified_by) REFERENCES admin(id_admin),
  CONSTRAINT ck_produk_harga CHECK (harga >= 1000),
  CONSTRAINT ck_produk_sembunyi CHECK (status_produk <> 'Disembunyikan' OR catatan_admin IS NOT NULL)
) ENGINE=InnoDB;

-- B2. Foto produk tambahan (maks. 5, tepat 1 utama)
CREATE TABLE produk_foto (
  id_foto    BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  produk_id  BIGINT UNSIGNED NOT NULL,
  file_foto  MEDIUMTEXT NOT NULL,
  is_utama   TINYINT(1) NOT NULL DEFAULT 0,
  urutan     TINYINT UNSIGNED NOT NULL DEFAULT 0,
  penanda_utama TINYINT AS (IF(is_utama = 1, 1, NULL)) STORED,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_foto),
  UNIQUE KEY uq_satu_utama (produk_id, penanda_utama),
  CONSTRAINT fk_foto_produk FOREIGN KEY (produk_id) REFERENCES produk(id_produk) ON DELETE CASCADE
) ENGINE=InnoDB;

-- B3. Keranjang (prototype layar Keranjang)
CREATE TABLE keranjang (
  id_keranjang BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  pembeli_id   BIGINT UNSIGNED NOT NULL,
  produk_id    BIGINT UNSIGNED NOT NULL,
  jumlah       INT UNSIGNED NOT NULL DEFAULT 1,
  dipilih      TINYINT(1) NOT NULL DEFAULT 0,         -- dipilih untuk checkout
  created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_keranjang),
  UNIQUE KEY uq_keranjang (pembeli_id, produk_id),
  CONSTRAINT fk_ker_pembeli FOREIGN KEY (pembeli_id) REFERENCES pembeli(id_pembeli) ON DELETE CASCADE,
  CONSTRAINT fk_ker_produk  FOREIGN KEY (produk_id)  REFERENCES produk(id_produk),
  CONSTRAINT ck_ker_jumlah CHECK (jumlah >= 1)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- A5. PESANAN
--     ERD: id_pesanan, product_id, tgl_pesanan, nama_pembeli, jumlah,
--          total_harga, status_pesanan
--     Class Diagram: + buyer_id  -> kolom pembeli_id
--     Relasi: N:1 produk, 1:1 pembayaran, 1:1 ulasan.
--     Satu pesanan = satu produk (sesuai ERD & checkout Figma).
--     Kolom penerima/alamat/ongkir = snapshot dari form checkout Figma.
-- ---------------------------------------------------------------------
CREATE TABLE pesanan (
  id_pesanan     BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  kode_pesanan   VARCHAR(20) NOT NULL,                -- KL-YYMMDD-NNN (dibuat aplikasi)
  pembeli_id     BIGINT UNSIGNED NOT NULL,
  product_id     BIGINT UNSIGNED NOT NULL,
  tgl_pesanan    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  nama_pembeli   VARCHAR(120) NOT NULL,
  jumlah         INT UNSIGNED NOT NULL,
  total_harga    DECIMAL(12,0) NOT NULL,              -- harga_satuan x jumlah + ongkir
  status_pesanan ENUM('Menunggu Pembayaran','Diproses','Selesai')
                 NOT NULL DEFAULT 'Menunggu Pembayaran',
  -- tambahan checkout
  harga_satuan   DECIMAL(12,0) NOT NULL,              -- snapshot harga saat pesan
  nama_produk    VARCHAR(150) NOT NULL,               -- snapshot nama saat pesan
  ongkir         DECIMAL(12,0) NOT NULL DEFAULT 0,
  metode_kirim   VARCHAR(100) NOT NULL DEFAULT 'Kurir lokal Bandung',
  nama_penerima  VARCHAR(120) NOT NULL,
  no_hp_penerima VARCHAR(20)  NOT NULL,
  alamat         VARCHAR(300) NOT NULL,
  kota_kecamatan VARCHAR(120) NOT NULL,
  kode_pos       VARCHAR(10)  NOT NULL,
  catatan_hadiah VARCHAR(250) NULL,
  batas_bayar    DATETIME NULL,
  waktu_diterima DATETIME NULL,
  created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id_pesanan),
  UNIQUE KEY uq_pesanan_kode (kode_pesanan),
  KEY ix_pesanan_pembeli (pembeli_id, tgl_pesanan),
  KEY ix_pesanan_produk  (product_id),
  KEY ix_pesanan_status  (status_pesanan, tgl_pesanan),
  CONSTRAINT fk_pesanan_pembeli FOREIGN KEY (pembeli_id) REFERENCES pembeli(id_pembeli),
  CONSTRAINT fk_pesanan_produk  FOREIGN KEY (product_id) REFERENCES produk(id_produk),
  CONSTRAINT ck_pesanan_jumlah CHECK (jumlah >= 1),
  CONSTRAINT ck_pesanan_total  CHECK (total_harga = harga_satuan * jumlah + ongkir)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- A6. PEMBAYARAN
--     ERD: id_pembayaran, order_id, metode_bayar, bukti_transfer,
--          status_bayar, waktu_bayar        (1:1 dengan pesanan)
--     Bukti ditolak -> pembeli unggah ulang pada baris yang sama.
--     Verifikasi hanya oleh admin (use case 10).
-- ---------------------------------------------------------------------
CREATE TABLE pembayaran (
  id_pembayaran  BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  order_id       BIGINT UNSIGNED NOT NULL,
  metode_bayar   ENUM('Transfer Bank','QRIS','Midtrans') NOT NULL,
  bukti_transfer VARCHAR(500) NULL,                   -- JPG/PNG/PDF maks. 5 MB
  status_bayar   ENUM('Belum Dibayar','Menunggu Verifikasi','Terverifikasi','Bukti Ditolak')
                 NOT NULL DEFAULT 'Belum Dibayar',
  waktu_bayar    DATETIME NULL,                       -- waktu bukti diunggah
  -- tambahan verifikasi admin
  verified_by    BIGINT UNSIGNED NULL,
  waktu_verifikasi DATETIME NULL,
  nominal_bukti  DECIMAL(12,0) NULL,
  cek_nominal    TINYINT(1) NULL,
  cek_referensi  TINYINT(1) NULL,
  cek_terbaca    TINYINT(1) NULL,
  alasan_tolak   VARCHAR(500) NULL,
  midtrans_order_id VARCHAR(64) NULL,
  snap_token VARCHAR(100) NULL,
  jenis_pembayaran VARCHAR(40) NULL,
  created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id_pembayaran),
  UNIQUE KEY uq_pembayaran_order (order_id),           -- 1:1
  KEY ix_pembayaran_status (status_bayar),
  UNIQUE KEY uq_pembayaran_midtrans (midtrans_order_id),
  CONSTRAINT fk_pembayaran_pesanan FOREIGN KEY (order_id)    REFERENCES pesanan(id_pesanan) ON DELETE CASCADE,
  CONSTRAINT fk_pembayaran_admin   FOREIGN KEY (verified_by) REFERENCES admin(id_admin),
  CONSTRAINT ck_bayar_tolak CHECK (status_bayar <> 'Bukti Ditolak' OR alasan_tolak IS NOT NULL),
  CONSTRAINT ck_bayar_bukti CHECK (
    status_bayar IN ('Belum Dibayar','Bukti Ditolak')
    OR bukti_transfer IS NOT NULL OR metode_bayar = 'Midtrans')
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- A7. ULASAN
--     ERD: id_ulasan, order_id, product_id, nama_pembeli, rating, komentar
--     Relasi: 1:1 pesanan (satu ulasan per pesanan), N:1 produk.
--     Hanya untuk pesanan Selesai (trigger).
-- ---------------------------------------------------------------------
CREATE TABLE ulasan (
  id_ulasan    BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  order_id     BIGINT UNSIGNED NOT NULL,
  product_id   BIGINT UNSIGNED NOT NULL,
  pembeli_id   BIGINT UNSIGNED NOT NULL,              -- buyer_id pada Class Diagram
  nama_pembeli VARCHAR(120) NOT NULL,
  rating       TINYINT UNSIGNED NOT NULL,
  komentar     VARCHAR(500) NOT NULL,
  created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id_ulasan),
  UNIQUE KEY uq_ulasan_order (order_id),               -- 1:1
  KEY ix_ulasan_produk (product_id, created_at),
  CONSTRAINT fk_ulasan_pesanan FOREIGN KEY (order_id)   REFERENCES pesanan(id_pesanan),
  CONSTRAINT fk_ulasan_produk  FOREIGN KEY (product_id) REFERENCES produk(id_produk),
  CONSTRAINT fk_ulasan_pembeli FOREIGN KEY (pembeli_id) REFERENCES pembeli(id_pembeli),
  CONSTRAINT ck_ulasan_rating   CHECK (rating BETWEEN 1 AND 5),
  CONSTRAINT ck_ulasan_komentar CHECK (CHAR_LENGTH(komentar) >= 10)
) ENGINE=InnoDB;

-- B4. Banner beranda (use case 11)
CREATE TABLE banner (
  id_banner  BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  judul      VARCHAR(160) NOT NULL,
  teks       VARCHAR(300) NOT NULL,
  teks_cta   VARCHAR(60)  NOT NULL,
  url_cta    VARCHAR(200) NOT NULL,
  gambar     VARCHAR(500) NOT NULL,
  status     ENUM('Draft','Dipublikasikan') NOT NULL DEFAULT 'Draft',
  admin_id   BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id_banner),
  CONSTRAINT fk_banner_admin FOREIGN KEY (admin_id) REFERENCES admin(id_admin)
) ENGINE=InnoDB;

-- B5. Log aktivitas admin
CREATE TABLE log_aktivitas_admin (
  id_log      BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  admin_id    BIGINT UNSIGNED NOT NULL,
  aksi        VARCHAR(60)  NOT NULL,                  -- mis. produk.sembunyikan, produk.tampilkan
  entitas     VARCHAR(30)  NOT NULL,
  entitas_id  BIGINT UNSIGNED NULL,
  keterangan  VARCHAR(300) NULL,
  catatan     VARCHAR(500) NULL,
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_log),
  KEY ix_log_waktu (created_at),
  CONSTRAINT fk_log_admin FOREIGN KEY (admin_id) REFERENCES admin(id_admin)
) ENGINE=InnoDB;

SET FOREIGN_KEY_CHECKS = 1;

-- =====================================================================
--  TRIGGER — aturan bisnis dari laporan & prototype
-- =====================================================================
DELIMITER $$

-- Maks. 5 foto per produk
CREATE TRIGGER trg_foto_maks5 BEFORE INSERT ON produk_foto
FOR EACH ROW
BEGIN
  IF (SELECT COUNT(*) FROM produk_foto WHERE produk_id = NEW.produk_id) >= 5 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Maksimal 5 foto per produk';
  END IF;
END$$


-- Pesanan hanya untuk produk Aktif, klien Aktif, stok cukup
CREATE TRIGGER trg_pesanan_baru BEFORE INSERT ON pesanan
FOR EACH ROW
BEGIN
  DECLARE v_status VARCHAR(20);
  DECLARE v_stok INT;
  DECLARE v_hapus DATETIME;
  DECLARE v_akun VARCHAR(30);
  SELECT p.status_produk, p.stok, p.deleted_at, c.status_akun
    INTO v_status, v_stok, v_hapus, v_akun
    FROM produk p JOIN user_client c ON c.id_client = p.client_id
   WHERE p.id_produk = NEW.product_id;
  IF v_status IS NULL OR v_status <> 'Aktif' OR v_hapus IS NOT NULL OR v_akun <> 'Aktif' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Produk tidak tersedia untuk dipesan';
  END IF;
  IF v_stok < NEW.jumlah THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Stok tidak mencukupi';
  END IF;
  IF NEW.status_pesanan <> 'Menunggu Pembayaran' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Pesanan baru harus berstatus Menunggu Pembayaran';
  END IF;
END$$

-- Status Diproses / Selesai hanya jika pembayaran Terverifikasi
CREATE TRIGGER trg_pesanan_status BEFORE UPDATE ON pesanan
FOR EACH ROW
BEGIN
  DECLARE v_bayar VARCHAR(30);
  IF NEW.status_pesanan IN ('Diproses','Selesai') AND OLD.status_pesanan <> NEW.status_pesanan THEN
    SELECT status_bayar INTO v_bayar FROM pembayaran WHERE order_id = NEW.id_pesanan;
    IF v_bayar IS NULL OR v_bayar <> 'Terverifikasi' THEN
      SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Pesanan hanya bisa diproses setelah pembayaran terverifikasi';
    END IF;
  END IF;
END$$

-- Ulasan hanya untuk pesanan Selesai milik pembeli tsb dan produk yang sama
CREATE TRIGGER trg_ulasan_aturan BEFORE INSERT ON ulasan
FOR EACH ROW
BEGIN
  DECLARE v_status VARCHAR(30);
  DECLARE v_pembeli BIGINT UNSIGNED;
  DECLARE v_produk BIGINT UNSIGNED;
  SELECT status_pesanan, pembeli_id, product_id INTO v_status, v_pembeli, v_produk
    FROM pesanan WHERE id_pesanan = NEW.order_id;
  IF v_status IS NULL OR v_status <> 'Selesai' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Ulasan hanya untuk pesanan selesai';
  END IF;
  IF v_pembeli <> NEW.pembeli_id OR v_produk <> NEW.product_id THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Ulasan harus dari pembeli & produk pada pesanan tersebut';
  END IF;
END$$

DELIMITER ;

-- =====================================================================
--  VIEW
-- =====================================================================
CREATE VIEW v_rating_produk AS
SELECT product_id, ROUND(AVG(rating),1) AS rata_rating, COUNT(*) AS jumlah_ulasan
  FROM ulasan GROUP BY product_id;

-- Katalog publik (use case 2 & 3): produk Aktif dari klien Aktif
CREATE VIEW v_katalog AS
SELECT p.id_produk, p.nama_produk, p.harga, p.stok, p.foto,
       k.nama_kategori, c.id_client, c.nama_toko, c.kota,
       r.rata_rating, COALESCE(r.jumlah_ulasan,0) AS jumlah_ulasan, p.unggulan
  FROM produk p
  JOIN kategori k    ON k.id_kategori = p.category_id
  JOIN user_client c ON c.id_client = p.client_id AND c.status_akun = 'Aktif'
  LEFT JOIN v_rating_produk r ON r.product_id = p.id_produk
 WHERE p.status_produk = 'Aktif' AND p.deleted_at IS NULL;

-- Laporan sederhana admin (kebutuhan fungsional C.7): jumlah akun klien,
-- jumlah produk, dan status produk
CREATE VIEW v_laporan_admin AS
SELECT
  (SELECT COUNT(*) FROM user_client)                                   AS total_klien,
  (SELECT COUNT(*) FROM user_client WHERE status_akun='Aktif')         AS klien_aktif,
  (SELECT COUNT(*) FROM user_client WHERE status_akun='Menunggu Verifikasi') AS klien_menunggu,
  (SELECT COUNT(*) FROM user_client WHERE status_akun='Nonaktif')      AS klien_nonaktif,
  (SELECT COUNT(*) FROM produk WHERE deleted_at IS NULL)               AS total_produk,
  (SELECT COUNT(*) FROM produk WHERE status_produk='Aktif'   AND deleted_at IS NULL) AS produk_aktif,
  (SELECT COUNT(*) FROM produk WHERE status_produk='Disembunyikan' AND deleted_at IS NULL) AS produk_disembunyikan,
  (SELECT COUNT(*) FROM pembayaran WHERE status_bayar='Menunggu Verifikasi')         AS bukti_menunggu;

-- Daftar pesanan + info pembayaran (kebutuhan C.9)
CREATE VIEW v_transaksi_admin AS
SELECT o.id_pesanan, o.kode_pesanan, o.tgl_pesanan, o.nama_pembeli,
       c.nama_toko, o.nama_produk, o.total_harga,
       b.metode_bayar, b.status_bayar, o.status_pesanan
  FROM pesanan o
  JOIN produk p      ON p.id_produk = o.product_id
  JOIN user_client c ON c.id_client = p.client_id
  JOIN pembayaran b  ON b.order_id = o.id_pesanan;

-- =====================================================================
--  DATA CONTOH (dari prototype Figma)
-- =====================================================================
INSERT INTO admin (id_admin, username, password, nama) VALUES
 (1,'admin.dewi','$2y$12$nhbFySLeR88kVXXejJvPhOk4Cp5LOMKNILVZdD3B6wQ3pJnc4obqW','Dewi'),
 (2,'admin.karyalokal','$2y$12$B7wVvgH67nzj1jexFD3mzuhr9qUah2wYFBbbHywOLUneotnxlF09C','Administrator KaryaLokal'),
 (3,'admin.karlok','$2y$12$IcNAoL42ouOFjG8EGcd0DO7oJZx4bdE9lVaJkaAV6buz3OkcfZ2Ya','Administrator Karlok');

INSERT INTO pembeli (id_pembeli, nama_pembeli, email, password, no_hp) VALUES
 (1,'Nadia Amalia','nadia.amalia@email.com','$2y$12$Y6/JqFF2CG8m0/o3xoSmJeUcvnnwMxRDrYm6.LcJBAVSuR./.eG7G','0813-4455-6677'),
 (2,'Aulia Safira','aulia@email.contoh','$2y$12$Y6/JqFF2CG8m0/o3xoSmJeUcvnnwMxRDrYm6.LcJBAVSuR./.eG7G','0812-2200-3300'),
 (3,'Dimas Rizky','dimas@email.contoh','$2y$12$Y6/JqFF2CG8m0/o3xoSmJeUcvnnwMxRDrYm6.LcJBAVSuR./.eG7G','0812-4400-5500');

INSERT INTO user_client (id_client, nama_pemilik, nama_toko, email, password, status_akun, no_hp, kode_toko,
                         deskripsi_usaha, alamat_usaha, kota, provinsi, tahun_berdiri, hari_operasional,
                         jam_buka, jam_tutup, alasan_nonaktif, diverifikasi_oleh, waktu_verifikasi, created_at) VALUES
 (1,'Rani Putri','Effio','rani@effio.contoh.id','$2y$12$Y6/JqFF2CG8m0/o3xoSmJeUcvnnwMxRDrYm6.LcJBAVSuR./.eG7G','Aktif','0812-3456-7890','EFF-008',
  'Kami merangkai buket bunga dan snack bucket dari studio kecil di Bandung. Setiap pesanan dikerjakan dengan perhatian, agar hadiah Anda terasa lebih personal.',
  'Jl. Cempaka No. 12, Bandung Wetan','Bandung','Jawa Barat',2022,'Senin–Sabtu','09:00','17:00',NULL,1,'2026-10-12 10:00:00','2026-10-11 09:00:00'),
 (2,'Ayu Lestari','Rumah Rangkai','ayu@rangkai.contoh.id','$2y$12$Y6/JqFF2CG8m0/o3xoSmJeUcvnnwMxRDrYm6.LcJBAVSuR./.eG7G','Aktif','0812-8899-0011','RRK-010',
  'Toko hampers dan rangkaian hadiah.','Bandung','Bandung','Jawa Barat',NULL,NULL,NULL,NULL,NULL,1,'2026-10-18 10:00:00','2026-10-18 09:00:00'),
 (3,'Bima Wicaksono','Rupa Rotan','bima@rupa.contoh.id','$2y$12$Y6/JqFF2CG8m0/o3xoSmJeUcvnnwMxRDrYm6.LcJBAVSuR./.eG7G','Aktif','0813-9900-1122','RPR-011',
  'Kerajinan anyaman rotan dan pandan.','Bandung','Bandung','Jawa Barat',NULL,NULL,NULL,NULL,NULL,1,'2026-10-20 10:00:00','2026-10-20 09:00:00'),
 (4,'Lina Sari','Kreasi Pita','lina@pita.contoh.id','$2y$12$Y6/JqFF2CG8m0/o3xoSmJeUcvnnwMxRDrYm6.LcJBAVSuR./.eG7G','Nonaktif','0812-1100-2233','KPT-012',
  'Aksesori dan kerajinan pita.','Bandung','Bandung','Jawa Barat',NULL,NULL,NULL,NULL,'Data usaha perlu dikonfirmasi ulang.',1,'2026-10-22 10:00:00','2026-10-22 09:00:00'),
 (5,'Sinta Maharani','Laras Gift','sinta@laras.contoh.id','$2y$12$Y6/JqFF2CG8m0/o3xoSmJeUcvnnwMxRDrYm6.LcJBAVSuR./.eG7G','Menunggu Verifikasi','0812-7654-3210','LRS-013',
  'Usaha hampers rumahan dengan isi kue kering dan kerajinan lokal untuk ulang tahun serta bingkisan keluarga.',
  'Jl. Anggrek No. 7, Bandung','Bandung','Jawa Barat',NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-05 08:15:00'),
 (6,'Pemilik Ruang Bunga','Ruang Bunga','ruangbunga@contoh.id','$2y$12$Y6/JqFF2CG8m0/o3xoSmJeUcvnnwMxRDrYm6.LcJBAVSuR./.eG7G','Aktif','0812-0000-0010','RBG-014',
  'Buket bunga segar dan kering.','Bandung','Bandung','Jawa Barat',NULL,NULL,NULL,NULL,NULL,1,'2026-10-05 10:00:00','2026-10-05 09:00:00'),
 (7,'Pemilik Bingkisan Kita','Bingkisan Kita','bingkisan@contoh.id','$2y$12$Y6/JqFF2CG8m0/o3xoSmJeUcvnnwMxRDrYm6.LcJBAVSuR./.eG7G','Aktif','0812-0000-0011','BKT-015',
  'Snack bucket untuk setiap momen.','Bandung','Bandung','Jawa Barat',NULL,NULL,NULL,NULL,NULL,1,'2026-10-06 10:00:00','2026-10-06 09:00:00'),
 (8,'Pemilik Ruang Hadiah','Ruang Hadiah','ruanghadiah@contoh.id','$2y$12$Y6/JqFF2CG8m0/o3xoSmJeUcvnnwMxRDrYm6.LcJBAVSuR./.eG7G','Aktif','0812-0000-0012','RHD-016',
  'Hampers pilihan.','Bandung','Bandung','Jawa Barat',NULL,NULL,NULL,NULL,NULL,1,'2026-10-07 10:00:00','2026-10-07 09:00:00');

INSERT INTO kategori (id_kategori, nama_kategori, deskripsi) VALUES
 (1,'Buket bunga','Rangkaian bunga segar & kering untuk momen istimewa.'),
 (2,'Snack bucket','Rangkaian snack untuk hadiah'),
 (3,'Hampers','Bingkisan dalam satu paket'),
 (4,'Kerajinan','Karya handmade UMKM lokal');

INSERT INTO produk (id_produk, client_id, category_id, nama_produk, deskripsi, stok, status_produk, harga, foto,
                    verified_by, catatan_admin, diajukan_pada, disetujui_pada, unggulan) VALUES
 (1,1,1,'Buket Senja','Rangkaian mawar merah muda, lisianthus putih, dan eucalyptus segar. Dibalut kertas ivory dengan pita hijau, dirangkai satu per satu oleh Effio.',12,'Aktif',185000,'/uploads/produk/buket-senja-1.jpg',1,NULL,'2026-10-12 11:00:00','2026-10-13 09:00:00',1),
 (2,1,2,'Snack Ceria','Rangkaian snack ceria untuk berbagi.',18,'Aktif',95000,'/uploads/produk/snack-ceria-1.jpg',1,NULL,'2026-10-12 11:10:00','2026-10-13 09:10:00',0),
 (3,1,1,'Buket Pagi','Buket segar untuk menyambut hari.',7,'Aktif',165000,'/uploads/produk/buket-pagi-1.jpg',1,NULL,'2026-10-12 11:20:00','2026-10-13 09:20:00',0),
 (4,1,3,'Hampers Rona','Hampers rotan berisi dua stoples kue kering, cangkir keramik, kain linen, dan bunga kering. Ukuran keranjang 30 × 22 cm. Cocok untuk hadiah keluarga. Termasuk kartu ucapan. Pengiriman lokal Bandung.',6,'Aktif',245000,'/uploads/produk/hampers-rona-1.jpg',1,NULL,'2026-11-05 09:18:00','2026-11-05 09:18:00',0),
 (5,1,1,'Buket Lestari','Buket bunga lestari.',5,'Aktif',205000,'/uploads/produk/buket-lestari-1.jpg',1,NULL,'2026-11-05 09:00:00','2026-11-05 09:00:00',0),
 (6,1,2,'Snack Cokelat','Buket berisi 10 pilihan snack cokelat dan wafer, dirangkai dalam kertas kraft dengan pita hijau. Ukuran ±30 × 40 cm. Termasuk kartu ucapan. Pengiriman lokal Bandung.',8,'Disembunyikan',95000,'/uploads/produk/snack-cokelat-1.jpg',1,'Foto utama buram dan label kemasan tidak terlihat. Unggah foto dengan pencahayaan yang baik, tanpa watermark, lalu ajukan ulang.','2026-11-03 10:00:00','2026-11-03 10:00:00',0),
 (7,2,3,'Hampers Hangat','Hampers hangat untuk keluarga.',6,'Aktif',245000,'/uploads/produk/hampers-hangat-1.jpg',1,NULL,'2026-10-19 10:00:00','2026-10-20 09:00:00',0),
 (8,3,4,'Anyaman Nusantara','Anyaman khas Nusantara buatan tangan.',9,'Aktif',125000,'/uploads/produk/anyaman-nusantara-1.jpg',1,NULL,'2026-10-21 10:00:00','2026-10-22 09:00:00',0),
 (9,3,4,'Keranjang Padi','Keranjang anyaman padi.',10,'Aktif',145000,'/uploads/produk/keranjang-padi-1.jpg',1,NULL,'2026-11-04 10:00:00','2026-11-04 10:00:00',0),
 (10,3,4,'Keranjang Seruni','Keranjang anyaman seruni.',10,'Aktif',155000,'/uploads/produk/keranjang-seruni-1.jpg',1,NULL,'2026-10-21 10:30:00','2026-10-22 09:30:00',0),
 (11,6,1,'Buket Kasih','Buket kasih.',8,'Aktif',215000,'/uploads/produk/buket-kasih-1.jpg',1,NULL,'2026-10-06 10:00:00','2026-10-07 09:00:00',0),
 (12,6,1,'Buket Pelangi','Buket warna-warni.',7,'Aktif',195000,'/uploads/produk/buket-pelangi-1.jpg',1,NULL,'2026-10-06 10:10:00','2026-10-07 09:10:00',0),
 (13,6,1,'Buket Manis','Buket mungil manis.',9,'Aktif',105000,'/uploads/produk/buket-manis-1.jpg',1,NULL,'2026-10-06 10:20:00','2026-10-07 09:20:00',0),
 (14,7,2,'Snack Wisuda','Snack bucket untuk kelulusan.',10,'Aktif',135000,'/uploads/produk/snack-wisuda-1.jpg',1,NULL,'2026-10-07 10:00:00','2026-10-08 09:00:00',0),
 (15,7,2,'Cokelat untukmu','Snack bucket cokelat.',10,'Aktif',110000,'/uploads/produk/cokelat-untukmu-1.jpg',1,NULL,'2026-10-07 10:10:00','2026-10-08 09:10:00',0),
 (16,8,3,'Hampers Teduh','Hampers teduh untuk bingkisan.',4,'Aktif',275000,'/uploads/produk/hampers-teduh-1.jpg',1,NULL,'2026-10-08 10:00:00','2026-10-09 09:00:00',0);

INSERT INTO produk_foto (produk_id, file_foto, is_utama, urutan)
SELECT id_produk, foto, 1, 0 FROM produk;
INSERT INTO produk_foto (produk_id, file_foto, is_utama, urutan) VALUES
 (1,'/uploads/produk/buket-senja-2.jpg',0,1),
 (1,'/uploads/produk/buket-senja-3.jpg',0,2),
 (4,'/uploads/produk/hampers-rona-2.jpg',0,1);

INSERT INTO keranjang (pembeli_id, produk_id, jumlah, dipilih) VALUES (1,1,1,1);

-- Pesanan: dibuat dulu berstatus "Menunggu Pembayaran" (aturan trigger),
-- lalu status diperbarui setelah pembayaran terverifikasi.
INSERT INTO pesanan (id_pesanan, kode_pesanan, pembeli_id, product_id, tgl_pesanan, nama_pembeli, jumlah, total_harga,
                     harga_satuan, nama_produk, ongkir, nama_penerima, no_hp_penerima, alamat, kota_kecamatan, kode_pos,
                     catatan_hadiah, batas_bayar) VALUES
 (1,'KL-261028-011',1,3 ,'2026-10-28 10:00:00','Nadia Amalia',1,180000,165000,'Buket Pagi'       ,15000,'Nadia Amalia','0813-4455-6677','Jl. Melati No. 18, RT 02/RW 04, Kel. Cihapit','Bandung / Bandung Wetan','40114',NULL,'2026-10-28 18:00:00'),
 (2,'KL-261027-009',3,1 ,'2026-10-27 09:00:00','Dimas Rizky'  ,1,200000,185000,'Buket Senja'      ,15000,'Dimas Rizky','0812-4400-5500','Jl. Contoh No. 5','Bandung / Coblong','40132',NULL,'2026-10-27 18:00:00'),
 (3,'KL-261101-015',2,1 ,'2026-11-01 09:00:00','Aulia Safira' ,1,200000,185000,'Buket Senja'      ,15000,'Aulia Safira','0812-2200-3300','Jl. Contoh No. 9','Bandung / Sukajadi','40162',NULL,'2026-11-01 18:00:00'),
 (4,'KL-261105-024',1,1 ,'2026-11-05 10:24:00','Nadia Amalia',1,200000,185000,'Buket Senja'      ,15000,'Nadia Amalia','0813-4455-6677','Jl. Melati No. 18, RT 02/RW 04, Kel. Cihapit','Bandung / Bandung Wetan','40114','Selamat ulang tahun, Ibu. Terima kasih untuk semua cinta dan doa.','2026-11-05 18:24:00'),
 (5,'KL-261105-025',1,16,'2026-11-05 11:00:00','Nadia Amalia',1,290000,275000,'Hampers Teduh'    ,15000,'Nadia Amalia','0813-4455-6677','Jl. Melati No. 18, RT 02/RW 04, Kel. Cihapit','Bandung / Bandung Wetan','40114',NULL,'2026-11-05 20:00:00'),
 (6,'KL-261104-019',1,8 ,'2026-11-04 09:00:00','Nadia Amalia',1,140000,125000,'Anyaman Nusantara',15000,'Nadia Amalia','0813-4455-6677','Jl. Melati No. 18, RT 02/RW 04, Kel. Cihapit','Bandung / Bandung Wetan','40114',NULL,'2026-11-04 18:00:00'),
 (7,'KL-261105-022',2,7 ,'2026-11-05 09:30:00','Aulia Safira' ,1,260000,245000,'Hampers Hangat'   ,15000,'Aulia Safira','0812-2200-3300','Jl. Contoh No. 9','Bandung / Sukajadi','40162',NULL,'2026-11-05 18:00:00'),
 (8,'KL-261105-021',3,10,'2026-11-05 09:00:00','Dimas Rizky'  ,1,170000,155000,'Keranjang Seruni' ,15000,'Dimas Rizky','0812-4400-5500','Jl. Contoh No. 5','Bandung / Coblong','40132',NULL,'2026-11-05 18:00:00');

-- Pembayaran 1:1 untuk setiap pesanan
INSERT INTO pembayaran (order_id, metode_bayar, bukti_transfer, status_bayar, waktu_bayar,
                        verified_by, waktu_verifikasi, nominal_bukti, cek_nominal, cek_referensi, cek_terbaca) VALUES
 (1,'Transfer Bank','/uploads/bukti/bukti_KL-261028-011.pdf','Terverifikasi','2026-10-28 10:30:00',1,'2026-10-28 11:00:00',180000,1,1,1),
 (2,'Transfer Bank','/uploads/bukti/bukti_KL-261027-009.pdf','Terverifikasi','2026-10-27 09:30:00',1,'2026-10-27 10:00:00',200000,1,1,1),
 (3,'QRIS'         ,'/uploads/bukti/bukti_KL-261101-015.png','Terverifikasi','2026-11-01 09:20:00',1,'2026-11-01 10:00:00',200000,1,1,1),
 (4,'Transfer Bank','/uploads/bukti/bukti_KL-261105-024.pdf','Menunggu Verifikasi','2026-11-05 10:42:00',NULL,NULL,NULL,NULL,NULL,NULL),
 (5,'Transfer Bank',NULL,'Belum Dibayar',NULL,NULL,NULL,NULL,NULL,NULL,NULL),
 (6,'Transfer Bank','/uploads/bukti/bukti_KL-261104-019.pdf','Terverifikasi','2026-11-04 09:30:00',1,'2026-11-04 10:00:00',140000,1,1,1),
 (7,'QRIS'         ,'/uploads/bukti/bukti_KL-261105-022.png','Menunggu Verifikasi','2026-11-05 09:50:00',NULL,NULL,NULL,NULL,NULL,NULL),
 (8,'Transfer Bank','/uploads/bukti/bukti_KL-261105-021.jpg','Menunggu Verifikasi','2026-11-05 09:20:00',NULL,NULL,NULL,NULL,NULL,NULL);

-- Perbarui status pesanan setelah pembayaran terverifikasi (dijaga trigger)
UPDATE pesanan SET status_pesanan='Selesai',  waktu_diterima='2026-10-29 14:10:00' WHERE id_pesanan=1;
UPDATE pesanan SET status_pesanan='Selesai',  waktu_diterima='2026-10-29 12:00:00' WHERE id_pesanan=2;
UPDATE pesanan SET status_pesanan='Selesai',  waktu_diterima='2026-11-02 15:00:00' WHERE id_pesanan=3;
UPDATE pesanan SET status_pesanan='Diproses' WHERE id_pesanan=6;

-- Ulasan (hanya dari pesanan Selesai)
INSERT INTO ulasan (order_id, product_id, pembeli_id, nama_pembeli, rating, komentar, created_at) VALUES
 (1,3,1,'Nadia Amalia',5,'Buketnya cantik dan penjual sangat membantu. Terima kasih sudah membuat hadiah ini istimewa.','2026-10-30 09:00:00'),
 (2,1,3,'Dimas Rizky' ,5,'Sesuai foto, cocok untuk hadiah ulang tahun.','2026-10-29 18:00:00'),
 (3,1,2,'Aulia Safira',5,'Bunganya segar dan rapi sekali. Kartu ucapannya juga manis!','2026-11-02 18:00:00');

INSERT INTO banner (judul, teks, teks_cta, url_cta, gambar, status, admin_id, updated_at) VALUES
 ('Hadiah kecil. Cerita yang berarti.',
  'Temukan buket, hampers, dan kerajinan pilihan UMKM lokal. Untuk merayakan mereka yang istimewa.',
  'Temukan hadiah','/katalog','hadiah-karyalokal.jpg','Dipublikasikan',1,'2026-11-05 08:30:00');

INSERT INTO log_aktivitas_admin (admin_id, aksi, entitas, entitas_id, keterangan, catatan, created_at) VALUES
 (1,'produk.sembunyikan','produk',6,'Snack Cokelat disembunyikan','Foto utama buram dan label kemasan tidak terlihat.','2026-11-04 09:00:00'),
 (1,'banner.simpan','banner',1,'Banner beranda dipublikasikan',NULL,'2026-11-05 08:30:00');

-- =====================================================================
--  CONTOH QUERY (sesuai sequence diagram laporan)
-- =====================================================================
-- getHiddenProducts():
--   SELECT * FROM produk WHERE status_produk = 'Disembunyikan' AND deleted_at IS NULL;
-- hideProduct(productId):
--   UPDATE produk SET status_produk='Disembunyikan', verified_by=?, catatan_admin=? WHERE id_produk=?;
-- Admin menyetujui pembayaran lalu memproses pesanan:
--   UPDATE pembayaran SET status_bayar='Terverifikasi', verified_by=?, waktu_verifikasi=NOW() WHERE order_id=?;
--   UPDATE pesanan    SET status_pesanan='Diproses' WHERE id_pesanan=?;
