-- SEMESTA PERDANA — UPGRADE DATABASE v5 → v8.5.0 (kode toko)
-- Untuk database lama versi 5 yang SUDAH berisi 177.855 nomor TANPA kolom
-- kode_toko. Jalankan di phpMyAdmin (pilih database → tab SQL) SEBELUM update
-- kode v8.5.0, atau setelahnya (aplikasi otomatis fallback crc32 bila kosong).
--
-- Hasil UPDATE = PERSIS perhitungan sp_kode_toko() di helpers.php:
--   $codes[ crc32(nomor) % 28 ]   (0-based, urutan config 'store_codes')
-- = MySQL: ELT(CRC32(nomor) % 28 + 1, ...28 kode...)   (ELT 1-based)

ALTER TABLE `numbers`
  ADD COLUMN `kode_toko` VARCHAR(8) NOT NULL DEFAULT '' AFTER `ekor`,
  ADD INDEX `idx_kode_toko` (`kode_toko`);

UPDATE `numbers` SET `kode_toko` = ELT(CRC32(`nomor`) % 28 + 1,
  'ag','AK','AL','bjkt','GN','gx','IN','JP','n81','OK','PS','Y1K1',
  'N2','SL','YB','BT','BA','SN','LB','PEB','NAB','bn1','DT','afn',
  'JOB','NSM','NCS','SEB');

-- Verifikasi: harus 177.855 dan semua kode terisi
-- SELECT COUNT(*) FROM numbers;                          → 177855
-- SELECT COUNT(*) FROM numbers WHERE kode_toko='';       → 0
-- SELECT kode_toko, COUNT(*) FROM numbers GROUP BY kode_toko ORDER BY 2 DESC;
