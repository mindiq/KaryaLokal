ERROR 2003 (HY000): Can't connect to MySQL server on 'db-karyalokal-karyalokal.e.aivencloud.com:10172' (10060)SET @skema_banner = DATABASE();

SET @tambah_judul = NOT EXISTS (
    SELECT 1 FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = @skema_banner AND TABLE_NAME = 'banner' AND COLUMN_NAME = 'judul'
);
SET @sql_banner = IF(@tambah_judul, 'ALTER TABLE banner ADD COLUMN judul VARCHAR(160) NOT NULL DEFAULT ''''', 'SELECT 1');
PREPARE banner_stmt FROM @sql_banner;
EXECUTE banner_stmt;
DEALLOCATE PREPARE banner_stmt;

SET @tambah_subjudul = NOT EXISTS (
    SELECT 1 FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = @skema_banner AND TABLE_NAME = 'banner' AND COLUMN_NAME = 'subjudul'
);
SET @sql_banner = IF(@tambah_subjudul, 'ALTER TABLE banner ADD COLUMN subjudul VARCHAR(300) NULL', 'SELECT 1');
PREPARE banner_stmt FROM @sql_banner;
EXECUTE banner_stmt;
DEALLOCATE PREPARE banner_stmt;
SET @sql_banner = IF(
    @tambah_subjudul AND EXISTS (
        SELECT 1 FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = @skema_banner AND TABLE_NAME = 'banner' AND COLUMN_NAME = 'teks'
    ),
    'UPDATE banner SET subjudul = teks WHERE subjudul IS NULL',
    'SELECT 1'
);
PREPARE banner_stmt FROM @sql_banner;
EXECUTE banner_stmt;
DEALLOCATE PREPARE banner_stmt;

SET @tambah_teks_tombol = NOT EXISTS (
    SELECT 1 FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = @skema_banner AND TABLE_NAME = 'banner' AND COLUMN_NAME = 'teks_tombol'
);
SET @sql_banner = IF(@tambah_teks_tombol, 'ALTER TABLE banner ADD COLUMN teks_tombol VARCHAR(60) NULL', 'SELECT 1');
PREPARE banner_stmt FROM @sql_banner;
EXECUTE banner_stmt;
DEALLOCATE PREPARE banner_stmt;
SET @sql_banner = IF(
    @tambah_teks_tombol AND EXISTS (
        SELECT 1 FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = @skema_banner AND TABLE_NAME = 'banner' AND COLUMN_NAME = 'teks_cta'
    ),
    'UPDATE banner SET teks_tombol = teks_cta WHERE teks_tombol IS NULL',
    'SELECT 1'
);
PREPARE banner_stmt FROM @sql_banner;
EXECUTE banner_stmt;
DEALLOCATE PREPARE banner_stmt;

SET @tambah_tautan_tombol = NOT EXISTS (
    SELECT 1 FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = @skema_banner AND TABLE_NAME = 'banner' AND COLUMN_NAME = 'tautan_tombol'
);
SET @sql_banner = IF(@tambah_tautan_tombol, 'ALTER TABLE banner ADD COLUMN tautan_tombol VARCHAR(500) NULL', 'SELECT 1');
PREPARE banner_stmt FROM @sql_banner;
EXECUTE banner_stmt;
DEALLOCATE PREPARE banner_stmt;
SET @sql_banner = IF(
    @tambah_tautan_tombol AND EXISTS (
        SELECT 1 FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = @skema_banner AND TABLE_NAME = 'banner' AND COLUMN_NAME = 'url_cta'
    ),
    'UPDATE banner SET tautan_tombol = url_cta WHERE tautan_tombol IS NULL',
    'SELECT 1'
);
PREPARE banner_stmt FROM @sql_banner;
EXECUTE banner_stmt;
DEALLOCATE PREPARE banner_stmt;

SET @tambah_gambar = NOT EXISTS (
    SELECT 1 FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = @skema_banner AND TABLE_NAME = 'banner' AND COLUMN_NAME = 'gambar'
);
SET @sql_banner = IF(@tambah_gambar, 'ALTER TABLE banner ADD COLUMN gambar VARCHAR(500) NOT NULL DEFAULT ''''', 'SELECT 1');
PREPARE banner_stmt FROM @sql_banner;
EXECUTE banner_stmt;
DEALLOCATE PREPARE banner_stmt;

