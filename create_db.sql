-- Create database (if not exists)
CREATE DATABASE IF NOT EXISTS sport_management;
USE sport_management;

-- Core table for managing game tables (cards)
CREATE TABLE IF NOT EXISTS `game_tables` (
	`id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
	`sport_type` VARCHAR(50) NOT NULL,
	`name` VARCHAR(255) NOT NULL,
	`minutes` INT DEFAULT 0,
	`is_running` TINYINT(1) DEFAULT 0,
	`start_time` DATETIME DEFAULT NULL,
	`created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
	-- booking/session fields
	`booked_by` VARCHAR(255) DEFAULT NULL,
	`phone` VARCHAR(20) DEFAULT NULL,
	`booked_at` DATETIME DEFAULT NULL,
	`status` ENUM('available', 'booked', 'running') DEFAULT 'available',
	`processed_by` VARCHAR(50) DEFAULT NULL,
	`booking_date` DATE DEFAULT NULL,
	`duration_hours` DECIMAL(4,2) DEFAULT NULL,
	`day_type` ENUM('normal', 'weekend', 'holiday') DEFAULT 'normal',
	`sort_order` INT DEFAULT 0,
	`image` VARCHAR(255) DEFAULT NULL,
	`table_number` INT DEFAULT 0,
	`shift_id` INT DEFAULT NULL,
	`is_archived` TINYINT(1) DEFAULT 0,
	`table_type` ENUM('small', 'big_back', 'big_front') DEFAULT 'small',
	`shift_type` ENUM('morning', 'afternoon', 'night') DEFAULT NULL,
	`original_price` DECIMAL(12,2) DEFAULT 0,
	`added_price` DECIMAL(12,2) DEFAULT 0,
	`total_price` DECIMAL(12,2) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Additional time ranges attached to a table
CREATE TABLE IF NOT EXISTS `table_times` (
	`id` INT AUTO_INCREMENT PRIMARY KEY,
	`table_id` INT NOT NULL,
	`start_time` TIME NOT NULL,
	`end_time` TIME NOT NULL,
	`shift_id` INT DEFAULT NULL,
	`created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
	FOREIGN KEY (`table_id`) REFERENCES `game_tables`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Sales records created when a table is stopped
CREATE TABLE IF NOT EXISTS `table_sales` (
	`id` INT AUTO_INCREMENT PRIMARY KEY,
	`table_id` INT NOT NULL,
	`table_name` VARCHAR(255) DEFAULT NULL,
	`sport_type` VARCHAR(100) DEFAULT NULL,
	`day_type` ENUM('normal','weekend','holiday') DEFAULT 'normal',
	`start_time` DATETIME DEFAULT NULL,
	`duration_minutes` INT DEFAULT 0,
	`price_per_hour` DECIMAL(10,2) DEFAULT 0,
	`total_price` DECIMAL(12,2) DEFAULT 0,
	`processed_by` VARCHAR(100) DEFAULT NULL,
	`shift_id` INT DEFAULT NULL,
	`stop_time` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
	`created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
	FOREIGN KEY (`table_id`) REFERENCES `game_tables`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Settings key-value store used across the app
CREATE TABLE IF NOT EXISTS `app_settings` (
	`id` INT AUTO_INCREMENT PRIMARY KEY,
	`key` VARCHAR(255) UNIQUE NOT NULL,
	`value` LONGTEXT NULL,
	`created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
	`updated_at` TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Sports shifts (used by schedule sessions and pricing)
CREATE TABLE IF NOT EXISTS `sports_shifts` (
	`id` INT AUTO_INCREMENT PRIMARY KEY,
	`name` VARCHAR(100) NOT NULL,
	`start_time` TIME NOT NULL,
	`end_time` TIME NOT NULL,
	`is_active` TINYINT(1) DEFAULT 1,
	`created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;