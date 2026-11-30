-- SEMESTA PERDANA — skema MySQL
-- v5.1.0: tabel `numbers` menyertakan KOLOM PRA-TERKOMPUTASI pola
-- (operator, cat_primary, cats, run_d, run_len, serial_len, ekor) yang diisi
-- oleh database/numbers-mysql-full.sql (dibangun scripts/sp_build_mysql_full.py;
-- bundel impor-sekali lengkap dgn tabel toko: scripts/sp_build_mysql_bundle_v10.py
-- dari port engine yang sama dengan aplikasi) — aplikasi membaca tabel ini
-- apa adanya, tanpa analisis pola per permintaan.
-- v8.5.0: kolom `kode_toko` — kode reseller induk basmallahperdana.com
-- TERSEDITA DI DATABASE (28 kode, crc32 deterministik), terindeks untuk filter.
-- Cara impor lengkap utk pemula: PANDUAN-DEPLOY-v8.5.0.md + docs/mysql-mode.md.

CREATE TABLE IF NOT EXISTS `numbers` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nomor` VARCHAR(20) NOT NULL,
  `harga` BIGINT UNSIGNED NOT NULL DEFAULT 0,
  `status` ENUM('AVAILABLE','RESERVED','SOLD','HIDDEN') NOT NULL DEFAULT 'AVAILABLE',
  `umur_hari` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  `operator` VARCHAR(16) NOT NULL DEFAULT '',
  `cat_primary` VARCHAR(16) NOT NULL DEFAULT '',
  `cats` VARCHAR(64) NOT NULL DEFAULT '',
  `run_d` CHAR(1) NOT NULL DEFAULT '',
  `run_len` TINYINT UNSIGNED NOT NULL DEFAULT 1,
  `serial_len` TINYINT UNSIGNED NOT NULL DEFAULT 1,
  `ekor` CHAR(2) NULL DEFAULT NULL,
  `kode_toko` VARCHAR(8) NOT NULL DEFAULT '',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_nomor` (`nomor`),
  KEY `idx_status_harga` (`status`, `harga`),
  KEY `idx_nomor` (`nomor`),
  KEY `idx_operator` (`operator`),
  KEY `idx_cat_primary` (`cat_primary`),
  KEY `idx_cats` (`cats`(32)),
  KEY `idx_kode_toko` (`kode_toko`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `number_categories` (
  `number_id` INT UNSIGNED NOT NULL,
  `category` VARCHAR(32) NOT NULL,
  PRIMARY KEY (`number_id`, `category`),
  CONSTRAINT `fk_nc_number` FOREIGN KEY (`number_id`) REFERENCES `numbers` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `admins` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(64) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,   -- password_hash(), ALGO_ARGON2ID
  `role` ENUM('OWNER','ADMIN','EDITOR','VIEWER') NOT NULL DEFAULT 'VIEWER',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `audit_log` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `admin_id` INT UNSIGNED NULL,
  `action` VARCHAR(64) NOT NULL,
  `entity` VARCHAR(32) NOT NULL,
  `entity_id` INT UNSIGNED NULL,
  `detail_json` JSON NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_admin_time` (`admin_id`, `created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `orders` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `number_id` INT UNSIGNED NOT NULL,
  `buyer_name` VARCHAR(120) NOT NULL,
  `buyer_contact` VARCHAR(64) NOT NULL,
  `status` ENUM('NEW','CONTACTED','PAID','TRANSFERRED','CANCELLED') NOT NULL DEFAULT 'NEW',
  `note` TEXT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_status` (`status`),
  CONSTRAINT `fk_o_number` FOREIGN KEY (`number_id`) REFERENCES `numbers` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
