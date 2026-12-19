-- ==========================================================
-- ServisLog (GarasiKu) - Database Schema & Seed Data
-- ==========================================================

SET NAMES utf8mb4;
SET time_zone = '+07:00';

CREATE DATABASE IF NOT EXISTS `servislog_db`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `servislog_db`;

-- ----------------------------------------------------------
-- 1. Tabel Kendaraan (vehicles)
-- ----------------------------------------------------------
CREATE TABLE IF NOT EXISTS `vehicles` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(120) NOT NULL COMMENT 'Nama/Model Kendaraan, misal: Honda Vario 160',
  `type` ENUM('Motor', 'Mobil') NOT NULL DEFAULT 'Motor',
  `plate_number` VARCHAR(25) NOT NULL,
  `year` SMALLINT UNSIGNED NOT NULL,
  `last_odometer` INT UNSIGNED NOT NULL DEFAULT 0,
  `color` VARCHAR(50) NOT NULL,
  `icon_style` VARCHAR(40) NOT NULL DEFAULT 'bi-scooter',
  `notes` TEXT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_plate_number` (`plate_number`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------
-- 2. Tabel Riwayat Servis (services)
-- ----------------------------------------------------------
CREATE TABLE IF NOT EXISTS `services` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `vehicle_id` INT UNSIGNED NOT NULL,
  `service_date` DATE NOT NULL,
  `odometer` INT UNSIGNED NOT NULL DEFAULT 0,
  `category` ENUM('Ganti Oli', 'Servis Rutin', 'Rem', 'Kelistrikan', 'Ban', 'Tune-up', 'Lainnya') NOT NULL DEFAULT 'Servis Rutin',
  `workshop` VARCHAR(120) NOT NULL,
  `description` TEXT NOT NULL,
  `cost` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `status` ENUM('Selesai', 'Sedang Dikerjakan') NOT NULL DEFAULT 'Selesai',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_services_vehicle` (`vehicle_id`),
  KEY `idx_services_date` (`service_date`),
  KEY `idx_services_category` (`category`),
  CONSTRAINT `fk_services_vehicle`
    FOREIGN KEY (`vehicle_id`) REFERENCES `vehicles` (`id`)
    ON DELETE CASCADE
    ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------
