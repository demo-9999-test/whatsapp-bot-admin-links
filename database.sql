-- =====================================================
-- WhatBotPlus — 3-Entity Platform Database Schema
-- Entities: Admin, Credentials Generator, User
-- =====================================================

CREATE DATABASE IF NOT EXISTS sandesh_licenses CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE sandesh_licenses;

-- ─── Users / Accounts Table (Admin & Credentials Generator) ─────────
CREATE TABLE IF NOT EXISTS accounts (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    username      VARCHAR(100) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role          ENUM('admin', 'generator') NOT NULL DEFAULT 'generator',
    full_name     VARCHAR(150) DEFAULT '',
    email         VARCHAR(150) DEFAULT '',
    status        ENUM('active', 'disabled') DEFAULT 'active',
    created_at    DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- Seed Accounts:
-- Admin: username = admin, password = admin@sandesh2024
-- Generator: username = generator1, password = generator@123
INSERT INTO accounts (username, password_hash, role, full_name, email) VALUES
('admin', SHA2('admin@sandesh2024', 256), 'admin', 'System Administrator', 'admin@WhatBotPlus.com'),
('generator1', SHA2('generator@123', 256), 'generator', 'Reseller Partner 1', 'reseller1@WhatBotPlus.com')
ON DUPLICATE KEY UPDATE username=username;

-- ─── Licenses Table ────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS licenses (
    id                INT AUTO_INCREMENT PRIMARY KEY,
    license_key       VARCHAR(50)  NOT NULL UNIQUE,
    customer_name     VARCHAR(200) NOT NULL,
    customer_email    VARCHAR(200) DEFAULT '',
    customer_phone    VARCHAR(50)  DEFAULT '',
    generated_by_id   INT DEFAULT NULL,
    generated_by_type ENUM('admin', 'generator') NOT NULL DEFAULT 'generator',
    approval_status   ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
    approved_at       DATETIME DEFAULT NULL,
    approved_by_id    INT DEFAULT NULL,
    status            ENUM('pending', 'approved', 'active', 'expired', 'deactivated', 'rejected') NOT NULL DEFAULT 'pending',
    machine_id        VARCHAR(100) DEFAULT NULL,
    max_activations   INT NOT NULL DEFAULT 1,
    activation_count  INT NOT NULL DEFAULT 0,
    created_at        DATETIME DEFAULT CURRENT_TIMESTAMP,
    activated_at      DATETIME DEFAULT NULL,
    expiry_date       DATETIME DEFAULT NULL,
    notes             TEXT DEFAULT NULL,
    FOREIGN KEY (generated_by_id) REFERENCES accounts(id) ON DELETE SET NULL
);

-- ─── Activation Logs Table ─────────────────────────────────────────
CREATE TABLE IF NOT EXISTS activation_logs (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    license_id    INT NOT NULL,
    machine_id    VARCHAR(100) NOT NULL,
    ip_address    VARCHAR(50)  DEFAULT '',
    app_version   VARCHAR(50)  DEFAULT '',
    action        ENUM('activate','validate','reject') DEFAULT 'activate',
    message       VARCHAR(500) DEFAULT '',
    activated_at  DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (license_id) REFERENCES licenses(id) ON DELETE CASCADE
);

-- ─── Extracted Numbers Table (Synced to Admin & Google Sheets) ─────
CREATE TABLE IF NOT EXISTS extracted_numbers (
    id               INT AUTO_INCREMENT PRIMARY KEY,
    license_key      VARCHAR(50) DEFAULT '',
    user_name        VARCHAR(200) DEFAULT '',
    phone_number     VARCHAR(50) NOT NULL,
    contact_name     VARCHAR(200) DEFAULT '',
    source           VARCHAR(100) DEFAULT 'extractor',
    group_name       VARCHAR(250) DEFAULT '',
    extracted_at     DATETIME DEFAULT CURRENT_TIMESTAMP,
    synced_to_sheets TINYINT(1) DEFAULT 0
);

-- ─── System Settings Table (Google Sheets Webhook, etc.) ────────────
CREATE TABLE IF NOT EXISTS system_settings (
    setting_key   VARCHAR(100) PRIMARY KEY,
    setting_value TEXT DEFAULT NULL
);

-- Seed default settings
INSERT INTO system_settings (setting_key, setting_value) VALUES
('google_sheets_webhook_url', ''),
('auto_sync_sheets', '1')
ON DUPLICATE KEY UPDATE setting_key=setting_key;

-- ─── Sample Test License ────────────────────────────────────────────
INSERT INTO licenses (license_key, customer_name, customer_email, customer_phone, generated_by_type, approval_status, status, created_at)
VALUES
('SSP-TEST-PENDING-01', 'Sample Customer', 'user@test.com', '+919876543210', 'generator', 'pending', 'pending', NOW())
ON DUPLICATE KEY UPDATE license_key=license_key;