SET @tambah_urutan = NOT EXISTS (
    SELECT 1 FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = @skema_banner AND TABLE_NAME = 'banner' AND COLUMN_NAME = 'urutan'
);
SET @sql_banner = IF(@tambah_urutan, 'ALTER TABLE banner ADD COLUMN urutan INT NOT NULL DEFAULT 0', 'SELECT 1');
PREPARE banner_stmt FROM @sql_banner;
EXECUTE banner_stmt;
DEALLOCATE PREPARE banner_stmt;
SET @sql_banner = IF(
    @tambah_urutan AND EXISTS (
        SELECT 1 FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = @skema_banner AND TABLE_NAME = 'banner' AND COLUMN_NAME = 'id_banner'
    ),
    'UPDATE banner SET urutan = id_banner',
    'SELECT 1'
);
PREPARE banner_stmt FROM @sql_banner;
EXECUTE banner_stmt;
DEALLOCATE PREPARE banner_stmt;

SET @tambah_aktif = NOT EXISTS (
    SELECT 1 FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = @skema_banner AND TABLE_NAME = 'banner' AND COLUMN_NAME = 'aktif'
);
SET @sql_banner = IF(@tambah_aktif, 'ALTER TABLE banner ADD COLUMN aktif TINYINT(1) NOT NULL DEFAULT 0', 'SELECT 1');
PREPARE banner_stmt FROM @sql_banner;
EXECUTE banner_stmt;
DEALLOCATE PREPARE banner_stmt;
SET @sql_banner = IF(
    @tambah_aktif AND EXISTS (
        SELECT 1 FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = @skema_banner AND TABLE_NAME = 'banner' AND COLUMN_NAME = 'status'
    ),
    'UPDATE banner SET aktif = (status = ''Dipublikasikan'')',
    'SELECT 1'
);
PREPARE banner_stmt FROM @sql_banner;
EXECUTE banner_stmt;
DEALLOCATE PREPARE banner_stmt;

SET @sql_banner = IF(
    NOT EXISTS (
        SELECT 1 FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = @skema_banner AND TABLE_NAME = 'banner' AND COLUMN_NAME = 'tanggal_mulai'
    ),
    'ALTER TABLE banner ADD COLUMN tanggal_mulai DATETIME NULL',
    'SELECT 1'
);
PREPARE banner_stmt FROM @sql_banner;
EXECUTE banner_stmt;
DEALLOCATE PREPARE banner_stmt;

SET @sql_banner = IF(
    NOT EXISTS (
        SELECT 1 FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = @skema_banner AND TABLE_NAME = 'banner' AND COLUMN_NAME = 'tanggal_selesai'
    ),
    'ALTER TABLE banner ADD COLUMN tanggal_selesai DATETIME NULL',
    'SELECT 1'
);
PREPARE banner_stmt FROM @sql_banner;
EXECUTE banner_stmt;
DEALLOCATE PREPARE banner_stmt;

SET @sql_banner = IF(
    EXISTS (
        SELECT 1 FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = @skema_banner AND TABLE_NAME = 'banner' AND COLUMN_NAME = 'teks'
    ),
    'ALTER TABLE banner MODIFY COLUMN teks VARCHAR(300) NULL',
    'SELECT 1'
);
PREPARE banner_stmt FROM @sql_banner;
EXECUTE banner_stmt;
DEALLOCATE PREPARE banner_stmt;

SET @sql_banner = IF(
    EXISTS (
        SELECT 1 FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = @skema_banner AND TABLE_NAME = 'banner' AND COLUMN_NAME = 'teks_cta'
    ),
    'ALTER TABLE banner MODIFY COLUMN teks_cta VARCHAR(60) NULL',
    'SELECT 1'
);
PREPARE banner_stmt FROM @sql_banner;
EXECUTE banner_stmt;
DEALLOCATE PREPARE banner_stmt;

SET @sql_banner = IF(
    EXISTS (
        SELECT 1 FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = @skema_banner AND TABLE_NAME = 'banner' AND COLUMN_NAME = 'url_cta'
    ),
    'ALTER TABLE banner MODIFY COLUMN url_cta VARCHAR(200) NULL',
    'SELECT 1'
);
PREPARE banner_stmt FROM @sql_banner;
EXECUTE banner_stmt;
DEALLOCATE PREPARE banner_stmt;
