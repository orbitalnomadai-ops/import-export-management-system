-- Import/Export Management System - candidate clean-install schema
-- Derived from the current PHP application queries and forms.
-- Review DB/README_DATABASE.md before using this schema with existing production data.
-- Target: MySQL 8.0+ or MariaDB 10.4+.

CREATE DATABASE IF NOT EXISTS `import_export`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;
USE `import_export`;

CREATE TABLE IF NOT EXISTS `tbl_employee` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `emp_code` VARCHAR(100) NOT NULL,
  `full_name` VARCHAR(150) NOT NULL,
  `email` VARCHAR(190) NOT NULL,
  `dob` DATE NOT NULL,
  `passwd` VARCHAR(255) NOT NULL,
  `emp_type` VARCHAR(100) NOT NULL,
  `emp_role` VARCHAR(50) NOT NULL DEFAULT 'employee',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_tbl_employee_code` (`emp_code`),
  UNIQUE KEY `uq_tbl_employee_email` (`email`),
  KEY `idx_tbl_employee_role` (`emp_role`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `locations` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(150) NOT NULL,
  `country` VARCHAR(100) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_locations_name_country` (`name`, `country`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `weight_categories` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `description` VARCHAR(150) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_weight_categories_description` (`description`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `shipments` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `departure_location_id` INT UNSIGNED NOT NULL,
  `arrival_location_id` INT UNSIGNED NOT NULL,
  `weight_category_id` INT UNSIGNED NOT NULL,
  `cost` DECIMAL(13,2) NOT NULL,
  `duration` VARCHAR(100) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_shipments_route_category` (`departure_location_id`, `arrival_location_id`, `weight_category_id`),
  KEY `idx_shipments_weight_category` (`weight_category_id`),
  CONSTRAINT `chk_shipments_distinct_locations` CHECK (`departure_location_id` <> `arrival_location_id`),
  CONSTRAINT `chk_shipments_nonnegative_cost` CHECK (`cost` >= 0),
  CONSTRAINT `fk_shipments_departure` FOREIGN KEY (`departure_location_id`) REFERENCES `locations` (`id`) ON UPDATE RESTRICT ON DELETE RESTRICT,
  CONSTRAINT `fk_shipments_arrival` FOREIGN KEY (`arrival_location_id`) REFERENCES `locations` (`id`) ON UPDATE RESTRICT ON DELETE RESTRICT,
  CONSTRAINT `fk_shipments_weight_category` FOREIGN KEY (`weight_category_id`) REFERENCES `weight_categories` (`id`) ON UPDATE RESTRICT ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `exports` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `pac_name` VARCHAR(150) NOT NULL,
  `departure_location_id` INT UNSIGNED NOT NULL,
  `arrival_location_id` INT UNSIGNED NOT NULL,
  `num_kg` DECIMAL(13,3) NOT NULL,
  `weight_category_id` INT UNSIGNED NOT NULL,
  `unit_cost` DECIMAL(13,2) NOT NULL,
  `total_cost` DECIMAL(15,2) NOT NULL,
  `duration` VARCHAR(100) NOT NULL,
  `date` DATE NOT NULL,
  `emp_name_id` INT UNSIGNED NOT NULL,
  `way_sending` VARCHAR(30) NOT NULL,
  `re_name` VARCHAR(150) NOT NULL,
  `re_con` VARCHAR(60) NOT NULL,
  `se_name` VARCHAR(150) NOT NULL,
  `se_con` VARCHAR(60) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_exports_date` (`date`),
  KEY `idx_exports_employee_date` (`emp_name_id`, `date`),
  KEY `idx_exports_route` (`departure_location_id`, `arrival_location_id`),
  KEY `idx_exports_weight_category` (`weight_category_id`),
  CONSTRAINT `chk_exports_positive_weight` CHECK (`num_kg` > 0),
  CONSTRAINT `chk_exports_nonnegative_costs` CHECK (`unit_cost` >= 0 AND `total_cost` >= 0),
  CONSTRAINT `chk_exports_way_sending` CHECK (`way_sending` IN ('air', 'maritime', 'land')),
  CONSTRAINT `fk_exports_departure` FOREIGN KEY (`departure_location_id`) REFERENCES `locations` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_exports_arrival` FOREIGN KEY (`arrival_location_id`) REFERENCES `locations` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_exports_weight_category` FOREIGN KEY (`weight_category_id`) REFERENCES `weight_categories` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_exports_employee` FOREIGN KEY (`emp_name_id`) REFERENCES `tbl_employee` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Intentionally no default administrator account is inserted.
-- Create the first administrator with the CLI tool in tools/create-first-admin.php.
