-- ============================================================
-- Gated Community Visitor Management System
-- Database: gated_community
-- 
-- STEP 1: Import this file in phpMyAdmin (Import tab)
-- STEP 2: Open http://localhost/gated_community/setup_defaults.php
--         This creates admin + guard accounts with correct passwords.
-- ============================================================

CREATE DATABASE IF NOT EXISTS `gated_community` 
  DEFAULT CHARACTER SET utf8mb4 
  DEFAULT COLLATE utf8mb4_unicode_ci;

USE `gated_community`;

-- ------------------------------------------------------------
-- Users table (admin, owner, guard)
-- ------------------------------------------------------------
CREATE TABLE `users` (
  `id`           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `name`         VARCHAR(120) NOT NULL,
  `email`        VARCHAR(180) NOT NULL UNIQUE,
  `password`     VARCHAR(255) NOT NULL,
  `role`         ENUM('admin','owner','guard') NOT NULL DEFAULT 'owner',
  `phone`        VARCHAR(30) DEFAULT NULL,
  `house_number` VARCHAR(30) DEFAULT NULL,
  `is_active`    TINYINT(1) NOT NULL DEFAULT 1,
  `created_at`   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Visitors table
-- ------------------------------------------------------------
CREATE TABLE `visitors` (
  `id`               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `owner_id`         INT UNSIGNED NOT NULL,
  `visitor_name`     VARCHAR(120) NOT NULL,
  `visitor_phone`    VARCHAR(30) NOT NULL,
  `car_plate`        VARCHAR(30) DEFAULT NULL,
  `purpose`          VARCHAR(255) DEFAULT NULL,
  `planned_checkin`  DATETIME NOT NULL,
  `planned_checkout` DATETIME NOT NULL,
  `qr_token`         TEXT NOT NULL,
  `qr_expires_at`    DATETIME NOT NULL,
  `status`           ENUM('pending','checked_in','checked_out','expired') NOT NULL DEFAULT 'pending',
  `checkin_at`       DATETIME DEFAULT NULL,
  `checkout_at`      DATETIME DEFAULT NULL,
  `approved_by`      INT UNSIGNED DEFAULT NULL,
  `created_at`       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`owner_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`approved_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Visit logs (audit trail)
-- ------------------------------------------------------------
CREATE TABLE `visit_logs` (
  `id`         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `visitor_id` INT UNSIGNED NOT NULL,
  `guard_id`   INT UNSIGNED DEFAULT NULL,
  `action`     ENUM('checkin','checkout','denied','expired') NOT NULL,
  `notes`      VARCHAR(255) DEFAULT NULL,
  `logged_at`  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`visitor_id`) REFERENCES `visitors`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`guard_id`)   REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Owner personal QR tokens
-- ------------------------------------------------------------
CREATE TABLE `owner_qr_tokens` (
  `id`         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `owner_id`   INT UNSIGNED NOT NULL UNIQUE,
  `token`      VARCHAR(64) NOT NULL UNIQUE,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`owner_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Owner access logs (owner self-entry via personal QR)
-- ------------------------------------------------------------
CREATE TABLE `owner_access_logs` (
  `id`        INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `owner_id`  INT UNSIGNED NOT NULL,
  `guard_id`  INT UNSIGNED DEFAULT NULL,
  `action`    ENUM('entry','exit') NOT NULL,
  `logged_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`owner_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`guard_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Chat messages
-- ------------------------------------------------------------
CREATE TABLE `chat_messages` (
  `id`          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `sender_id`   INT UNSIGNED NOT NULL,
  `receiver_id` INT UNSIGNED DEFAULT NULL,
  `message`     TEXT NOT NULL,
  `is_read`     TINYINT(1) NOT NULL DEFAULT 0,
  `sent_at`     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`sender_id`)   REFERENCES `users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`receiver_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB;

INSERT INTO users (name, email, password, role, phone, house_number, is_active)
VALUES
  ('Admin User', 'admin@gated.local', '$2y$12$f8pz6FktdDkkOlspnH9mwOBAOTwfCkY4sSO67Rrz2ht3Z8W.WJ6gu', 'admin', '0123456789', NULL, 1),
  ('Guard User', 'guard@gated.local', '$2y$12$/3zsj/a.sbOkxN2OQK9JP.TlsdadY8GpsJjysZzht58pqLHxdwRXy', 'guard', '0123456789', NULL, 1);
-- ============================================================
-- After importing, run: http://localhost/gated_community/setup_defaults.php
-- Default credentials after setup:
--   Admin: admin@gated.local  / Admin@1234
--   Guard: guard@gated.local  / Guard@1234
-- ============================================================
