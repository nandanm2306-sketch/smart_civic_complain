-- ============================================================================
-- DAVANGERE SMART CIVIC SYSTEM - Smart Civic Complaint Management System
-- Database Schema & Realistic Seed Data
-- Database Name: davangere_smart_civic
-- Compatible with MySQL 5.7+ / MySQL 8.0+ / MariaDB 10.4+ (XAMPP / WAMP)
-- ============================================================================

CREATE DATABASE IF NOT EXISTS `davangere_smart_civic`
  DEFAULT CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `davangere_smart_civic`;

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- Drop existing tables in reverse dependency order for clean re-import
DROP TABLE IF EXISTS `contact_messages`;
DROP TABLE IF EXISTS `system_settings`;
DROP TABLE IF EXISTS `activity_logs`;
DROP TABLE IF EXISTS `notifications`;
DROP TABLE IF EXISTS `feedback`;
DROP TABLE IF EXISTS `complaint_status_history`;
DROP TABLE IF EXISTS `complaint_evidence`;
DROP TABLE IF EXISTS `field_tasks`;
DROP TABLE IF EXISTS `complaint_assignments`;
DROP TABLE IF EXISTS `complaints`;
DROP TABLE IF EXISTS `password_resets`;
DROP TABLE IF EXISTS `citizens`;
DROP TABLE IF EXISTS `users`;
DROP TABLE IF EXISTS `complaint_categories`;
DROP TABLE IF EXISTS `departments`;

SET FOREIGN_KEY_CHECKS = 1;

