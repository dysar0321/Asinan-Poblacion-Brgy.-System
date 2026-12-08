-- Barangay Resident Information & Certificate Issuance System
-- Database Schema (version 2)
--
-- Fresh install: import this file once (phpMyAdmin → Import, or the portable START.bat).
-- Existing install: do NOT re-import. The app upgrades older databases by itself
-- the first time it is opened (see lib/Migrator.php).

CREATE DATABASE IF NOT EXISTS barangay_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE barangay_db;

-- --------------------------------------------------------
-- admins (user accounts)
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS admins (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) NOT NULL UNIQUE,
    full_name VARCHAR(100) DEFAULT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role VARCHAR(20) NOT NULL DEFAULT 'admin',          -- 'admin' or 'staff'
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    must_change_password TINYINT(1) NOT NULL DEFAULT 0,
    failed_attempts INT NOT NULL DEFAULT 0,
    locked_until DATETIME DEFAULT NULL,
    last_login_at DATETIME DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Default admin: username=admin, password=admin123.
-- The system makes this account choose a new password at the first login.
INSERT IGNORE INTO admins (id, username, full_name, password_hash, role, must_change_password) VALUES
(1, 'admin', 'Administrator', '$2y$12$o6bEXwTI/RaYPnOtf6/58eR9vu97POOacvtvBTJHNtbbUoWh8c8Ia', 'admin', 1);

-- --------------------------------------------------------
-- residents
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS residents (
    id INT PRIMARY KEY AUTO_INCREMENT,
    first_name VARCHAR(100) NOT NULL,
    middle_name VARCHAR(100) DEFAULT NULL,
    last_name VARCHAR(100) NOT NULL,
    birthdate DATE NOT NULL,
    sex ENUM('Male','Female') NOT NULL,
    civil_status VARCHAR(30) NOT NULL,
    address VARCHAR(255) NOT NULL,
    contact_number VARCHAR(20) DEFAULT NULL,
    occupation VARCHAR(100) DEFAULT NULL,
    citizenship VARCHAR(50) NOT NULL DEFAULT 'Filipino',
    voter_status TINYINT(1) NOT NULL DEFAULT 0,
    is_senior TINYINT(1) NOT NULL DEFAULT 0,            -- kept in step with the birthdate (60+)
    is_pwd TINYINT(1) NOT NULL DEFAULT 0,
    is_solo_parent TINYINT(1) NOT NULL DEFAULT 0,
    photo_path VARCHAR(255) DEFAULT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'Active',       -- Active, Moved Out, Deceased
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- --------------------------------------------------------
-- households
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS households (
    id INT PRIMARY KEY AUTO_INCREMENT,
    household_head_id INT NOT NULL,
    address VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (household_head_id) REFERENCES residents(id)
) ENGINE=InnoDB;

-- --------------------------------------------------------
-- household_members
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS household_members (
    household_id INT NOT NULL,
    resident_id INT NOT NULL,
    PRIMARY KEY (household_id, resident_id),
    FOREIGN KEY (household_id) REFERENCES households(id) ON DELETE CASCADE,
    FOREIGN KEY (resident_id) REFERENCES residents(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- --------------------------------------------------------
-- certificates
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS certificates (
    id INT PRIMARY KEY AUTO_INCREMENT,
    cert_number INT NOT NULL,
    cert_year SMALLINT DEFAULT NULL,
    cert_type ENUM('Clearance','Residency','Indigency','FirstTimeJobSeeker','OathOfUndertaking') NOT NULL,
    resident_id INT NOT NULL,
    purpose VARCHAR(255) NOT NULL,
    or_number VARCHAR(50) DEFAULT NULL,
    fee DECIMAL(10,2) DEFAULT NULL,
    extra_fields JSON DEFAULT NULL,
    issued_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    issued_by INT NOT NULL,
    UNIQUE KEY uq_cert_number (cert_type, cert_year, cert_number),
    FOREIGN KEY (resident_id) REFERENCES residents(id),
    FOREIGN KEY (issued_by) REFERENCES admins(id)
) ENGINE=InnoDB;

-- --------------------------------------------------------
-- document_archives
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS document_archives (
    id INT PRIMARY KEY AUTO_INCREMENT,
    certificate_id INT NOT NULL UNIQUE,
    final_html LONGTEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (certificate_id) REFERENCES certificates(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- --------------------------------------------------------
-- activity_log (who did what)
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS activity_log (
    id INT PRIMARY KEY AUTO_INCREMENT,
    admin_id INT DEFAULT NULL,
    username VARCHAR(50) DEFAULT NULL,
    action VARCHAR(50) NOT NULL,
    entity VARCHAR(50) DEFAULT NULL,
    entity_id INT DEFAULT NULL,
    details VARCHAR(500) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    KEY idx_activity_created (created_at),
    KEY idx_activity_entity (entity, entity_id)
) ENGINE=InnoDB;

-- --------------------------------------------------------
-- settings
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS settings (
    `key` VARCHAR(50) PRIMARY KEY,
    `value` TEXT DEFAULT NULL
) ENGINE=InnoDB;

INSERT IGNORE INTO settings (`key`, `value`) VALUES
('barangay_name', 'Barangay Asinan Poblacion'),
('municipality', 'Subic'),
('province', 'Zambales'),
('barangay_logo_path', ''),
('captain_name', ''),
('secretary_name', ''),
('official_seal_path', ''),
('chairman_signature_path', ''),
('bagong_pilipinas_logo_path', ''),
('last_backup_at', ''),
('backup_copy_dir', ''),
('schema_version', '2');