-- 3. Tabel Pengingat Jadwal Servis (reminders)
-- ----------------------------------------------------------
CREATE TABLE IF NOT EXISTS `reminders` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `vehicle_id` INT UNSIGNED NOT NULL,
  `title` VARCHAR(150) NOT NULL,
  `category` ENUM('Ganti Oli', 'Servis Rutin', 'Rem', 'Kelistrikan', 'Ban', 'Tune-up', 'Lainnya') NOT NULL DEFAULT 'Servis Rutin',
  `due_date` DATE NULL,
  `due_odometer` INT UNSIGNED NULL,
  `estimated_cost` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `notes` TEXT NULL,
  `is_completed` TINYINT(1) NOT NULL DEFAULT 0,
  `completed_at` DATETIME NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_reminders_vehicle` (`vehicle_id`),
  KEY `idx_reminders_due_date` (`due_date`),
  CONSTRAINT `fk_reminders_vehicle`
    FOREIGN KEY (`vehicle_id`) REFERENCES `vehicles` (`id`)
    ON DELETE CASCADE
    ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------
-- Data Dummy Realistis (4 Kendaraan, 8 Servis, 5 Pengingat)
-- ----------------------------------------------------------
INSERT INTO `vehicles` (`id`, `name`, `type`, `plate_number`, `year`, `last_odometer`, `color`, `icon_style`, `notes`) VALUES
(1, 'Honda Vario 160 ABS', 'Motor', 'B 4821 KLM', 2023, 12450, 'Matte Black', 'bi-scooter', 'Motor harian komuter kantor, pakai BBM Pertamax.'),
(2, 'Toyota Avanza 1.5 G CVT', 'Mobil', 'B 1904 SXY', 2022, 34800, 'Silver Metallic', 'bi-car-front-fill', 'Mobil keluarga untuk perjalanan luar kota.'),
(3, 'Yamaha NMAX 155 Connected', 'Motor', 'D 5512 VBR', 2021, 21300, 'Prestige Blue', 'bi-bicycle', 'Motor touring akhir pekan, servis rutin di bengkel resmi.'),
(4, 'Honda Brio RS Urbanite', 'Mobil', 'B 2789 PQR', 2023, 18900, 'Rallye Red', 'bi-car-front', 'Mobil operasional dalam kota.');

INSERT INTO `services` (`vehicle_id`, `service_date`, `odometer`, `category`, `workshop`, `description`, `cost`, `status`) VALUES
(1, DATE_SUB(CURDATE(), INTERVAL 145 DAY), 8500, 'Ganti Oli', 'AHASS Astra Motor', 'Ganti oli mesin SPX2 0.8L dan oli gardan.', 95000.00, 'Selesai'),
(2, DATE_SUB(CURDATE(), INTERVAL 115 DAY), 29500, 'Servis Rutin', 'Auto2000 Yos Sudarso', 'Servis berkala 30.000 km: ganti oli TMO 0W-20, filter oli, filter udara, dan spooring balancing.', 1650000.00, 'Selesai'),
(3, DATE_SUB(CURDATE(), INTERVAL 90 DAY), 18200, 'Ban', 'Planet Ban Bandung', 'Ganti ban belakang Pirelli Diablo Rosso Scooter 130/70-13 + cairan tubeless.', 580000.00, 'Selesai'),
(4, DATE_SUB(CURDATE(), INTERVAL 65 DAY), 15000, 'Rem', 'Honda Prospect Motor', 'Pembersihan kampas rem depan & belakang serta kuras minyak rem DOT4.', 475000.00, 'Selesai'),
(1, DATE_SUB(CURDATE(), INTERVAL 40 DAY), 10800, 'Servis Rutin', 'AHASS Astra Motor', 'Servis CVT lengkap, bersihkan pulley, ganti roller & v-belt.', 320000.00, 'Selesai'),
(2, DATE_SUB(CURDATE(), INTERVAL 22 DAY), 33200, 'Kelistrikan', 'Shop & Drive Tebet', 'Penggantian aki GS Astra MF NS40ZL dan cek alternator.', 980000.00, 'Selesai'),
(3, DATE_SUB(CURDATE(), INTERVAL 10 DAY), 21000, 'Tune-up', 'Yamaha Flagship Shop', 'Tune-up injeksi, pembersihan throttle body, dan ganti busi iridium.', 265000.00, 'Selesai'),
(4, CURDATE(), 18900, 'Ganti Oli', 'Honda Fatmawati', 'Ganti oli mesin E-Pro Gold 0W-20 dan pengecekan kaki-kaki.', 720000.00, 'Sedang Dikerjakan');

INSERT INTO `reminders` (`vehicle_id`, `title`, `category`, `due_date`, `due_odometer`, `estimated_cost`, `notes`, `is_completed`) VALUES
(1, 'Ganti Oli Mesin & Gardan', 'Ganti Oli', DATE_SUB(CURDATE(), INTERVAL 3 DAY), 12500, 100000.00, 'Sudah mendekati 12.500 km, segera ke AHASS.', 0),
(2, 'Servis Berkala 35.000 KM', 'Servis Rutin', CURDATE(), 35000, 1450000.00, 'Cek kondisi rem, oli CVT, dan rotasi ban.', 0),
(3, 'Ganti Oli Mesin Yamalube Super Matic', 'Ganti Oli', DATE_ADD(CURDATE(), INTERVAL 7 DAY), 22500, 115000.00, 'Persiapan touring bulan depan.', 0),
(4, 'Spooring & Balancing + Rotasi Ban', 'Ban', DATE_ADD(CURDATE(), INTERVAL 18 DAY), 20000, 350000.00, 'Agar keausan ban tetap merata.', 0),
(1, 'Cek Kampas Rem Depan', 'Rem', DATE_ADD(CURDATE(), INTERVAL 30 DAY), 14000, 130000.00, 'Kampas rem mulai tipis saat dicek terakhir.', 0);