-- ----------------------------------------------------------------------------
-- 1. Departments
-- ----------------------------------------------------------------------------
CREATE TABLE `departments` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(120) NOT NULL,
  `code` VARCHAR(20) NOT NULL,
  `description` TEXT NULL,
  `head_name` VARCHAR(120) NULL,
  `phone` VARCHAR(25) NULL,
  `email` VARCHAR(150) NULL,
  `office_location` VARCHAR(200) NULL,
  `icon` VARCHAR(60) NOT NULL DEFAULT 'fa-building-columns',
  `status` ENUM('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_departments_name` (`name`),
  UNIQUE KEY `uq_departments_code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 2. Complaint Categories
-- ----------------------------------------------------------------------------
CREATE TABLE `complaint_categories` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(120) NOT NULL,
  `slug` VARCHAR(120) NOT NULL,
  `department_id` INT UNSIGNED NOT NULL,
  `description` TEXT NULL,
  `icon` VARCHAR(60) NOT NULL DEFAULT 'fa-circle-exclamation',
  `default_priority` ENUM('low','medium','high','critical') NOT NULL DEFAULT 'medium',
  `sla_hours` INT UNSIGNED NOT NULL DEFAULT 72,
  `status` ENUM('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_categories_name` (`name`),
  UNIQUE KEY `uq_categories_slug` (`slug`),
  KEY `idx_categories_department` (`department_id`),
  CONSTRAINT `fk_categories_department`
    FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 3. Users (All 4 roles: citizen, admin, department_officer, field_officer)
-- ----------------------------------------------------------------------------
CREATE TABLE `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `full_name` VARCHAR(150) NOT NULL,
  `email` VARCHAR(150) NOT NULL,
  `phone` VARCHAR(20) NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `role` ENUM('citizen','admin','department_officer','field_officer') NOT NULL,
  `department_id` INT UNSIGNED NULL,
  `employee_id` VARCHAR(40) NULL,
  `designation` VARCHAR(100) NULL,
  `profile_image` VARCHAR(255) NULL,
  `approval_status` ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `account_status` ENUM('active','inactive') NOT NULL DEFAULT 'active',
  `last_login_at` DATETIME NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_email` (`email`),
  UNIQUE KEY `uq_users_employee_id` (`employee_id`),
  KEY `idx_users_role` (`role`),
  KEY `idx_users_department` (`department_id`),
  KEY `idx_users_approval` (`approval_status`, `account_status`),
  CONSTRAINT `fk_users_department`
    FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 4. Citizens Profile
-- ----------------------------------------------------------------------------
CREATE TABLE `citizens` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `ward_number` VARCHAR(20) NULL,
  `area` VARCHAR(120) NULL,
  `address` TEXT NULL,
  `pincode` VARCHAR(10) NULL,
  `date_of_birth` DATE NULL,
  `gender` ENUM('male','female','other','prefer_not_to_say') NULL,
  `id_proof_last4` VARCHAR(4) NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_citizens_user` (`user_id`),
  CONSTRAINT `fk_citizens_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 5. Password Resets
-- ----------------------------------------------------------------------------
CREATE TABLE `password_resets` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `token_hash` VARCHAR(255) NOT NULL,
  `expires_at` DATETIME NOT NULL,
  `used_at` DATETIME NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_resets_user` (`user_id`),
  CONSTRAINT `fk_resets_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 6. Complaints
-- ----------------------------------------------------------------------------
CREATE TABLE `complaints` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `complaint_code` VARCHAR(30) NOT NULL,
  `citizen_id` INT UNSIGNED NOT NULL,
  `category_id` INT UNSIGNED NOT NULL,
  `department_id` INT UNSIGNED NULL,
  `title` VARCHAR(180) NOT NULL,
  `description` TEXT NOT NULL,
  `location_address` TEXT NOT NULL,
  `ward_number` VARCHAR(20) NULL,
  `landmark` VARCHAR(160) NULL,
  `latitude` DECIMAL(10,7) NULL,
  `longitude` DECIMAL(10,7) NULL,
  `priority` ENUM('low','medium','high','critical') NOT NULL DEFAULT 'medium',
  `status` ENUM('submitted','under_review','assigned','in_progress','resolved','closed','rejected') NOT NULL DEFAULT 'submitted',
  `resolution_summary` TEXT NULL,
  `resolved_at` DATETIME NULL,
  `closed_at` DATETIME NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_complaints_code` (`complaint_code`),
  KEY `idx_complaints_citizen` (`citizen_id`),
  KEY `idx_complaints_category` (`category_id`),
  KEY `idx_complaints_department` (`department_id`),
  KEY `idx_complaints_status` (`status`),
  KEY `idx_complaints_priority` (`priority`),
  KEY `idx_complaints_created` (`created_at`),
  CONSTRAINT `fk_complaints_citizen`
    FOREIGN KEY (`citizen_id`) REFERENCES `citizens` (`id`)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_complaints_category`
    FOREIGN KEY (`category_id`) REFERENCES `complaint_categories` (`id`)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_complaints_department`
    FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 7. Complaint Assignments (Admin -> Department)
-- ----------------------------------------------------------------------------
CREATE TABLE `complaint_assignments` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `complaint_id` INT UNSIGNED NOT NULL,
  `department_id` INT UNSIGNED NOT NULL,
  `assigned_by` INT UNSIGNED NOT NULL,
  `department_officer_id` INT UNSIGNED NULL,
  `notes` TEXT NULL,
  `assigned_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `status` ENUM('active','reassigned','completed') NOT NULL DEFAULT 'active',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_assignments_complaint` (`complaint_id`),
  KEY `idx_assignments_dept` (`department_id`),
  KEY `idx_assignments_by` (`assigned_by`),
  KEY `idx_assignments_officer` (`department_officer_id`),
  CONSTRAINT `fk_assignments_complaint`
    FOREIGN KEY (`complaint_id`) REFERENCES `complaints` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_assignments_dept`
    FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_assignments_by`
    FOREIGN KEY (`assigned_by`) REFERENCES `users` (`id`)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_assignments_officer`
    FOREIGN KEY (`department_officer_id`) REFERENCES `users` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 8. Field Tasks (Department Officer -> Field Officer)
-- ----------------------------------------------------------------------------
CREATE TABLE `field_tasks` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `complaint_id` INT UNSIGNED NOT NULL,
  `assignment_id` INT UNSIGNED NULL,
  `department_id` INT UNSIGNED NOT NULL,
  `field_officer_id` INT UNSIGNED NOT NULL,
  `allocated_by` INT UNSIGNED NOT NULL,
  `task_title` VARCHAR(180) NOT NULL,
  `instructions` TEXT NOT NULL,
  `priority` ENUM('low','medium','high','critical') NOT NULL DEFAULT 'medium',
  `due_date` DATE NULL,
  `progress_percent` TINYINT UNSIGNED NOT NULL DEFAULT 0,
  `status` ENUM('assigned','accepted','in_progress','evidence_submitted','completed','returned') NOT NULL DEFAULT 'assigned',
  `accepted_at` DATETIME NULL,
  `started_at` DATETIME NULL,
  `completed_at` DATETIME NULL,
  `completion_notes` TEXT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_tasks_complaint` (`complaint_id`),
  KEY `idx_tasks_assignment` (`assignment_id`),
  KEY `idx_tasks_dept` (`department_id`),
  KEY `idx_tasks_field_officer` (`field_officer_id`),
  KEY `idx_tasks_status` (`status`),
  CONSTRAINT `fk_tasks_complaint`
    FOREIGN KEY (`complaint_id`) REFERENCES `complaints` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_tasks_assignment`
    FOREIGN KEY (`assignment_id`) REFERENCES `complaint_assignments` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_tasks_dept`
    FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_tasks_field_officer`
    FOREIGN KEY (`field_officer_id`) REFERENCES `users` (`id`)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_tasks_allocated_by`
    FOREIGN KEY (`allocated_by`) REFERENCES `users` (`id`)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 9. Complaint Evidence (Complaint Photos, Progress Photos, Completion Photos)
-- ----------------------------------------------------------------------------
CREATE TABLE `complaint_evidence` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `complaint_id` INT UNSIGNED NOT NULL,
  `field_task_id` INT UNSIGNED NULL,
  `uploaded_by` INT UNSIGNED NOT NULL,
  `evidence_type` ENUM('complaint','progress','completion') NOT NULL,
  `file_name` VARCHAR(255) NOT NULL,
  `original_name` VARCHAR(255) NOT NULL,
  `file_path` VARCHAR(255) NOT NULL,
  `mime_type` VARCHAR(100) NOT NULL,
  `file_size` INT UNSIGNED NOT NULL,
  `caption` VARCHAR(255) NULL,
  `review_status` ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `reviewed_by` INT UNSIGNED NULL,
  `review_notes` TEXT NULL,
  `reviewed_at` DATETIME NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_evidence_complaint` (`complaint_id`),
  KEY `idx_evidence_task` (`field_task_id`),
  KEY `idx_evidence_type` (`evidence_type`),
  KEY `idx_evidence_uploader` (`uploaded_by`),
  CONSTRAINT `fk_evidence_complaint`
    FOREIGN KEY (`complaint_id`) REFERENCES `complaints` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_evidence_task`
    FOREIGN KEY (`field_task_id`) REFERENCES `field_tasks` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_evidence_uploader`
    FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_evidence_reviewer`
    FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 10. Complaint Status History (Full Audit Trail)
-- ----------------------------------------------------------------------------
CREATE TABLE `complaint_status_history` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `complaint_id` INT UNSIGNED NOT NULL,
  `old_status` VARCHAR(30) NULL,
  `new_status` VARCHAR(30) NOT NULL,
  `changed_by` INT UNSIGNED NOT NULL,
  `changed_by_role` VARCHAR(30) NOT NULL,
  `remarks` TEXT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_history_complaint` (`complaint_id`),
  KEY `idx_history_created` (`created_at`),
  CONSTRAINT `fk_history_complaint`
    FOREIGN KEY (`complaint_id`) REFERENCES `complaints` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_history_user`
    FOREIGN KEY (`changed_by`) REFERENCES `users` (`id`)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 11. Citizen Feedback
-- ----------------------------------------------------------------------------
CREATE TABLE `feedback` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `complaint_id` INT UNSIGNED NOT NULL,
  `citizen_id` INT UNSIGNED NOT NULL,
  `rating` TINYINT UNSIGNED NOT NULL,
  `service_speed` TINYINT UNSIGNED NULL,
  `work_quality` TINYINT UNSIGNED NULL,
  `comments` TEXT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_feedback_complaint` (`complaint_id`),
  KEY `idx_feedback_citizen` (`citizen_id`),
  CONSTRAINT `fk_feedback_complaint`
    FOREIGN KEY (`complaint_id`) REFERENCES `complaints` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_feedback_citizen`
    FOREIGN KEY (`citizen_id`) REFERENCES `citizens` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 12. Notifications
-- ----------------------------------------------------------------------------
CREATE TABLE `notifications` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `complaint_id` INT UNSIGNED NULL,
  `title` VARCHAR(160) NOT NULL,
  `message` TEXT NOT NULL,
  `type` ENUM('info','success','warning','danger') NOT NULL DEFAULT 'info',
  `is_read` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_notif_user` (`user_id`, `is_read`),
  KEY `idx_notif_created` (`created_at`),
  CONSTRAINT `fk_notif_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_notif_complaint`
    FOREIGN KEY (`complaint_id`) REFERENCES `complaints` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 13. Activity Logs
-- ----------------------------------------------------------------------------
CREATE TABLE `activity_logs` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NULL,
  `action` VARCHAR(100) NOT NULL,
  `entity_type` VARCHAR(60) NULL,
  `entity_id` INT UNSIGNED NULL,
  `details` TEXT NULL,
  `ip_address` VARCHAR(45) NULL,
  `user_agent` VARCHAR(255) NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_logs_user` (`user_id`),
  KEY `idx_logs_action` (`action`),
  KEY `idx_logs_created` (`created_at`),
  CONSTRAINT `fk_logs_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 14. System Settings
-- ----------------------------------------------------------------------------
CREATE TABLE `system_settings` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `setting_key` VARCHAR(80) NOT NULL,
  `setting_value` TEXT NULL,
  `setting_group` VARCHAR(50) NOT NULL DEFAULT 'general',
  `updated_by` INT UNSIGNED NULL,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_settings_key` (`setting_key`),
  CONSTRAINT `fk_settings_user`
    FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 15. Public Contact Messages
-- ----------------------------------------------------------------------------
CREATE TABLE `contact_messages` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `full_name` VARCHAR(150) NOT NULL,
  `email` VARCHAR(150) NOT NULL,
  `phone` VARCHAR(20) NULL,
  `subject` VARCHAR(180) NOT NULL,
  `message` TEXT NOT NULL,
  `status` ENUM('new','reviewed','replied') NOT NULL DEFAULT 'new',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_contact_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- SEED DATA (Davangere Municipal Corporation Realistic Dataset)
-- ============================================================================

INSERT INTO `departments` (`id`, `name`, `code`, `description`, `head_name`, `phone`, `email`, `office_location`, `icon`, `status`) VALUES
(1, 'Roads & Infrastructure Department', 'PWD-RD', 'Responsible for maintenance, patching, resurfacing, and repair of arterial roads, ward streets, and footpaths across Davangere.', 'Er. Maheshwari Patil', '08192-234101', 'roads@davangerecivic.gov.in', 'MCC Annex Building, Block A, PB Road, Davangere', 'fa-road', 'active'),
(2, 'Water Supply & Pipeline Department', 'WS-PL', 'Handles drinking water distribution, pipeline leak detection, valve repairs, and pressure complaints across all wards.', 'Er. Raghavendra Kulkarni', '08192-234102', 'water@davangerecivic.gov.in', 'Jal Bhavan Wing, MCC Complex, Davangere', 'fa-droplet', 'active'),
(3, 'Sanitation & Solid Waste Management', 'SWM-SN', 'Manages daily door-to-door garbage collection, waste segregation, bin clearing, and illegal dumping redressal.', 'Dr. Sudha Hiremath', '08192-234103', 'sanitation@davangerecivic.gov.in', 'Health & Sanitation Wing, MCC Campus, Davangere', 'fa-trash-can', 'active'),
(4, 'Electrical & Streetlighting Department', 'EL-SL', 'Oversees LED streetlight installation, pole maintenance, feeder box faults, and night-time illumination monitoring.', 'Er. Suresh Babu', '08192-234104', 'electrical@davangerecivic.gov.in', 'Electrical Maintenance Yard, Vidyanagar, Davangere', 'fa-lightbulb', 'active'),
(5, 'Stormwater & Drainage Department', 'DR-SW', 'Clears blocked underground drains, stormwater channels, manholes, and monsoon waterlogging hotspots.', 'Er. Girish Naik', '08192-234105', 'drainage@davangerecivic.gov.in', 'Engineering Block B, PB Road, Davangere', 'fa-water', 'active');

INSERT INTO `complaint_categories` (`id`, `name`, `slug`, `department_id`, `description`, `icon`, `default_priority`, `sla_hours`, `status`) VALUES
(1, 'Damaged Roads', 'damaged-roads', 1, 'Potholes, cracked asphalt, sunken manholes, and broken footpaths affecting traffic and pedestrian safety.', 'fa-road-barrier', 'high', 72, 'active'),
(2, 'Water Leakage', 'water-leakage', 2, 'Burst water pipes, leaking valves, continuous overflow, and contaminated supply complaints.', 'fa-faucet-drip', 'high', 24, 'active'),
(3, 'Garbage Accumulation', 'garbage-accumulation', 3, 'Uncollected household trash, overflowing community bins, and roadside garbage heaps.', 'fa-dumpster', 'medium', 24, 'active'),
(4, 'Streetlight Failures', 'streetlight-failures', 4, 'Non-functional streetlights, flickering LED poles, exposed wiring, and dark street stretches.', 'fa-lightbulb', 'medium', 48, 'active'),
(5, 'Drainage Blockages', 'drainage-blockages', 5, 'Clogged stormwater drains, sewage overflow, broken drain slabs, and waterlogging issues.', 'fa-water', 'high', 36, 'active'),
(6, 'Improper Waste Management', 'improper-waste-management', 3, 'Unsegregated dumping, commercial waste violations, construction debris, and open burning of waste.', 'fa-recycle', 'medium', 48, 'active');

-- Default Passwords:
--   Administrator (admin@davangerecivic.gov.in): Admin@12345
--   All other demo accounts (citizen/dept/field): Demo@12345
INSERT INTO `users` (`id`, `full_name`, `email`, `phone`, `password_hash`, `role`, `department_id`, `employee_id`, `designation`, `approval_status`, `account_status`, `last_login_at`) VALUES
(1, 'Commissioners Admin Office', 'admin@davangerecivic.gov.in', '08192234100', '$2y$12$0dZ15Z9yVhGr4HMATH1X3uksa690FpxOUxuzFTkvQI7MVxjm0RDyy', 'admin', NULL, 'DVG-ADM-001', 'System Administrator', 'approved', 'active', '2026-12-30 10:15:00'),

-- Department Officers
(2, 'Maheshwari Patil', 'roads.officer@davangerecivic.gov.in', '9845011001', '$2y$12$XKfDdhPh4z9UGsEdfvZrWu073bgDy1jKGaLiz0xfQEE7qUhQ8UfaS', 'department_officer', 1, 'DVG-DO-101', 'Executive Engineer (Roads)', 'approved', 'active', '2026-12-30 09:40:00'),
(3, 'Raghavendra Kulkarni', 'water.officer@davangerecivic.gov.in', '9845011002', '$2y$12$XKfDdhPh4z9UGsEdfvZrWu073bgDy1jKGaLiz0xfQEE7qUhQ8UfaS', 'department_officer', 2, 'DVG-DO-102', 'Assistant Executive Engineer (Water)', 'approved', 'active', '2026-12-29 16:20:00'),
(4, 'Sudha Hiremath', 'sanitation.officer@davangerecivic.gov.in', '9845011003', '$2y$12$XKfDdhPh4z9UGsEdfvZrWu073bgDy1jKGaLiz0xfQEE7qUhQ8UfaS', 'department_officer', 3, 'DVG-DO-103', 'Senior Health Officer (SWM)', 'approved', 'active', '2026-12-30 08:50:00'),
(5, 'Suresh Babu', 'electrical.officer@davangerecivic.gov.in', '9845011004', '$2y$12$XKfDdhPh4z9UGsEdfvZrWu073bgDy1jKGaLiz0xfQEE7qUhQ8UfaS', 'department_officer', 4, 'DVG-DO-104', 'Electrical Superintendent', 'approved', 'active', '2026-12-28 14:10:00'),
(6, 'Girish Naik', 'drainage.officer@davangerecivic.gov.in', '9845011005', '$2y$12$XKfDdhPh4z9UGsEdfvZrWu073bgDy1jKGaLiz0xfQEE7qUhQ8UfaS', 'department_officer', 5, 'DVG-DO-105', 'Drainage Division Officer', 'approved', 'active', '2026-12-29 11:05:00'),
(7, 'Prakash Desai', 'pending.dept@davangerecivic.gov.in', '9845011099', '$2y$12$XKfDdhPh4z9UGsEdfvZrWu073bgDy1jKGaLiz0xfQEE7qUhQ8UfaS', 'department_officer', 1, 'DVG-DO-109', 'Junior Engineer (Roads)', 'pending', 'active', NULL),

-- Field Officers
(8, 'Kiran Kumar M', 'kiran.field@davangerecivic.gov.in', '9900122001', '$2y$12$XKfDdhPh4z9UGsEdfvZrWu073bgDy1jKGaLiz0xfQEE7qUhQ8UfaS', 'field_officer', 1, 'DVG-FO-201', 'Road Maintenance Supervisor', 'approved', 'active', '2026-12-30 09:55:00'),
(9, 'Basavaraj Gowda', 'basavaraj.field@davangerecivic.gov.in', '9900122002', '$2y$12$XKfDdhPh4z9UGsEdfvZrWu073bgDy1jKGaLiz0xfQEE7qUhQ8UfaS', 'field_officer', 2, 'DVG-FO-202', 'Pipeline Technician', 'approved', 'active', '2026-12-30 07:30:00'),
(10, 'Naveen Shetty', 'naveen.field@davangerecivic.gov.in', '9900122003', '$2y$12$XKfDdhPh4z9UGsEdfvZrWu073bgDy1jKGaLiz0xfQEE7qUhQ8UfaS', 'field_officer', 3, 'DVG-FO-203', 'Sanitation Field Inspector', 'approved', 'active', '2026-12-29 18:10:00'),
(11, 'Manjunath K', 'manjunath.field@davangerecivic.gov.in', '9900122004', '$2y$12$XKfDdhPh4z9UGsEdfvZrWu073bgDy1jKGaLiz0xfQEE7qUhQ8UfaS', 'field_officer', 4, 'DVG-FO-204', 'Senior Lineman', 'approved', 'active', '2026-12-29 19:00:00'),
(12, 'Vinay Hegde', 'vinay.field@davangerecivic.gov.in', '9900122005', '$2y$12$XKfDdhPh4z9UGsEdfvZrWu073bgDy1jKGaLiz0xfQEE7qUhQ8UfaS', 'field_officer', 5, 'DVG-FO-205', 'Drainage Clearing Supervisor', 'approved', 'active', '2026-12-28 15:40:00'),
(13, 'Ramesh Naik', 'pending.field@davangerecivic.gov.in', '9900122099', '$2y$12$XKfDdhPh4z9UGsEdfvZrWu073bgDy1jKGaLiz0xfQEE7qUhQ8UfaS', 'field_officer', 3, 'DVG-FO-209', 'Waste Collection Inspector', 'pending', 'active', NULL),

-- Citizens
(14, 'Ananya Rao', 'ananya.citizen@example.com', '9880112233', '$2y$12$XKfDdhPh4z9UGsEdfvZrWu073bgDy1jKGaLiz0xfQEE7qUhQ8UfaS', 'citizen', NULL, NULL, 'Resident', 'approved', 'active', '2026-12-30 10:00:00'),
(15, 'Darshan Gowda', 'darshan.citizen@example.com', '9880112244', '$2y$12$XKfDdhPh4z9UGsEdfvZrWu073bgDy1jKGaLiz0xfQEE7qUhQ8UfaS', 'citizen', NULL, NULL, 'Resident', 'approved', 'active', '2026-12-29 12:15:00'),
(16, 'Kavitha Murthy', 'kavitha.citizen@example.com', '9880112255', '$2y$12$XKfDdhPh4z9UGsEdfvZrWu073bgDy1jKGaLiz0xfQEE7qUhQ8UfaS', 'citizen', NULL, NULL, 'Resident', 'approved', 'active', '2026-12-28 17:45:00'),
(17, 'Sharath Chandra', 'sharath.pending@example.com', '9880112266', '$2y$12$XKfDdhPh4z9UGsEdfvZrWu073bgDy1jKGaLiz0xfQEE7qUhQ8UfaS', 'citizen', NULL, NULL, 'Resident', 'pending', 'active', NULL);

INSERT INTO `citizens` (`id`, `user_id`, `ward_number`, `area`, `address`, `pincode`, `date_of_birth`, `gender`, `id_proof_last4`) VALUES
(1, 14, 'Ward 12', 'Vidyanagar', '2nd Main, 4th Cross, Near Bapuji Hospital, Vidyanagar, Davangere', '577005', '1997-04-12', 'female', '4821'),
(2, 15, 'Ward 08', 'PJ Extension', '8th Main Road, Near High School Ground, PJ Extension, Davangere', '577002', '1993-09-21', 'male', '7390'),
(3, 16, 'Ward 19', 'SS Layout', 'B Block, 1st Cross, Opposite Park, SS Layout, Davangere', '577004', '1988-01-30', 'female', '1564'),
(4, 17, 'Ward 24', 'MCC B Block', '5th Cross, Near Water Tank, MCC B Block, Davangere', '577004', '2000-06-15', 'male', '9042');

-- Sample Complaints spanning multiple months & every status in the lifecycle
INSERT INTO `complaints` (`id`, `complaint_code`, `citizen_id`, `category_id`, `department_id`, `title`, `description`, `location_address`, `ward_number`, `landmark`, `latitude`, `longitude`, `priority`, `status`, `resolution_summary`, `resolved_at`, `closed_at`, `created_at`, `updated_at`) VALUES
(1, 'DVG-2026-0001', 1, 1, 1, 'Severe Potholes Near Vidyanagar Bus Stop', 'Multiple deep potholes have formed across the main carriageway causing two-wheeler skids during peak morning hours and rainwater pooling.', 'PB Road, Vidyanagar Bus Stop Stretch, Davangere', 'Ward 12', 'Near Bapuji Dental College Gate', 14.4519000, 75.9182000, 'high', 'closed', 'Asphalt cold-mix filling and hot rolling completed across a 180-meter stretch. Road surface inspected and verified safe for commuters.', '2026-09-14 17:30:00', '2026-09-16 11:00:00', '2026-09-08 09:20:00', '2026-09-16 11:00:00'),
(2, 'DVG-2026-0002', 2, 2, 2, 'Drinking Water Pipeline Burst at PJ Extension', 'A main distribution pipe near 8th Main junction is leaking heavily since early morning, wasting clean drinking water and flooding the roadside.', '8th Main Road Junction, PJ Extension, Davangere', 'Ward 08', 'Near Syndicate Bank Circle', 14.4644000, 75.9218000, 'critical', 'resolved', 'Damaged 150mm CI collar replaced and pressure tested for 3 hours with zero leakage. Area cleaned and restored.', '2026-10-12 16:45:00', NULL, '2026-10-10 07:15:00', '2026-10-12 16:45:00'),
(3, 'DVG-2026-0003', 3, 3, 3, 'Overflowing Garbage Bin Behind SS Layout Park', 'The community garbage bin has not been cleared for four days leading to foul odor, stray animals scattering waste, and hygiene hazards for families.', 'B Block Park Rear Gate, SS Layout, Davangere', 'Ward 19', 'Opposite SS Layout Walking Track', 14.4426000, 75.9065000, 'medium', 'in_progress', NULL, NULL, NULL, '2026-12-26 10:30:00', '2026-12-29 14:20:00'),
(4, 'DVG-2026-0004', 1, 4, 4, 'Six Consecutive Streetlights Out on Dental College Road', 'Streetlights from pole #14 to #19 have remained off for over a week, leaving the entire pedestrian corridor completely dark after 6:30 PM.', 'Dental College Main Road, Vidyanagar, Davangere', 'Ward 12', 'Between Anjaneya Temple and Cross 6', 14.4498000, 75.9154000, 'high', 'assigned', NULL, NULL, NULL, '2026-12-27 19:05:00', '2026-12-28 11:30:00'),
(5, 'DVG-2026-0005', 2, 5, 5, 'Blocked Stormwater Drain Near Mandipet Market', 'Plastic debris and silt have blocked the stormwater drain chamber causing stagnant water and mosquito breeding along the market footpath.', 'Mandipet Main Bazaar Road, Davangere', 'Ward 04', 'Adjacent to Old Clock Tower Lane', 14.4692000, 75.9241000, 'high', 'under_review', NULL, NULL, NULL, '2026-12-28 13:10:00', '2026-12-29 09:45:00'),
(6, 'DVG-2026-0006', 3, 6, 3, 'Illegal Construction Debris Dumped on Open Site', 'Mixed demolition rubble and plastic waste are repeatedly dumped on the corner civic amenity site during night hours without clearance.', '1st Cross Corner Site, SS Layout A Block, Davangere', 'Ward 19', 'Near Shamanur Road Junction', 14.4455000, 75.9098000, 'medium', 'submitted', NULL, NULL, NULL, '2026-12-30 08:40:00', '2026-12-30 08:40:00'),
(7, 'DVG-2026-0007', 1, 1, 1, 'Damaged Footpath Slabs Near Jayadeva Circle', 'Three concrete slabs covering the roadside drain along the footpath have collapsed, creating a serious fall hazard for senior citizens and schoolchildren.', 'Jayadeva Circle East Side, Davangere', 'Ward 10', 'Opposite City Central Library', 14.4611000, 75.9233000, 'high', 'in_progress', NULL, NULL, NULL, '2026-11-18 11:00:00', '2026-12-27 15:10:00'),
(8, 'DVG-2026-0008', 2, 4, 4, 'Flickering High-Mast Light at Kunduwada Lake Walk', 'The main high-mast lamp near the south jogging track entrance flickers continuously and shuts off within minutes.', 'Kunduwada Lake South Entrance, Davangere', 'Ward 22', 'Near Lake View Pavilion', 14.4384000, 75.8992000, 'low', 'resolved', 'Faulty MCB contactor and driver unit replaced; timer calibrated for 6:00 PM to 6:00 AM daily operation.', '2026-11-26 18:20:00', NULL, '2026-11-20 18:45:00', '2026-11-26 18:20:00'),
(9, 'DVG-2026-0009', 3, 2, 2, 'Low Water Pressure in MCC A Block 3rd Cross', 'Morning water supply has had very low pressure for five consecutive days affecting nearly 20 households on the tail end of the line.', '3rd Cross, MCC A Block, Davangere', 'Ward 21', 'Near Bal Bhavan Road', 14.4557000, 75.9129000, 'medium', 'closed', 'Air-lock cleared and sluice valve calibrated to restore balanced ward supply pressure.', '2026-08-22 14:15:00', '2026-08-24 10:00:00', '2026-08-19 08:30:00', '2026-08-24 10:00:00'),
(10, 'DVG-2026-0010', 1, 3, 3, 'Uncollected Dry Waste Bags on Hadadi Road', 'Segregated dry waste bags placed outside residences were skipped by the collection auto for two consecutive trips.', 'Hadadi Road 5th Cross, Davangere', 'Ward 15', 'Near Government PU College', 14.4590000, 75.9325000, 'low', 'resolved', 'Special clearance tractor deployed; route supervisor instructed to ensure punctual daily pickups.', '2026-10-28 11:30:00', NULL, '2026-10-25 09:50:00', '2026-10-28 11:30:00'),
(11, 'DVG-2026-0011', 2, 5, 5, 'Sewage Backflow Near KTJ Nagar 7th Cross', 'Minor sewage overflow observed near the corner inspection chamber after evening peak usage.', '7th Cross, KTJ Nagar, Davangere', 'Ward 06', 'Near Ganesh Temple', 14.4722000, 75.9185000, 'critical', 'assigned', NULL, NULL, NULL, '2026-12-28 17:20:00', '2026-12-29 10:15:00'),
(12, 'DVG-2026-0012', 3, 1, 1, 'Road Edge Cave-In Near Shamanur Underpass', 'Rain runoff eroded the shoulder of the service lane next to the underpass leaving a narrow and unsafe drop-off.', 'Shamanur Road Service Lane, Davangere', 'Ward 20', 'Near Underpass Entry', 14.4470000, 75.9016000, 'high', 'submitted', NULL, NULL, NULL, '2026-12-30 09:15:00', '2026-12-30 09:15:00');

-- Assignments (Admin -> Department)
INSERT INTO `complaint_assignments` (`id`, `complaint_id`, `department_id`, `assigned_by`, `department_officer_id`, `notes`, `assigned_at`, `status`) VALUES
(1, 1, 1, 1, 2, 'High-traffic bus stop zone. Prioritize patching before weekend traffic.', '2026-09-08 12:00:00', 'completed'),
(2, 2, 2, 1, 3, 'Urgent drinking water wastage. Dispatch pipeline crew immediately.', '2026-10-10 08:30:00', 'completed'),
(3, 3, 3, 1, 4, 'Clear bin and sanitize surrounding park walkway.', '2026-12-26 12:00:00', 'active'),
(4, 4, 4, 1, 5, 'Inspect feeder circuit and replace defective LED luminaires.', '2026-12-28 11:30:00', 'active'),
(5, 7, 1, 1, 2, 'Replace broken slabs with reinforced precast RCC slabs.', '2026-11-18 14:20:00', 'active'),
(6, 8, 4, 1, 5, 'Check high-mast timer and driver unit.', '2026-11-21 10:00:00', 'completed'),
(7, 9, 2, 1, 3, 'Inspect distribution line pressure valve.', '2026-19-08 11:00:00', 'completed'),
(8, 10, 3, 1, 4, 'Clear dry waste and verify route compliance.', '2026-10-25 13:00:00', 'completed'),
(9, 11, 5, 1, 6, 'Send jetting machine to clear blockage immediately.', '2026-12-29 10:15:00', 'active');

-- Field Tasks (Department Officer -> Field Officer)
INSERT INTO `field_tasks` (`id`, `complaint_id`, `assignment_id`, `department_id`, `field_officer_id`, `allocated_by`, `task_title`, `instructions`, `priority`, `due_date`, `progress_percent`, `status`, `accepted_at`, `started_at`, `completed_at`, `completion_notes`) VALUES
(1, 1, 1, 1, 8, 2, 'Patch & Roll Vidyanagar Bus Stop Stretch', 'Mill loose edges, apply tack coat, fill with hot-mix bitumen, and compact smoothly across all marked potholes.', 'high', '2026-09-15', 100, 'completed', '2026-09-09 08:30:00', '2026-09-10 09:00:00', '2026-09-14 16:45:00', 'Completed resurfacing of 180m stretch with 40mm bituminous overlay. Before/after photos attached.'),
(2, 2, 2, 2, 9, 3, 'Replace Burst CI Pipe Collar - PJ Extension', 'Shut ward isolation valve, excavate leak point, fit new 150mm repair collar, and conduct pressure test.', 'critical', '2026-10-12', 100, 'completed', '2026-10-10 09:15:00', '2026-10-10 10:00:00', '2026-10-12 15:30:00', 'Replaced damaged collar and verified zero seepage under full supply pressure.'),
(3, 3, 3, 3, 10, 4, 'Clear & Disinfect SS Layout Community Bin', 'Deploy compactor tipper, remove overflowing garbage, sweep 20m radius, and spray disinfectant.', 'medium', '2026-12-31', 65, 'in_progress', '2026-12-27 07:30:00', '2026-12-28 08:15:00', NULL, 'Garbage cleared; disinfectant spray and bin repainting underway.'),
(4, 4, 4, 4, 11, 5, 'Restore Poles #14-#19 on Dental College Road', 'Test feeder pillar phase voltage, replace faulty MCB/drivers, and test illumination after sunset.', 'high', '2027-01-02', 20, 'accepted', '2026-12-29 10:00:00', NULL, NULL, NULL),
(5, 7, 5, 1, 8, 2, 'Replace 3 Damaged Footpath RCC Slabs', 'Barricade hazard zone, remove broken slab debris, seat three new reinforced precast slabs flush with walkway.', 'high', '2027-01-03', 50, 'in_progress', '2026-11-20 09:00:00', '2026-12-26 10:30:00', NULL, 'Debris removed and leveling bed prepared; precast slabs arriving tomorrow.'),
(6, 8, 6, 4, 11, 5, 'Service High-Mast Lamp at Kunduwada Lake', 'Inspect high-mast control panel, replace flickering ballast/driver, and calibrate dusk-to-dawn timer.', 'low', '2026-11-27', 100, 'completed', '2026-11-22 10:00:00', '2026-11-24 14:00:00', '2026-11-26 17:30:00', 'Replaced MCB contactor and driver unit; tested continuous glow for 2 hours.'),
(7, 11, 9, 5, 12, 6, 'De-silt KTJ Nagar 7th Cross Chamber', 'Use jetting/suction unit to clear sludge blockage and ensure smooth sewage flow.', 'critical', '2026-12-31', 0, 'assigned', NULL, NULL, NULL, NULL);

-- Status History (Full Chronological Audit Log)
INSERT INTO `complaint_status_history` (`complaint_id`, `old_status`, `new_status`, `changed_by`, `changed_by_role`, `remarks`, `created_at`) VALUES
(1, NULL, 'submitted', 14, 'citizen', 'Complaint registered with location details and issue description.', '2026-09-08 09:20:00'),
(1, 'submitted', 'under_review', 1, 'admin', 'Verified complaint validity and road jurisdiction.', '2026-09-08 10:45:00'),
(1, 'under_review', 'assigned', 1, 'admin', 'Assigned to Roads & Infrastructure Department.', '2026-09-08 12:00:00'),
(1, 'assigned', 'in_progress', 8, 'field_officer', 'Road repair team mobilized with hot-mix patching material.', '2026-09-10 09:00:00'),
(1, 'in_progress', 'resolved', 2, 'department_officer', 'Completion work verified. Patching completed smoothly.', '2026-09-14 17:30:00'),
(1, 'resolved', 'closed', 1, 'admin', 'Citizen confirmed satisfaction. Complaint formally closed.', '2026-09-16 11:00:00'),

(2, NULL, 'submitted', 15, 'citizen', 'Reported urgent drinking water pipeline burst.', '2026-10-10 07:15:00'),
(2, 'submitted', 'assigned', 1, 'admin', 'Fast-tracked to Water Supply & Pipeline Department.', '2026-10-10 08:30:00'),
(2, 'assigned', 'in_progress', 9, 'field_officer', 'Excavation started and isolation valve closed.', '2026-10-10 10:00:00'),
(2, 'in_progress', 'resolved', 3, 'department_officer', 'Pipe collar replaced and pressure tested successfully.', '2026-10-12 16:45:00'),

(3, NULL, 'submitted', 16, 'citizen', 'Reported overflowing community garbage bin near park.', '2026-12-26 10:30:00'),
(3, 'submitted', 'assigned', 1, 'admin', 'Assigned to Sanitation & Solid Waste Management.', '2026-12-26 12:00:00'),
(3, 'assigned', 'in_progress', 10, 'field_officer', 'Waste clearance team started loading compactor.', '2026-12-28 08:15:00'),

(4, NULL, 'submitted', 14, 'citizen', 'Six consecutive streetlights reported dark.', '2026-12-27 19:05:00'),
(4, 'submitted', 'under_review', 1, 'admin', 'Reviewed pole stretch location and priority.', '2026-12-28 09:50:00'),
(4, 'under_review', 'assigned', 1, 'admin', 'Assigned to Electrical & Streetlighting Department.', '2026-12-28 11:30:00'),

(5, NULL, 'submitted', 15, 'citizen', 'Blocked stormwater drain reported at Mandipet Market.', '2026-12-28 13:10:00'),
(5, 'submitted', 'under_review', 1, 'admin', 'Checking ward jurisdiction with Engineering wing.', '2026-12-29 09:45:00'),

(6, NULL, 'submitted', 16, 'citizen', 'Illegal demolition waste dumping reported.', '2026-12-30 08:40:00'),

(7, NULL, 'submitted', 14, 'citizen', 'Broken footpath slabs reported near Jayadeva Circle.', '2026-11-18 11:00:00'),
(7, 'submitted', 'assigned', 1, 'admin', 'Assigned to Roads & Infrastructure Department.', '2026-11-18 14:20:00'),
(7, 'assigned', 'in_progress', 8, 'field_officer', 'Hazard barricaded and broken slabs removed.', '2026-12-26 10:30:00'),

(8, NULL, 'submitted', 15, 'citizen', 'Flickering high-mast lamp reported at Kunduwada Lake.', '2026-11-20 18:45:00'),
(8, 'submitted', 'assigned', 1, 'admin', 'Assigned to Electrical & Streetlighting Department.', '2026-11-21 10:00:00'),
(8, 'assigned', 'in_progress', 11, 'field_officer', 'Control panel diagnosis and driver replacement in progress.', '2026-11-24 14:00:00'),
(8, 'in_progress', 'resolved', 5, 'department_officer', 'Driver unit replaced and timer calibrated.', '2026-11-26 18:20:00'),

(9, NULL, 'submitted', 16, 'citizen', 'Low water pressure reported in MCC A Block.', '2026-08-19 08:30:00'),
(9, 'submitted', 'assigned', 1, 'admin', 'Assigned to Water Supply & Pipeline Department.', '2026-08-19 11:00:00'),
(9, 'assigned', 'resolved', 3, 'department_officer', 'Air-lock cleared and supply pressure restored.', '2026-08-22 14:15:00'),
(9, 'resolved', 'closed', 1, 'admin', 'Confirmed resolved and closed.', '2026-08-24 10:00:00'),

(10, NULL, 'submitted', 14, 'citizen', 'Skipped dry waste pickup reported on Hadadi Road.', '2026-10-25 09:50:00'),
(10, 'submitted', 'assigned', 1, 'admin', 'Assigned to Sanitation & Solid Waste Management.', '2026-10-25 13:00:00'),
(10, 'assigned', 'resolved', 4, 'department_officer', 'Special clearance trip completed.', '2026-10-28 11:30:00'),

(11, NULL, 'submitted', 15, 'citizen', 'Sewage backflow reported near KTJ Nagar.', '2026-12-28 17:20:00'),
(11, 'submitted', 'assigned', 1, 'admin', 'Assigned urgently to Stormwater & Drainage Department.', '2026-12-29 10:15:00'),

(12, NULL, 'submitted', 16, 'citizen', 'Road edge cave-in reported near Shamanur underpass.', '2026-12-30 09:15:00');

-- Fix the typo date in assignment id 7
UPDATE `complaint_assignments` SET `assigned_at` = '2026-08-19 11:00:00' WHERE `id` = 7;

-- Feedback from citizens on resolved/closed complaints
INSERT INTO `feedback` (`complaint_id`, `citizen_id`, `rating`, `service_speed`, `work_quality`, `comments`, `created_at`) VALUES
(1, 1, 5, 5, 5, 'Very impressed with the quick road repair and smooth asphalt finish near the bus stop. Thank you MCC team!', '2026-09-16 09:30:00'),
(2, 2, 5, 5, 4, 'Pipeline team stopped the leak quickly and restored water supply on schedule.', '2026-10-13 10:15:00'),
(9, 3, 4, 4, 4, 'Water pressure is much better now in the morning hours. Appreciate the timely follow-up.', '2026-08-23 19:00:00');

-- Notifications
INSERT INTO `notifications` (`user_id`, `complaint_id`, `title`, `message`, `type`, `is_read`, `created_at`) VALUES
(1, 6, 'New Complaint Submitted', 'DVG-2026-0006 (Illegal Construction Debris) awaits review and department assignment.', 'info', 0, '2026-12-30 08:40:00'),
(1, 12, 'New Complaint Submitted', 'DVG-2026-0012 (Road Edge Cave-In) awaits review and department assignment.', 'warning', 0, '2026-12-30 09:15:00'),
(1, NULL, 'Pending Officer Approval', 'Prakash Desai (Department Officer) and Ramesh Naik (Field Officer) are awaiting account approval.', 'warning', 0, '2026-12-29 14:00:00'),
(14, 4, 'Department Assigned', 'Your complaint DVG-2026-0004 has been assigned to Electrical & Streetlighting Department.', 'info', 0, '2026-12-28 11:30:00'),
(14, 7, 'Work In Progress', 'Field team has started replacing footpath slabs for complaint DVG-2026-0007.', 'info', 0, '2026-12-26 10:30:00'),
(15, 2, 'Complaint Resolved', 'Your complaint DVG-2026-0002 has been resolved. Please review completion details and submit feedback.', 'success', 1, '2026-10-12 16:45:00'),
(16, 3, 'Work In Progress', 'Sanitation field team is clearing the overflowing bin for DVG-2026-0003.', 'info', 0, '2026-12-28 08:15:00'),
(11, 4, 'New Field Task Allocated', 'Task assigned: Restore Poles #14-#19 on Dental College Road (Due: 2027-01-02).', 'info', 0, '2026-12-28 14:00:00'),
(12, 11, 'Urgent Field Task Allocated', 'Critical task assigned: De-silt KTJ Nagar 7th Cross Chamber.', 'danger', 0, '2026-12-29 11:00:00');

-- Activity Logs
INSERT INTO `activity_logs` (`user_id`, `action`, `entity_type`, `entity_id`, `details`, `ip_address`, `created_at`) VALUES
(1, 'system_seed', 'database', NULL, 'Initial Davangere Smart Civic System schema and seed data imported.', '127.0.0.1', '2026-12-30 08:00:00'),
(1, 'assign_complaint', 'complaint', 11, 'Assigned DVG-2026-0011 to Stormwater & Drainage Department.', '127.0.0.1', '2026-12-29 10:15:00'),
(6, 'allocate_task', 'field_task', 7, 'Allocated task to Vinay Hegde for DVG-2026-0011.', '127.0.0.1', '2026-12-29 11:00:00'),
(14, 'register_complaint', 'complaint', 1, 'Registered DVG-2026-0001 from Ward 12 Vidyanagar.', '127.0.0.1', '2026-09-08 09:20:00'),
(16, 'register_complaint', 'complaint', 6, 'Registered DVG-2026-0006 from Ward 19 SS Layout.', '127.0.0.1', '2026-12-30 08:40:00');

-- System Settings
INSERT INTO `system_settings` (`setting_key`, `setting_value`, `setting_group`, `updated_by`) VALUES
('site_name', 'Davangere Smart Civic System', 'general', 1),
('site_subtitle', 'Smart Civic Complaint Management System', 'general', 1),
('municipality_name', 'Davangere City Corporation (MCC)', 'general', 1),
('contact_email', 'support@davangerecivic.gov.in', 'contact', 1),
('contact_phone', '08192-234100 / 1800-425-3456', 'contact', 1),
('office_address', 'Mahanagara Palike Building, PB Road, Davangere, Karnataka 577002', 'contact', 1),
('auto_approve_citizens', '0', 'workflow', 1),
('max_upload_mb', '5', 'uploads', 1),
('default_sla_hours', '48', 'workflow', 1),
('map_default_lat', '14.4644', 'map', 1),
('map_default_lng', '75.9218', 'map', 1),
('map_default_zoom', '13', 'map', 1);

-- Contact Message Sample
INSERT INTO `contact_messages` (`full_name`, `email`, `phone`, `subject`, `message`, `status`) VALUES
('Praveen Kulkarni', 'praveen.k@example.com', '9844055667', 'Bulk Garbage Collection Request', 'Requesting information on scheduling special waste pickup for our residential association event in Vidyanagar next Sunday.', 'new');
