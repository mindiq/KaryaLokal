ALTER TABLE pembayaran DROP CONSTRAINT ck_bayar_bukti;

ALTER TABLE pembayaran
  MODIFY metode_bayar ENUM('Transfer Bank','QRIS','Midtrans') NOT NULL,
  ADD COLUMN midtrans_order_id VARCHAR(64) NULL AFTER alasan_tolak,
  ADD COLUMN snap_token VARCHAR(100) NULL AFTER midtrans_order_id,
  ADD COLUMN jenis_pembayaran VARCHAR(40) NULL AFTER snap_token,
  ADD UNIQUE KEY uq_pembayaran_midtrans (midtrans_order_id);

ALTER TABLE pembayaran ADD CONSTRAINT ck_bayar_bukti CHECK (
  status_bayar IN ('Belum Dibayar','Bukti Ditolak')
  OR bukti_transfer IS NOT NULL OR metode_bayar = 'Midtrans');
