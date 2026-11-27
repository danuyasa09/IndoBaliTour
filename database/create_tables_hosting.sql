-- ======================================================================
-- Query Pembuatan & Update Tabel Database Hosting
-- Database: u128290195_indobalitour
-- ======================================================================

-- 1. TABEL BOOKINGS (Jika belum ada sama sekali)
CREATE TABLE IF NOT EXISTS `bookings` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `item_title` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `full_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `phone` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `booking_date` date DEFAULT NULL,
  `total_person` int DEFAULT NULL,
  `details` json DEFAULT NULL,
  `status` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Pending',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- 2. TABEL JOB_APPLICATIONS (Jika belum ada sama sekali)
CREATE TABLE IF NOT EXISTS `job_applications` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `phone` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `position` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `bahasa` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `alamat` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `cv_link` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `message` text COLLATE utf8mb4_unicode_ci,
  `status` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `nickname` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `social_media` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `profile_photo_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- 3. JIKA TABEL job_applications SUDAH ADA DI HOSTING TAPI KURANG KOLOM
-- Jalankan query ALTER TABLE di bawah ini di tab SQL phpMyAdmin:
ALTER TABLE `job_applications` 
ADD `bahasa` VARCHAR(255) NULL AFTER `position`,
ADD `alamat` VARCHAR(255) NULL AFTER `bahasa`,
ADD `nickname` VARCHAR(255) NULL AFTER `status`,
ADD `social_media` VARCHAR(255) NULL AFTER `nickname`,
ADD `profile_photo_path` VARCHAR(255) NULL AFTER `social_media`;


-- 4. PERBESAR KAPASITAS KOLOM KONTEN (Agar tidak pernah 'Data too long' saat input teks panjang)
ALTER TABLE `tour` MODIFY `content` LONGTEXT NULL;
ALTER TABLE `funactivity` MODIFY `content` LONGTEXT NULL;
ALTER TABLE `berita` MODIFY `content` LONGTEXT NULL;


-- 5. TABEL LENGKAP MODUL KEUANGAN (FINANCE & CASHBOOK)
-- Jalankan query berikut untuk membuat seluruh tabel & data awal modul keuangan di hosting:

-- 5.1 Bagan Akun Keuangan (financial_accounts)
CREATE TABLE IF NOT EXISTS `financial_accounts` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL,
  `type` enum('asset','liability','equity','revenue','expense') COLLATE utf8mb4_unicode_ci NOT NULL,
  `category` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `opening_balance` decimal(15,2) NOT NULL DEFAULT '0.00',
  `description` text COLLATE utf8mb4_unicode_ci,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `financial_accounts_code_unique` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5.2 Kategori Transaksi Keuangan (financial_categories)
