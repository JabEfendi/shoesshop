-- ============================================================================
-- Migrasi tracking pengiriman untuk produksi MySQL / MariaDB (InfinityFree)
-- Padanan dari: database/migrations/2026_11_15_000001_create_order_shipments_and_tracking_events.php
--
-- Cara pakai:
--   1. Buka phpMyAdmin InfinityFree -> database if0_43271643_shoesshop
--   2. Tab "SQL" -> tempel seluruh isi file ini -> Go
--   3. Cek: tabel order_shipments & order_tracking_events muncul
--
-- Aman dijalankan sekali. Setelah sukses, JANGAN jalankan ulang bagian INSERT
-- migrations (dijaga oleh NOT EXISTS, jadi sebenarnya aman diulang).
-- ============================================================================

SET NAMES utf8mb4;

-- 1) Kolom tahap produksi di tabel orders -----------------------------------
ALTER TABLE `orders`
    ADD COLUMN IF NOT EXISTS `production_stage` VARCHAR(255) NOT NULL DEFAULT 'queued' AFTER `status`;

ALTER TABLE `orders`
    ADD COLUMN IF NOT EXISTS `production_stage_updated_at` TIMESTAMP NULL DEFAULT NULL AFTER `production_stage`;

-- 1b) Penanda admin untuk panel /admin --------------------------------------
ALTER TABLE `users`
    ADD COLUMN IF NOT EXISTS `is_admin` TINYINT(1) NOT NULL DEFAULT 0 AFTER `password`;

-- 2) Tabel data pengiriman --------------------------------------------------
CREATE TABLE IF NOT EXISTS `order_shipments` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `order_id` BIGINT UNSIGNED NOT NULL,
    `provider` VARCHAR(255) NOT NULL DEFAULT 'manual',
    `courier` VARCHAR(255) NOT NULL,
    `service` VARCHAR(255) NULL,
    `tracking_number` VARCHAR(255) NULL,
    `status` VARCHAR(255) NOT NULL DEFAULT 'pending',
    `shipping_cost` INT UNSIGNED NULL,
    `destination_city` VARCHAR(255) NULL,
    `destination_postal_code` VARCHAR(12) NULL,
    `shipped_at` TIMESTAMP NULL DEFAULT NULL,
    `delivered_at` TIMESTAMP NULL DEFAULT NULL,
    `last_synced_at` TIMESTAMP NULL DEFAULT NULL,
    `sync_failures` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `last_sync_error` TEXT NULL,
    `provider_payload` LONGTEXT NULL,
    `created_at` TIMESTAMP NULL DEFAULT NULL,
    `updated_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `order_shipments_tracking_number_index` (`tracking_number`),
    KEY `order_shipments_order_id_foreign` (`order_id`),
    CONSTRAINT `order_shipments_order_id_foreign`
        FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3) Tabel riwayat event tracking ------------------------------------------
CREATE TABLE IF NOT EXISTS `order_tracking_events` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `order_shipment_id` BIGINT UNSIGNED NOT NULL,
    `status` VARCHAR(255) NOT NULL,
    `description` VARCHAR(255) NOT NULL,
    `location` VARCHAR(255) NULL,
    `occurred_at` TIMESTAMP NOT NULL,
    `source` VARCHAR(255) NOT NULL DEFAULT 'manual',
    `dedupe_key` VARCHAR(255) NULL,
    `raw` LONGTEXT NULL,
    `created_at` TIMESTAMP NULL DEFAULT NULL,
    `updated_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `order_tracking_events_shipment_dedupe_unique` (`order_shipment_id`, `dedupe_key`),
    KEY `order_tracking_events_shipment_occurred_index` (`order_shipment_id`, `occurred_at`),
    CONSTRAINT `order_tracking_events_order_shipment_id_foreign`
        FOREIGN KEY (`order_shipment_id`) REFERENCES `order_shipments` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4) Backfill data order lama ----------------------------------------------
-- Hanya baris yang belum pernah diperbarui ShipmentTracker (updated_at NULL).
UPDATE `orders` SET `production_stage` = 'cutting', `production_stage_updated_at` = NOW()
WHERE `status` = 'production' AND `production_stage_updated_at` IS NULL;

UPDATE `orders` SET `production_stage` = 'ready_to_ship', `production_stage_updated_at` = NOW()
WHERE `status` = 'ready_to_ship' AND `production_stage_updated_at` IS NULL;

UPDATE `orders` SET `production_stage` = 'shipped', `production_stage_updated_at` = NOW()
WHERE `status` = 'shipped' AND `production_stage_updated_at` IS NULL;

UPDATE `orders` SET `production_stage` = 'delivered', `production_stage_updated_at` = NOW()
WHERE `status` = 'completed' AND `production_stage_updated_at` IS NULL;

UPDATE `orders` SET `production_stage` = 'returned', `production_stage_updated_at` = NOW()
WHERE `status` = 'returned' AND `production_stage_updated_at` IS NULL;

-- 5) Tandai migration ini sudah jalan --------------------------------------
-- Supaya `php artisan migrate:status` tidak menganggapnya tertunda.
-- (Tidak wajib untuk aplikasi, hanya untuk konsistensi.)
-- CATATAN: jangan pakai INSERT ... SELECT ... FROM migrations WHERE NOT EXISTS
-- (di MariaDB 10.4 baris bisa masuk dua kali saat file dijalankan ulang).
CREATE TABLE IF NOT EXISTS `migrations` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `migration` VARCHAR(255) NOT NULL,
    `batch` INT NOT NULL,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET @tracking_migration = '2026_11_15_000001_create_order_shipments_and_tracking_events';
SET @already_marked = (SELECT COUNT(*) FROM `migrations`
    WHERE `migration` = @tracking_migration COLLATE utf8mb4_unicode_ci);
SET @next_batch = (SELECT COALESCE(MAX(`batch`), 0) + 1 FROM `migrations`);

INSERT INTO `migrations` (`migration`, `batch`)
SELECT @tracking_migration, @next_batch FROM DUAL WHERE @already_marked = 0;

SET @admin_migration = '2026_11_15_000002_add_is_admin_to_users';
SET @admin_marked = (SELECT COUNT(*) FROM `migrations`
    WHERE `migration` = @admin_migration COLLATE utf8mb4_unicode_ci);
SET @admin_batch = (SELECT COALESCE(MAX(`batch`), 0) + 1 FROM `migrations`);

INSERT INTO `migrations` (`migration`, `batch`)
SELECT @admin_migration, @admin_batch FROM DUAL WHERE @admin_marked = 0;
