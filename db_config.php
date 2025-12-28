<?php
// Database Connection Configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'atm_management');

// Create connection
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS);

// Check connection
if ($conn->connect_error) {
    die(json_encode(['success' => false, 'message' => 'Database connection failed: ' . $conn->connect_error]));
}

// Select database (create if not exists)
if (!$conn->select_db(DB_NAME)) {
    // Database doesn't exist, create it
    $sql = "CREATE DATABASE " . DB_NAME;
    if ($conn->query($sql) === TRUE) {
        $conn->select_db(DB_NAME);
    } else {
        die(json_encode(['success' => false, 'message' => 'Failed to create database']));
    }
}

// Set charset to utf8
$conn->set_charset("utf8");

// Create tables if they don't exist
$conn->query("CREATE TABLE IF NOT EXISTS accounts (
    account_number VARCHAR(50) PRIMARY KEY,
    pin VARCHAR(255) NOT NULL,
    customer_name VARCHAR(100) NOT NULL,
    email VARCHAR(100),
    balance DECIMAL(15, 2) NOT NULL DEFAULT 0.00,
    created_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_email (email)
)");

$conn->query("CREATE TABLE IF NOT EXISTS transactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    account_number VARCHAR(50) NOT NULL,
    transaction_type VARCHAR(50) NOT NULL,
    amount DECIMAL(15, 2) NOT NULL,
    recipient_account VARCHAR(50),
    transaction_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (account_number) REFERENCES accounts(account_number)
)");

// Insert demo accounts if table is empty
$result = $conn->query("SELECT COUNT(*) as count FROM accounts");
$row = $result->fetch_assoc();
if ($row['count'] == 0) {
    $conn->query("INSERT INTO accounts (account_number, pin, customer_name, balance) VALUES ('1001', '1234', 'John Doe', 5000.00)");
    $conn->query("INSERT INTO accounts (account_number, pin, customer_name, balance) VALUES ('1002', '5678', 'Jane Smith', 8000.00)");
    $conn->query("INSERT INTO accounts (account_number, pin, customer_name, balance) VALUES ('1003', '9999', 'Mike Johnson', 12000.00)");
    
    // Insert sample transactions
    $conn->query("INSERT INTO transactions (account_number, transaction_type, amount, transaction_date) VALUES ('1001', 'deposit', 1000.00, NOW() - INTERVAL 2 DAY)");
    $conn->query("INSERT INTO transactions (account_number, transaction_type, amount, transaction_date) VALUES ('1001', 'withdraw', 500.00, NOW() - INTERVAL 1 DAY)");
}
?>
