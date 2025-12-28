-- ATM Management System Database
-- This SQL file creates the complete database structure for the ATM system

-- Create Database
CREATE DATABASE IF NOT EXISTS atm_management;
USE atm_management;

-- Create Accounts Table
CREATE TABLE IF NOT EXISTS accounts (
    account_number VARCHAR(50) PRIMARY KEY,
    pin VARCHAR(255) NOT NULL,
    customer_name VARCHAR(100) NOT NULL,
    email VARCHAR(100),
    balance DECIMAL(15, 2) NOT NULL DEFAULT 0.00,
    created_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create Transactions Table
CREATE TABLE IF NOT EXISTS transactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    account_number VARCHAR(50) NOT NULL,
    transaction_type VARCHAR(50) NOT NULL,
    amount DECIMAL(15, 2) NOT NULL,
    recipient_account VARCHAR(50),
    transaction_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (account_number) REFERENCES accounts(account_number) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert Sample Accounts
INSERT INTO accounts (account_number, pin, customer_name, balance) VALUES
('1001', '1234', 'Madhu surya', 5000.00),
('1002', '5678', 'Bhagavan', 8000.00),
('1003', '9999', 'mani', 12000.00);

-- Insert Sample Transactions
INSERT INTO transactions (account_number, transaction_type, amount, recipient_account, transaction_date) VALUES
('1001', 'deposit', 1000.00, NULL, DATE_SUB(NOW(), INTERVAL 2 DAY)),
('1001', 'withdraw', 500.00, NULL, DATE_SUB(NOW(), INTERVAL 1 DAY)),
('1002', 'withdraw', 200.00, NULL, DATE_SUB(NOW(), INTERVAL 5 DAY));

-- Create Index for faster queries
CREATE INDEX idx_account_date ON transactions(account_number, transaction_date);