CREATE TABLE IF NOT EXISTS `financial_categories` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `type` enum('debit','credit') COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `financial_categories_name_type_unique` (`name`,`type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5.3 Buku Kas & Transaksi Keuangan (financial_transactions)
CREATE TABLE IF NOT EXISTS `financial_transactions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `transaction_number` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `account_id` bigint unsigned NOT NULL,
  `transaction_date` date NOT NULL,
  `type` enum('debit','credit') COLLATE utf8mb4_unicode_ci NOT NULL,
  `scope` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'umum',
  `amount` decimal(15,2) NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `reference` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `category` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `attachment` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tour_id` int DEFAULT NULL,
  `tour_days` int DEFAULT NULL,
  `tour_start_date` date DEFAULT NULL,
  `tour_end_date` date DEFAULT NULL,
  `car_id` int DEFAULT NULL,
  `car_days` int DEFAULT NULL,
  `car_start_date` date DEFAULT NULL,
  `car_end_date` date DEFAULT NULL,
  `transfer_type` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `transfer_id` int DEFAULT NULL,
  `transfer_route` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `activity_id` int DEFAULT NULL,
  `customer_name` varchar(191) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `pax` int unsigned DEFAULT NULL,
  `price_per_pax` decimal(15,2) DEFAULT NULL,
  `cost_breakdown` json DEFAULT NULL,
  `net_profit` decimal(15,2) DEFAULT NULL,
  `profit_status` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `receivable_id` bigint unsigned DEFAULT NULL,
  `payment_status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'lunas',
  `unit` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `volume` decimal(14,3) DEFAULT NULL,
  `unit_price` decimal(18,2) DEFAULT NULL,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `created_by` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `financial_transactions_transaction_number_unique` (`transaction_number`),
  KEY `financial_transactions_account_id_foreign` (`account_id`),
  KEY `financial_transactions_scope_index` (`scope`),
  KEY `financial_transactions_tour_id_index` (`tour_id`),
  KEY `financial_transactions_car_id_index` (`car_id`),
  KEY `financial_transactions_transfer_type_index` (`transfer_type`),
  KEY `financial_transactions_receivable_id_index` (`receivable_id`),
  KEY `financial_transactions_created_by_index` (`created_by`),
  CONSTRAINT `financial_transactions_account_id_foreign` FOREIGN KEY (`account_id`) REFERENCES `financial_accounts` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5.4 Piutang & Pending Pembayaran (financial_receivables)
CREATE TABLE IF NOT EXISTS `financial_receivables` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `receivable_number` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `customer_name` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL,
  `customer_phone` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `customer_email` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tour_id` int DEFAULT NULL,
  `tour_days` int DEFAULT NULL,
  `tour_start_date` date DEFAULT NULL,
  `tour_end_date` date DEFAULT NULL,
  `activity_id` int DEFAULT NULL,
  `pax` int DEFAULT NULL,
  `total_amount` decimal(15,2) NOT NULL,
  `paid_amount` decimal(15,2) NOT NULL DEFAULT '0.00',
  `remaining_amount` decimal(15,2) NOT NULL DEFAULT '0.00',
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `due_date` date DEFAULT NULL,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `created_by` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `financial_receivables_receivable_number_unique` (`receivable_number`),
  KEY `financial_receivables_tour_id_index` (`tour_id`),
  KEY `financial_receivables_activity_id_index` (`activity_id`),
  KEY `financial_receivables_status_index` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5.5 Log Audit Aktivitas Keuangan (financial_audit_logs)
CREATE TABLE IF NOT EXISTS `financial_audit_logs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int DEFAULT NULL,
  `action` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `entity_type` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `entity_id` bigint unsigned DEFAULT NULL,
  `old_values` json DEFAULT NULL,
  `new_values` json DEFAULT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `financial_audit_logs_user_id_index` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5.6 Pengaturan Keuangan (financial_settings)
CREATE TABLE IF NOT EXISTS `financial_settings` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `key` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `financial_settings_key_unique` (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. UPDATE TABEL PROGRAM KATALOG (Isolasi Program Finance & Tambah Harga Mobil)
-- Menambahkan kolom is_finance agar program internal keuangan tidak tampil di website
ALTER TABLE `tour` ADD COLUMN IF NOT EXISTS `is_finance` TINYINT(1) NOT NULL DEFAULT 0;
ALTER TABLE `car` ADD COLUMN IF NOT EXISTS `is_finance` TINYINT(1) NOT NULL DEFAULT 0;
ALTER TABLE `funactivity` ADD COLUMN IF NOT EXISTS `is_finance` TINYINT(1) NOT NULL DEFAULT 0;
ALTER TABLE `airport` ADD COLUMN IF NOT EXISTS `is_finance` TINYINT(1) NOT NULL DEFAULT 0;
ALTER TABLE `hotel_transfer` ADD COLUMN IF NOT EXISTS `is_finance` TINYINT(1) NOT NULL DEFAULT 0;
ALTER TABLE `car` ADD COLUMN IF NOT EXISTS `price` DECIMAL(14,2) NOT NULL DEFAULT 0.00;

-- 7. SEEDER AWAL DATA KEUANGAN (Akun Kas Utama & Kategori Standar)
INSERT IGNORE INTO `financial_accounts` (`id`, `code`, `name`, `type`, `category`, `opening_balance`, `is_active`, `created_at`, `updated_at`)
VALUES (1, 'KAS-UTAMA', 'Kas Operasional', 'asset', 'Kas & Bank', 0.00, 1, NOW(), NOW());

INSERT IGNORE INTO `financial_categories` (`name`, `type`, `created_at`, `updated_at`) VALUES
('DP pelanggan', 'debit', NOW(), NOW()),
('Pelunasan pelanggan', 'debit', NOW(), NOW()),
('Pendapatan tour', 'debit', NOW(), NOW()),
('Sewa kendaraan', 'debit', NOW(), NOW()),
('Transfer bandara / hotel', 'debit', NOW(), NOW()),
('Modal masuk', 'debit', NOW(), NOW()),
('Pemasukan lainnya', 'debit', NOW(), NOW()),
('Driver', 'credit', NOW(), NOW()),
('BBM', 'credit', NOW(), NOW()),
('Parkir & tol', 'credit', NOW(), NOW()),
('Tiket wisata', 'credit', NOW(), NOW()),
('Vendor', 'credit', NOW(), NOW()),
('Refund pelanggan', 'credit', NOW(), NOW()),
('Operasional', 'credit', NOW(), NOW()),
('Pengeluaran lainnya', 'credit', NOW(), NOW());




