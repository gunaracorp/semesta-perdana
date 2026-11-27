-- SEMESTA PERDANA — skema MySQL (fase produksi berikutnya)
-- Saat ini situs berjalan dengan data/numbers.csv (tanpa database).
-- Skema ini disiapkan agar transisi ke MySQL di shared hosting cukup
-- mengimpor file ini lewat phpMyAdmin dan mengganti loader di includes/helpers.php.

CREATE TABLE IF NOT EXISTS `numbers` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nomor` VARCHAR(20) NOT NULL,
  `harga` BIGINT UNSIGNED NOT NULL DEFAULT 0,
  `status` ENUM('AVAILABLE','RESERVED','SOLD','HIDDEN') NOT NULL DEFAULT 'AVAILABLE',
  `umur_hari` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_nomor` (`nomor`),
  KEY `idx_status_harga` (`status`, `harga`),
  KEY `idx_nomor` (`nomor`)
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
