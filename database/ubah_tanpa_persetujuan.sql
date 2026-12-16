-- Trigger lama mewajibkan verified_by agar produk bisa Aktif
DROP TRIGGER IF EXISTS trg_produk_aktif;
ALTER TABLE produk DROP CONSTRAINT ck_produk_tolak;

-- Ubah status: Pending -> Aktif, Ditolak -> Disembunyikan
ALTER TABLE produk MODIFY status_produk
  ENUM('Pending','Aktif','Ditolak','Disembunyikan') NOT NULL DEFAULT 'Aktif';
UPDATE produk SET status_produk = 'Aktif',
       disetujui_pada = COALESCE(disetujui_pada, NOW())
 WHERE status_produk = 'Pending';
UPDATE produk SET status_produk = 'Disembunyikan' WHERE status_produk = 'Ditolak';
ALTER TABLE produk MODIFY status_produk
  ENUM('Aktif','Disembunyikan') NOT NULL DEFAULT 'Aktif';

-- Produk disembunyikan wajib punya alasan
ALTER TABLE produk ADD CONSTRAINT ck_produk_sembunyi
  CHECK (status_produk <> 'Disembunyikan' OR catatan_admin IS NOT NULL);

-- Laporan admin
CREATE OR REPLACE VIEW v_laporan_admin AS
SELECT
  (SELECT COUNT(*) FROM user_client)                                         AS total_klien,
  (SELECT COUNT(*) FROM user_client WHERE status_akun='Aktif')               AS klien_aktif,
  (SELECT COUNT(*) FROM user_client WHERE status_akun='Menunggu Verifikasi') AS klien_menunggu,
  (SELECT COUNT(*) FROM user_client WHERE status_akun='Nonaktif')            AS klien_nonaktif,
  (SELECT COUNT(*) FROM produk WHERE deleted_at IS NULL)                     AS total_produk,
  (SELECT COUNT(*) FROM produk WHERE status_produk='Aktif' AND deleted_at IS NULL)         AS produk_aktif,
  (SELECT COUNT(*) FROM produk WHERE status_produk='Disembunyikan' AND deleted_at IS NULL) AS produk_disembunyikan,
  (SELECT COUNT(*) FROM pembayaran WHERE status_bayar='Menunggu Verifikasi') AS bukti_menunggu;