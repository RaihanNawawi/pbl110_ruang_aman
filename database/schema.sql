-- =============================================================================
-- Database Schema Awal — Aplikasi RuangAman
-- Target Engine : MySQL / MariaDB (XAMPP & phpMyAdmin)
-- Storage Engine: InnoDB
-- Charset       : utf8mb4_unicode_ci
-- Total Tabel   : 15 Tabel (5 Modul)
-- Referensi     : docs/ruangaman-database/README.md & Database-Schema.drawio.png
-- =============================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE DATABASE IF NOT EXISTS `ruang_aman`
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE `ruang_aman`;

-- =============================================================================
-- MODUL 1: ACCOUNT & AUTHENTICATION
-- =============================================================================

-- 1. Tabel roles
CREATE TABLE IF NOT EXISTS `roles` (
    `id_role` INT NOT NULL AUTO_INCREMENT,
    `role_name` VARCHAR(50) NOT NULL,
    PRIMARY KEY (`id_role`),
    UNIQUE KEY `uk_roles_role_name` (`role_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Tabel users
CREATE TABLE IF NOT EXISTS `users` (
    `id_user` INT NOT NULL AUTO_INCREMENT,
    `id_role` INT NOT NULL,
    `name` VARCHAR(100) NULL,
    `email` VARCHAR(100) NOT NULL,
    `password` VARCHAR(255) NULL,
    `academic_role` VARCHAR(50) NULL,
    `identity_number` VARCHAR(50) NULL,
    `account_status` ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
    `admin_notes` TEXT NULL,
    `email_verified_at` DATETIME NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id_user`),
    UNIQUE KEY `uk_users_email` (`email`),
    KEY `idx_users_id_role` (`id_role`),
    CONSTRAINT `fk_users_role`
        FOREIGN KEY (`id_role`) REFERENCES `roles` (`id_role`)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Tabel magic_links
CREATE TABLE IF NOT EXISTS `magic_links` (
    `id_magic_link` INT NOT NULL AUTO_INCREMENT,
    `id_user` INT NOT NULL,
    `token` VARCHAR(255) NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `expires_at` DATETIME NOT NULL,
    `used_at` DATETIME NULL,
    PRIMARY KEY (`id_magic_link`),
    UNIQUE KEY `uk_magic_links_token` (`token`),
    KEY `idx_magic_links_id_user` (`id_user`),
    CONSTRAINT `fk_magic_links_user`
        FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`)
        ON UPDATE CASCADE
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================================
-- MODUL 2: MASTER DATA PELAPORAN
-- =============================================================================

-- 4. Tabel categories
CREATE TABLE IF NOT EXISTS `categories` (
    `id_category` INT NOT NULL AUTO_INCREMENT,
    `category_name` VARCHAR(100) NOT NULL,
    `description` TEXT NULL,
    PRIMARY KEY (`id_category`),
    UNIQUE KEY `uk_categories_category_name` (`category_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Tabel locations
CREATE TABLE IF NOT EXISTS `locations` (
    `id_location` INT NOT NULL AUTO_INCREMENT,
    `location_name` VARCHAR(100) NOT NULL,
    `description` VARCHAR(255) NULL,
    PRIMARY KEY (`id_location`),
    UNIQUE KEY `uk_locations_location_name` (`location_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================================
-- MODUL 3: REPORTING, CASE MANAGEMENT, COMMUNICATION & NOTIFICATIONS
-- =============================================================================

-- 6. Tabel reports (id_user NULL untuk laporan anonim)
CREATE TABLE IF NOT EXISTS `reports` (
    `id_report` INT NOT NULL AUTO_INCREMENT,
    `id_user` INT NULL,
    `id_category` INT NOT NULL,
    `id_location` INT NOT NULL,
    `ticket_code` VARCHAR(30) NOT NULL,
    `report_mode` ENUM('identified', 'anonymous') NOT NULL,
    `access_code` VARCHAR(255) NULL,
    `qr_token` VARCHAR(255) NOT NULL,
    `incident_date` DATE NOT NULL,
    `chronology` TEXT NOT NULL,
    `perpetrator_category` VARCHAR(50) NOT NULL,
    `perpetrator_description` TEXT NULL,
    `concern_level` TINYINT NOT NULL,
    `status` ENUM('submitted', 'in_verification', 'in_progress', 'waiting_info', 'resolved', 'archived') NOT NULL DEFAULT 'submitted',
    `priority` ENUM('low', 'medium', 'high', 'urgent') NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id_report`),
    UNIQUE KEY `uk_reports_ticket_code` (`ticket_code`),
    UNIQUE KEY `uk_reports_qr_token` (`qr_token`),
    KEY `idx_reports_id_user` (`id_user`),
    KEY `idx_reports_id_category` (`id_category`),
    KEY `idx_reports_id_location` (`id_location`),
    CONSTRAINT `fk_reports_user`
        FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`)
        ON UPDATE CASCADE
        ON DELETE SET NULL,
    CONSTRAINT `fk_reports_category`
        FOREIGN KEY (`id_category`) REFERENCES `categories` (`id_category`)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,
    CONSTRAINT `fk_reports_location`
        FOREIGN KEY (`id_location`) REFERENCES `locations` (`id_location`)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. Tabel evidences
CREATE TABLE IF NOT EXISTS `evidences` (
    `id_evidence` INT NOT NULL AUTO_INCREMENT,
    `id_report` INT NOT NULL,
    `file_name` VARCHAR(255) NOT NULL,
    `file_path` VARCHAR(500) NOT NULL,
    `file_type` VARCHAR(50) NULL,
    `file_size` INT NULL,
    `uploaded_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id_evidence`),
    KEY `idx_evidences_id_report` (`id_report`),
    CONSTRAINT `fk_evidences_report`
        FOREIGN KEY (`id_report`) REFERENCES `reports` (`id_report`)
        ON UPDATE CASCADE
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. Tabel assignments (Associative Entity: reports, Satgas assignee, Admin assigner)
CREATE TABLE IF NOT EXISTS `assignments` (
    `id_assignment` INT NOT NULL AUTO_INCREMENT,
    `id_report` INT NOT NULL,
    `id_assignee` INT NOT NULL,
    `assigned_by` INT NOT NULL,
    `assigned_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `unassigned_at` DATETIME NULL,
    `reason` TEXT NULL,
    PRIMARY KEY (`id_assignment`),
    KEY `idx_assignments_id_report` (`id_report`),
    KEY `idx_assignments_id_assignee` (`id_assignee`),
    KEY `idx_assignments_assigned_by` (`assigned_by`),
    CONSTRAINT `fk_assignments_report`
        FOREIGN KEY (`id_report`) REFERENCES `reports` (`id_report`)
        ON UPDATE CASCADE
        ON DELETE CASCADE,
    CONSTRAINT `fk_assignments_assignee`
        FOREIGN KEY (`id_assignee`) REFERENCES `users` (`id_user`)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,
    CONSTRAINT `fk_assignments_assigned_by`
        FOREIGN KEY (`assigned_by`) REFERENCES `users` (`id_user`)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. Tabel report_verifications
CREATE TABLE IF NOT EXISTS `report_verifications` (
    `id_verification` INT NOT NULL AUTO_INCREMENT,
    `id_report` INT NOT NULL,
    `verified_by` INT NOT NULL,
    `is_info_complete` TINYINT(1) NOT NULL DEFAULT 0,
    `is_evidence_checked` TINYINT(1) NOT NULL DEFAULT 0,
    `is_consistency_checked` TINYINT(1) NOT NULL DEFAULT 0,
    `verification_result` VARCHAR(50) NOT NULL,
    `verification_notes` TEXT NULL,
    `verified_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id_verification`),
    KEY `idx_report_verifications_id_report` (`id_report`),
    KEY `idx_report_verifications_verified_by` (`verified_by`),
    CONSTRAINT `fk_report_verifications_report`
        FOREIGN KEY (`id_report`) REFERENCES `reports` (`id_report`)
        ON UPDATE CASCADE
        ON DELETE CASCADE,
    CONSTRAINT `fk_report_verifications_verified_by`
        FOREIGN KEY (`verified_by`) REFERENCES `users` (`id_user`)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 10. Tabel status_histories (changed_by NULL jika perubahan oleh sistem/anonim)
CREATE TABLE IF NOT EXISTS `status_histories` (
    `id_history` INT NOT NULL AUTO_INCREMENT,
    `id_report` INT NOT NULL,
    `status` ENUM('submitted', 'in_verification', 'in_progress', 'waiting_info', 'resolved', 'archived') NOT NULL,
    `changed_by` INT NULL,
    `changed_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `notes` TEXT NULL,
    PRIMARY KEY (`id_history`),
    KEY `idx_status_histories_id_report` (`id_report`),
    KEY `idx_status_histories_changed_by` (`changed_by`),
    CONSTRAINT `fk_status_histories_report`
        FOREIGN KEY (`id_report`) REFERENCES `reports` (`id_report`)
        ON UPDATE CASCADE
        ON DELETE CASCADE,
    CONSTRAINT `fk_status_histories_changed_by`
        FOREIGN KEY (`changed_by`) REFERENCES `users` (`id_user`)
        ON UPDATE CASCADE
        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 11. Tabel messages (id_sender NULL untuk pesan pelapor anonim)
CREATE TABLE IF NOT EXISTS `messages` (
    `id_message` INT NOT NULL AUTO_INCREMENT,
    `id_report` INT NOT NULL,
    `id_sender` INT NULL,
    `sender_role` ENUM('pelapor', 'satgas', 'admin') NOT NULL,
    `message` TEXT NULL,
    `attachment_name` VARCHAR(255) NULL,
    `attachment_path` VARCHAR(500) NULL,
    `attachment_type` VARCHAR(50) NULL,
    `attachment_size` INT NULL,
    `sent_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `read_at` DATETIME NULL,
    PRIMARY KEY (`id_message`),
    KEY `idx_messages_id_report` (`id_report`),
    KEY `idx_messages_id_sender` (`id_sender`),
    CONSTRAINT `fk_messages_report`
        FOREIGN KEY (`id_report`) REFERENCES `reports` (`id_report`)
        ON UPDATE CASCADE
        ON DELETE CASCADE,
    CONSTRAINT `fk_messages_sender`
        FOREIGN KEY (`id_sender`) REFERENCES `users` (`id_user`)
        ON UPDATE CASCADE
        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 12. Tabel notifications
CREATE TABLE IF NOT EXISTS `notifications` (
    `id_notification` INT NOT NULL AUTO_INCREMENT,
    `id_user` INT NOT NULL,
    `id_report` INT NULL,
    `type` VARCHAR(50) NOT NULL,
    `title` VARCHAR(200) NOT NULL,
    `message` TEXT NOT NULL,
    `is_read` TINYINT(1) NOT NULL DEFAULT 0,
    `read_at` DATETIME NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id_notification`),
    KEY `idx_notifications_id_user` (`id_user`),
    KEY `idx_notifications_id_report` (`id_report`),
    CONSTRAINT `fk_notifications_user`
        FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`)
        ON UPDATE CASCADE
        ON DELETE CASCADE,
    CONSTRAINT `fk_notifications_report`
        FOREIGN KEY (`id_report`) REFERENCES `reports` (`id_report`)
        ON UPDATE CASCADE
        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================================
-- MODUL 4: EDUCATION
-- =============================================================================

-- 13. Tabel education_categories
CREATE TABLE IF NOT EXISTS `education_categories` (
    `id_edu_category` INT NOT NULL AUTO_INCREMENT,
    `category_name` VARCHAR(100) NOT NULL,
    `description` VARCHAR(255) NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id_edu_category`),
    UNIQUE KEY `uk_education_categories_category_name` (`category_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 14. Tabel education_contents
CREATE TABLE IF NOT EXISTS `education_contents` (
    `id_content` INT NOT NULL AUTO_INCREMENT,
    `id_edu_category` INT NOT NULL,
    `created_by` INT NULL,
    `title` VARCHAR(200) NOT NULL,
    `slug` VARCHAR(200) NOT NULL,
    `content` TEXT NOT NULL,
    `thumbnail` VARCHAR(500) NULL,
    `status` ENUM('draft', 'published', 'archived') NOT NULL DEFAULT 'draft',
    `published_at` DATETIME NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id_content`),
    UNIQUE KEY `uk_education_contents_slug` (`slug`),
    KEY `idx_education_contents_id_edu_category` (`id_edu_category`),
    KEY `idx_education_contents_created_by` (`created_by`),
    CONSTRAINT `fk_education_contents_category`
        FOREIGN KEY (`id_edu_category`) REFERENCES `education_categories` (`id_edu_category`)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,
    CONSTRAINT `fk_education_contents_created_by`
        FOREIGN KEY (`created_by`) REFERENCES `users` (`id_user`)
        ON UPDATE CASCADE
        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================================
-- MODUL 5: EMERGENCY SERVICES (STANDALONE)
-- =============================================================================

-- 15. Tabel emergency_contacts
CREATE TABLE IF NOT EXISTS `emergency_contacts` (
    `id_contact` INT NOT NULL AUTO_INCREMENT,
    `service_name` VARCHAR(150) NOT NULL,
    `description` TEXT NULL,
    `location_address` VARCHAR(255) NULL,
    `operational_hours` VARCHAR(100) NULL,
    `phone_number` VARCHAR(50) NOT NULL,
    `email` VARCHAR(100) NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id_contact`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;
