-- ICT Asset and Maintenance Management Information System
-- Import this file in phpMyAdmin (XAMPP)

CREATE DATABASE IF NOT EXISTS ict_amms CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE ict_amms;

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS audit_logs;
DROP TABLE IF EXISTS warranties;
DROP TABLE IF EXISTS maintenance_schedules;
DROP TABLE IF EXISTS maintenance_records;
DROP TABLE IF EXISTS technician_assignments;
DROP TABLE IF EXISTS fault_reports;
DROP TABLE IF EXISTS asset_transfers;
DROP TABLE IF EXISTS asset_assignments;
DROP TABLE IF EXISTS assets;
DROP TABLE IF EXISTS asset_categories;
DROP TABLE IF EXISTS locations;
DROP TABLE IF EXISTS departments;
DROP TABLE IF EXISTS users;

SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE users (
    user_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(120) NOT NULL,
    email VARCHAR(160) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('administrator','ict_manager','technician','staff','procurement') NOT NULL DEFAULT 'staff',
    phone VARCHAR(30) DEFAULT NULL,
    department_id INT UNSIGNED DEFAULT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE departments (
    department_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    department_name VARCHAR(120) NOT NULL UNIQUE,
    description VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE locations (
    location_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    location_name VARCHAR(120) NOT NULL,
    building VARCHAR(120) DEFAULT NULL,
    floor_room VARCHAR(80) DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE asset_categories (
    category_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    category_name VARCHAR(120) NOT NULL UNIQUE,
    description VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE assets (
    asset_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    asset_tag VARCHAR(60) NOT NULL UNIQUE,
    serial_number VARCHAR(120) NOT NULL UNIQUE,
    name VARCHAR(160) NOT NULL,
    category_id INT UNSIGNED NOT NULL,
    department_id INT UNSIGNED DEFAULT NULL,
    location_id INT UNSIGNED DEFAULT NULL,
    assigned_user_id INT UNSIGNED DEFAULT NULL,
    supplier VARCHAR(160) DEFAULT NULL,
    purchase_date DATE DEFAULT NULL,
    purchase_cost DECIMAL(12,2) DEFAULT NULL,
    status ENUM('available','assigned','in_repair','in_maintenance','disposed','retired') NOT NULL DEFAULT 'available',
    condition_note ENUM('new','good','fair','poor') NOT NULL DEFAULT 'good',
    notes TEXT DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_assets_category FOREIGN KEY (category_id) REFERENCES asset_categories(category_id),
    CONSTRAINT fk_assets_department FOREIGN KEY (department_id) REFERENCES departments(department_id) ON DELETE SET NULL,
    CONSTRAINT fk_assets_location FOREIGN KEY (location_id) REFERENCES locations(location_id) ON DELETE SET NULL,
    CONSTRAINT fk_assets_user FOREIGN KEY (assigned_user_id) REFERENCES users(user_id) ON DELETE SET NULL
) ENGINE=InnoDB;

ALTER TABLE users
    ADD CONSTRAINT fk_users_department FOREIGN KEY (department_id) REFERENCES departments(department_id) ON DELETE SET NULL;

CREATE TABLE asset_assignments (
    assignment_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    asset_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NOT NULL,
    assigned_by INT UNSIGNED DEFAULT NULL,
    assigned_at DATETIME NOT NULL,
    returned_at DATETIME DEFAULT NULL,
    notes VARCHAR(255) DEFAULT NULL,
    CONSTRAINT fk_assign_asset FOREIGN KEY (asset_id) REFERENCES assets(asset_id) ON DELETE CASCADE,
    CONSTRAINT fk_assign_user FOREIGN KEY (user_id) REFERENCES users(user_id),
    CONSTRAINT fk_assign_by FOREIGN KEY (assigned_by) REFERENCES users(user_id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE asset_transfers (
    transfer_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    asset_id INT UNSIGNED NOT NULL,
    from_location_id INT UNSIGNED DEFAULT NULL,
    to_location_id INT UNSIGNED DEFAULT NULL,
    from_department_id INT UNSIGNED DEFAULT NULL,
    to_department_id INT UNSIGNED DEFAULT NULL,
    transferred_by INT UNSIGNED DEFAULT NULL,
    transfer_date DATETIME NOT NULL,
    reason VARCHAR(255) DEFAULT NULL,
    CONSTRAINT fk_transfer_asset FOREIGN KEY (asset_id) REFERENCES assets(asset_id) ON DELETE CASCADE,
    CONSTRAINT fk_transfer_from_loc FOREIGN KEY (from_location_id) REFERENCES locations(location_id) ON DELETE SET NULL,
    CONSTRAINT fk_transfer_to_loc FOREIGN KEY (to_location_id) REFERENCES locations(location_id) ON DELETE SET NULL,
    CONSTRAINT fk_transfer_from_dept FOREIGN KEY (from_department_id) REFERENCES departments(department_id) ON DELETE SET NULL,
    CONSTRAINT fk_transfer_to_dept FOREIGN KEY (to_department_id) REFERENCES departments(department_id) ON DELETE SET NULL,
    CONSTRAINT fk_transfer_by FOREIGN KEY (transferred_by) REFERENCES users(user_id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE fault_reports (
    fault_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    asset_id INT UNSIGNED NOT NULL,
    reported_by INT UNSIGNED NOT NULL,
    description TEXT NOT NULL,
    priority ENUM('low','medium','high','critical') NOT NULL DEFAULT 'medium',
    status ENUM('open','assigned','in_progress','resolved','closed') NOT NULL DEFAULT 'open',
    reported_at DATETIME NOT NULL,
    resolved_at DATETIME DEFAULT NULL,
    CONSTRAINT fk_fault_asset FOREIGN KEY (asset_id) REFERENCES assets(asset_id) ON DELETE CASCADE,
    CONSTRAINT fk_fault_reporter FOREIGN KEY (reported_by) REFERENCES users(user_id)
) ENGINE=InnoDB;

CREATE TABLE technician_assignments (
    assignment_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    fault_id INT UNSIGNED NOT NULL,
    technician_id INT UNSIGNED NOT NULL,
    assigned_by INT UNSIGNED DEFAULT NULL,
    assigned_at DATETIME NOT NULL,
    notes VARCHAR(255) DEFAULT NULL,
    CONSTRAINT fk_tech_fault FOREIGN KEY (fault_id) REFERENCES fault_reports(fault_id) ON DELETE CASCADE,
    CONSTRAINT fk_tech_user FOREIGN KEY (technician_id) REFERENCES users(user_id),
    CONSTRAINT fk_tech_by FOREIGN KEY (assigned_by) REFERENCES users(user_id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE maintenance_records (
    maintenance_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    asset_id INT UNSIGNED NOT NULL,
    technician_id INT UNSIGNED DEFAULT NULL,
    fault_id INT UNSIGNED DEFAULT NULL,
    schedule_id INT UNSIGNED DEFAULT NULL,
    maintenance_type ENUM('corrective','preventive') NOT NULL,
    diagnosis TEXT DEFAULT NULL,
    work_done TEXT DEFAULT NULL,
    cost DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    parts_used VARCHAR(255) DEFAULT NULL,
    completed_at DATETIME NOT NULL,
    CONSTRAINT fk_maint_asset FOREIGN KEY (asset_id) REFERENCES assets(asset_id) ON DELETE CASCADE,
    CONSTRAINT fk_maint_tech FOREIGN KEY (technician_id) REFERENCES users(user_id) ON DELETE SET NULL,
    CONSTRAINT fk_maint_fault FOREIGN KEY (fault_id) REFERENCES fault_reports(fault_id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE maintenance_schedules (
    schedule_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    asset_id INT UNSIGNED NOT NULL,
    title VARCHAR(160) NOT NULL,
    frequency_days INT UNSIGNED DEFAULT 90,
    due_date DATE NOT NULL,
    status ENUM('scheduled','completed','overdue','cancelled') NOT NULL DEFAULT 'scheduled',
    notes VARCHAR(255) DEFAULT NULL,
    created_by INT UNSIGNED DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_sched_asset FOREIGN KEY (asset_id) REFERENCES assets(asset_id) ON DELETE CASCADE,
    CONSTRAINT fk_sched_user FOREIGN KEY (created_by) REFERENCES users(user_id) ON DELETE SET NULL
) ENGINE=InnoDB;

ALTER TABLE maintenance_records
    ADD CONSTRAINT fk_maint_schedule FOREIGN KEY (schedule_id) REFERENCES maintenance_schedules(schedule_id) ON DELETE SET NULL;

CREATE TABLE warranties (
    warranty_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    asset_id INT UNSIGNED NOT NULL,
    provider VARCHAR(160) NOT NULL,
    start_date DATE NOT NULL,
    expiry_date DATE NOT NULL,
    coverage_notes VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_warranty_asset FOREIGN KEY (asset_id) REFERENCES assets(asset_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE audit_logs (
    log_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED DEFAULT NULL,
    action VARCHAR(80) NOT NULL,
    entity_type VARCHAR(80) NOT NULL,
    entity_id INT UNSIGNED DEFAULT NULL,
    details TEXT DEFAULT NULL,
    ip_address VARCHAR(45) DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_audit_user FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE INDEX idx_assets_status ON assets(status);
CREATE INDEX idx_faults_status ON fault_reports(status);
CREATE INDEX idx_schedules_due ON maintenance_schedules(due_date, status);
CREATE INDEX idx_warranties_expiry ON warranties(expiry_date);
