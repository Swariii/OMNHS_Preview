-- OMNHS Form 137 Request System Database Schema
-- Database: omnhs
-- Table: request

-- Create the database if it doesn't exist
CREATE DATABASE IF NOT EXISTS omnhs;

-- Use the database
USE omnhs;

-- Create the request table
CREATE TABLE IF NOT EXISTS `request` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `req_name` VARCHAR(255) NOT NULL,
    `req_age` INT(3) NOT NULL,
    `req_address` TEXT NOT NULL,
    `req_email` VARCHAR(255) NOT NULL,
    `req_phone` VARCHAR(15) NOT NULL,
    `relation` ENUM('Self', 'Parent', 'Guardian', 'Sibling', 'Authorized Representative') NOT NULL,
    `stud_last` VARCHAR(100) NOT NULL,
    `stud_first` VARCHAR(100) NOT NULL,
    `stud_middle` VARCHAR(100) DEFAULT NULL,
    `lrn` VARCHAR(12) NOT NULL,
    `last_grade` VARCHAR(50) NOT NULL,
    `school_year` VARCHAR(20) NOT NULL,
    `purpose` TEXT NOT NULL,
    `status` ENUM('Pending', 'In Progress', 'Ready for Pickup', 'Completed', 'Cancelled') DEFAULT 'Pending',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `unique_lrn_per_requester` (`req_email`, `lrn`, `created_at`),
    INDEX `idx_status` (`status`),
    INDEX `idx_created_at` (`created_at`),
    INDEX `idx_lrn` (`lrn`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create admin users table for secure access
CREATE TABLE IF NOT EXISTS `admin_users` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `username` VARCHAR(50) NOT NULL UNIQUE,
    `password` VARCHAR(255) NOT NULL,
    `full_name` VARCHAR(255) NOT NULL,
    `role` ENUM('Super Admin', 'Registrar', 'Staff') DEFAULT 'Staff',
    `is_active` BOOLEAN DEFAULT TRUE,
    `last_login` TIMESTAMP NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert default admin user (username: admin, password: admin123)
-- IMPORTANT: Change this password in production!
INSERT IGNORE INTO `admin_users` (`username`, `password`, `full_name`, `role`) VALUES 
('admin', 'admin123', 'School Registrar', 'Super Admin');

-- Create audit log table for tracking changes
CREATE TABLE IF NOT EXISTS `audit_log` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `request_id` INT(11) NOT NULL,
    `admin_id` INT(11) NOT NULL,
    `action` VARCHAR(100) NOT NULL,
    `old_status` VARCHAR(50),
    `new_status` VARCHAR(50),
    `notes` TEXT,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    FOREIGN KEY (`request_id`) REFERENCES `request`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`admin_id`) REFERENCES `admin_users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create notification settings table
CREATE TABLE IF NOT EXISTS `notification_settings` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `admin_id` INT(11) NOT NULL,
    `whatsapp_number` VARCHAR(15),
    `email_address` VARCHAR(255),
    `enable_whatsapp` BOOLEAN DEFAULT TRUE,
    `enable_email` BOOLEAN DEFAULT TRUE,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    FOREIGN KEY (`admin_id`) REFERENCES `admin_users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert default notification settings for admin
INSERT IGNORE INTO `notification_settings` (`admin_id`, `whatsapp_number`, `email_address`) 
SELECT `id`, '09123456789', 'registrar@omnhs.edu.ph' FROM `admin_users` WHERE `username` = 'admin';

-- Create system settings table
CREATE TABLE IF NOT EXISTS `system_settings` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `setting_key` VARCHAR(100) NOT NULL UNIQUE,
    `setting_value` TEXT,
    `description` TEXT,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert default system settings
INSERT IGNORE INTO `system_settings` (`setting_key`, `setting_value`, `description`) VALUES 
('school_name', 'Oriental Mindoro National High School', 'Official school name'),
('school_address', 'Oriental Mindoro, Philippines', 'School location'),
('contact_email', 'registrar@omnhs.edu.ph', 'Primary contact email'),
('contact_phone', '(043) 123-4567', 'Primary contact phone'),
('processing_time', '3-5 working days', 'Standard processing time'),
('data_privacy_text', 'I consent to the collection, use, and processing of my personal information in accordance with the Data Privacy Act of 2012 (Republic Act No. 10173) for the purpose of processing my Form 137 request.', 'Data privacy consent text'),
('enable_whatsapp_notifications', '1', 'Enable WhatsApp notifications'),
('enable_email_notifications', '1', 'Enable email notifications'),
('auto_backup_enabled', '1', 'Enable automatic database backup');