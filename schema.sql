
-- =============================================
-- HearthLedger Database Schema
-- MySQL 8+ / MariaDB Compatible
-- =============================================

CREATE DATABASE IF NOT EXISTS subscription_tracker
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE subscription_tracker;

-- =============================================
-- RESET EXISTING TABLES
-- =============================================

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS payment_history;
DROP TABLE IF EXISTS autopay_settings;
DROP TABLE IF EXISTS utility_bills;
DROP TABLE IF EXISTS subscriptions;
DROP TABLE IF EXISTS users;

SET FOREIGN_KEY_CHECKS = 1;

-- =============================================
-- 1. USERS TABLE
-- =============================================

CREATE TABLE users (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(150) NOT NULL UNIQUE,
    phone VARCHAR(20) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- =============================================
-- 2. SUBSCRIPTIONS TABLE
-- =============================================

CREATE TABLE subscriptions (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    name VARCHAR(120) NOT NULL,
    category VARCHAR(60) NOT NULL,
    amount DECIMAL(10,2) NOT NULL,

    billing_cycle ENUM('Monthly','Yearly')
        NOT NULL DEFAULT 'Monthly',

    next_renewal_date DATE NOT NULL,

    payment_method VARCHAR(40)
        NOT NULL DEFAULT 'UPI',

    status ENUM('Active','Paused')
        NOT NULL DEFAULT 'Active',

    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_subscriptions_user
        FOREIGN KEY (user_id)
        REFERENCES users(id)
        ON DELETE CASCADE,

    CONSTRAINT chk_subscription_amount
        CHECK (amount > 0),

    INDEX idx_sub_user_status (user_id, status),
    INDEX idx_sub_renewal (user_id, next_renewal_date)

) ENGINE=InnoDB;

-- =============================================
-- 3. UTILITY BILLS TABLE
-- =============================================

CREATE TABLE utility_bills (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,

    bill_type VARCHAR(60) NOT NULL,
    provider_name VARCHAR(120) NOT NULL,

    billing_month DATE NOT NULL
        COMMENT 'Store the first day of the billing month',

    amount DECIMAL(10,2) NOT NULL,
    due_date DATE NOT NULL,

    status ENUM('Paid','Unpaid')
        NOT NULL DEFAULT 'Unpaid',

    payment_method VARCHAR(40)
        NOT NULL DEFAULT 'UPI',

    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_bills_user
        FOREIGN KEY (user_id)
        REFERENCES users(id)
        ON DELETE CASCADE,

    CONSTRAINT chk_bill_amount
        CHECK (amount > 0),

    INDEX idx_bills_user_month (user_id, billing_month),
    INDEX idx_bills_due_status (user_id, due_date, status)

) ENGINE=InnoDB;

-- =============================================
-- 4. AUTOPAY SETTINGS TABLE
-- =============================================

CREATE TABLE autopay_settings (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    user_id BIGINT UNSIGNED NOT NULL,
    subscription_id BIGINT UNSIGNED NOT NULL,

    customer_name VARCHAR(120) NOT NULL,
    customer_email VARCHAR(150) NOT NULL,

    provider_name VARCHAR(120) NOT NULL,
    provider_account_id VARCHAR(150) NOT NULL,

    payment_method VARCHAR(50) NOT NULL,

    status VARCHAR(30) NOT NULL DEFAULT 'Active',

    consent_at DATETIME DEFAULT NULL,
    next_charge_date DATE DEFAULT NULL,

    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    updated_at TIMESTAMP NOT NULL
        DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    UNIQUE KEY unique_subscription (subscription_id),

    CONSTRAINT fk_autopay_user
        FOREIGN KEY (user_id)
        REFERENCES users(id)
        ON DELETE CASCADE,

    CONSTRAINT fk_autopay_subscription
        FOREIGN KEY (subscription_id)
        REFERENCES subscriptions(id)
        ON DELETE CASCADE

) ENGINE=InnoDB;

-- =============================================
-- 5. PAYMENT HISTORY TABLE
-- =============================================

CREATE TABLE payment_history (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    user_id BIGINT UNSIGNED NOT NULL,
    subscription_id BIGINT UNSIGNED NULL,
    utility_bill_id BIGINT UNSIGNED NULL,

    payment_type ENUM('Subscription','Utility bill')
        NOT NULL,

    item_name VARCHAR(180) NOT NULL,
    category VARCHAR(60) NOT NULL,

    amount DECIMAL(10,2) NOT NULL,
    payment_date DATE NOT NULL,
    payment_method VARCHAR(40) NOT NULL,

    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_history_user
        FOREIGN KEY (user_id)
        REFERENCES users(id)
        ON DELETE CASCADE,

    CONSTRAINT fk_history_subscription
        FOREIGN KEY (subscription_id)
        REFERENCES subscriptions(id)
        ON DELETE CASCADE,

    CONSTRAINT fk_history_bill
        FOREIGN KEY (utility_bill_id)
        REFERENCES utility_bills(id)
        ON DELETE CASCADE,

    CONSTRAINT chk_history_amount
        CHECK (amount > 0),

    INDEX idx_history_user_date (user_id, payment_date),
    INDEX idx_history_type (user_id, payment_type),
    INDEX idx_history_method (user_id, payment_method)

) ENGINE=InnoDB;

-- =============================================
-- DEMO ACCOUNT
-- Username: demo
-- Email: demo@example.com
-- Password: password
-- =============================================

INSERT INTO users
(id, full_name, username, email, phone, password_hash)
VALUES
(
    1,
    'Aarav Sharma',
    'demo',
    'demo@example.com',
    '9876543210',
    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'
);

-- =============================================
-- DEMO SUBSCRIPTIONS
-- =============================================

INSERT INTO subscriptions
(
    user_id,
    name,
    category,
    amount,
    billing_cycle,
    next_renewal_date,
    payment_method,
    status
)
VALUES
(1, 'StreamFlix', 'Entertainment', 499.00, 'Monthly',
 DATE_ADD(CURDATE(), INTERVAL 4 DAY), 'UPI', 'Active'),

(1, 'CloudBox Storage', 'Cloud storage', 1199.00, 'Yearly',
 DATE_ADD(CURDATE(), INTERVAL 18 DAY), 'Credit Card', 'Active'),

(1, 'LearnPlus', 'Education', 299.00, 'Monthly',
 DATE_ADD(CURDATE(), INTERVAL 12 DAY), 'UPI', 'Active'),

(1, 'FitClub', 'Fitness', 799.00, 'Monthly',
 DATE_ADD(CURDATE(), INTERVAL 2 DAY), 'Debit Card', 'Paused');

-- =============================================
-- DEMO UTILITY BILLS
-- =============================================

INSERT INTO utility_bills
(
    user_id,
    bill_type,
    provider_name,
    billing_month,
    amount,
    due_date,
    status,
    payment_method
)
VALUES
(1, 'Electricity', 'MSEDCL',
 DATE_FORMAT(CURDATE(), '%Y-%m-01'),
 1480.50, DATE_ADD(CURDATE(), INTERVAL 3 DAY),
 'Unpaid', 'UPI'),

(1, 'Water', 'Municipal Corporation',
 DATE_FORMAT(CURDATE(), '%Y-%m-01'),
 325.00, DATE_ADD(CURDATE(), INTERVAL 9 DAY),
 'Unpaid', 'UPI'),

(1, 'Wi-Fi', 'Airtel Xstream',
 DATE_FORMAT(CURDATE(), '%Y-%m-01'),
 999.00, DATE_SUB(CURDATE(), INTERVAL 5 DAY),
 'Unpaid', 'Credit Card'),

(1, 'Gas', 'Mahanagar Gas',
 DATE_FORMAT(CURDATE(), '%Y-%m-01'),
 760.00, DATE_SUB(CURDATE(), INTERVAL 2 DAY),
 'Paid', 'UPI');

-- =============================================
-- DEMO PAYMENT HISTORY
-- =============================================

INSERT INTO payment_history
(
    user_id,
    utility_bill_id,
    payment_type,
    item_name,
    category,
    amount,
    payment_date,
    payment_method
)
SELECT
    user_id,
    id,
    'Utility bill',
    CONCAT(bill_type, ' - ', provider_name),
    bill_type,
    amount,
    CURDATE(),
    payment_method
FROM utility_bills
WHERE user_id = 1
AND status = 'Paid';

-- =============================================
-- END OF HEARTHLEDGER DATABASE SCHEMA
-- =============================================
