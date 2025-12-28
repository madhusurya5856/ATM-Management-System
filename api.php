<?php
// Ensure API always returns JSON and doesn't expose raw PHP/HTML errors to the client
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Log PHP errors to a file and disable displaying them as HTML
ini_set('display_errors', '0');
ini_set('log_errors', '1');
ini_set('error_log', __DIR__ . '/php_errors.log');
error_reporting(E_ALL);

// Convert PHP errors/exceptions into JSON responses so frontend won't get HTML
set_exception_handler(function($e){
    http_response_code(500);
    error_log($e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Server error']);
    exit;
});

set_error_handler(function($errno, $errstr, $errfile, $errline){
    http_response_code(500);
    error_log("PHP Error [$errno] $errstr in $errfile on line $errline");
    echo json_encode(['success' => false, 'message' => 'Server error']);
    exit;
});

// Start session BEFORE database operations
session_start();

require_once 'db_config.php';

$action = $_GET['action'] ?? $_POST['action'] ?? '';

switch($action) {
    case 'login':
        login();
        break;
    case 'signup':
        signup();
        break;
    case 'getBalance':
        getBalance();
        break;
    case 'withdraw':
        withdraw();
        break;
    case 'deposit':
        deposit();
        break;
    case 'transfer':
        transfer();
        break;
    case 'getHistory':
        getHistory();
        break;
    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
}

function login() {
    global $conn;
    
    $accountNumber = $_POST['accountNumber'] ?? '';
    $pin = $_POST['pin'] ?? '';
    
    if (empty($accountNumber) || empty($pin)) {
        echo json_encode(['success' => false, 'message' => 'Account number and PIN required']);
        return;
    }
    
    $stmt = $conn->prepare("SELECT account_number, customer_name, balance, pin FROM accounts WHERE account_number = ?");
    $stmt->bind_param("s", $accountNumber);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();
        if ($user['pin'] === $pin) {
            $_SESSION['user'] = $accountNumber;
            echo json_encode([
                'success' => true,
                'message' => 'Login successful',
                'user' => [
                    'accountNumber' => $user['account_number'],
                    'name' => $user['customer_name'],
                    'balance' => (float)$user['balance']
                ]
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Invalid PIN']);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Account not found']);
    }
    
    $stmt->close();
}

function signup() {
    global $conn;
    
    $fullName = $_POST['fullName'] ?? '';
    $email = $_POST['email'] ?? '';
    $pin = $_POST['pin'] ?? '';
    $confirmPin = $_POST['confirmPin'] ?? '';
    $initialDeposit = (float)($_POST['initialDeposit'] ?? 0);
    
    // Validate inputs
    if (empty($fullName) || empty($email) || empty($pin) || empty($confirmPin)) {
        echo json_encode(['success' => false, 'message' => 'All fields are required']);
        return;
    }
    
    if ($pin !== $confirmPin) {
        echo json_encode(['success' => false, 'message' => 'PINs do not match']);
        return;
    }
    
    if (strlen($pin) !== 4 || !ctype_digit($pin)) {
        echo json_encode(['success' => false, 'message' => 'PIN must be exactly 4 digits']);
        return;
    }
    
    if ($initialDeposit < 0) {
        echo json_encode(['success' => false, 'message' => 'Initial deposit cannot be negative']);
        return;
    }
    
    // Generate unique account number (ACC + timestamp + random)
    $accountNumber = 'ACC' . time() . mt_rand(100, 999);
    
    // Insert new account
    $stmt = $conn->prepare("INSERT INTO accounts (account_number, customer_name, email, pin, balance) VALUES (?, ?, ?, ?, ?)");
    
    if (!$stmt) {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $conn->error]);
        return;
    }
    
    $stmt->bind_param("ssssd", $accountNumber, $fullName, $email, $pin, $initialDeposit);
    
    if ($stmt->execute()) {
        // Record initial deposit if any
        if ($initialDeposit > 0) {
            $transactionStmt = $conn->prepare("INSERT INTO transactions (account_number, transaction_type, amount) VALUES (?, 'initial_deposit', ?)");
            $transactionStmt->bind_param("sd", $accountNumber, $initialDeposit);
            $transactionStmt->execute();
            $transactionStmt->close();
        }
        
        echo json_encode([
            'success' => true,
            'message' => 'Account created successfully',
            'accountNumber' => $accountNumber,
            'user' => [
                'accountNumber' => $accountNumber,
                'name' => $fullName,
                'balance' => $initialDeposit
            ]
        ]);
    } else {
        if ($conn->errno === 1062) {
            echo json_encode(['success' => false, 'message' => 'Email already registered']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Account creation failed: ' . $stmt->error]);
        }
    }
    
    $stmt->close();
}

function getBalance() {
    global $conn;
    
    if (!isset($_SESSION['user'])) {
        echo json_encode(['success' => false, 'message' => 'Not authenticated']);
        return;
    }
    
    $accountNumber = $_SESSION['user'];
    $stmt = $conn->prepare("SELECT balance FROM accounts WHERE account_number = ?");
    $stmt->bind_param("s", $accountNumber);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();
        echo json_encode([
            'success' => true,
            'balance' => (float)$user['balance']
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Account not found']);
    }
    
    $stmt->close();
}

function withdraw() {
    global $conn;
    
    if (!isset($_SESSION['user'])) {
        echo json_encode(['success' => false, 'message' => 'Not authenticated']);
        return;
    }
    
    $accountNumber = $_SESSION['user'];
    $amount = (float)($_POST['amount'] ?? 0);
    
    if ($amount <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid amount']);
        return;
    }
    
    // Check balance
    $stmt = $conn->prepare("SELECT balance FROM accounts WHERE account_number = ?");
    $stmt->bind_param("s", $accountNumber);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    
    if ((float)$user['balance'] < $amount) {
        echo json_encode(['success' => false, 'message' => 'Insufficient balance']);
        return;
    }
    
    // Deduct amount
    $stmt = $conn->prepare("UPDATE accounts SET balance = balance - ? WHERE account_number = ?");
    $stmt->bind_param("ds", $amount, $accountNumber);
    
    if ($stmt->execute()) {
        // Record transaction
        $transactionStmt = $conn->prepare("INSERT INTO transactions (account_number, transaction_type, amount) VALUES (?, 'withdraw', ?)");
        $transactionStmt->bind_param("sd", $accountNumber, $amount);
        $transactionStmt->execute();
        
        echo json_encode(['success' => true, 'message' => 'Withdrawal successful', 'newBalance' => (float)$user['balance'] - $amount]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Withdrawal failed']);
    }
    
    $stmt->close();
}

function deposit() {
    global $conn;
    
    if (!isset($_SESSION['user'])) {
        echo json_encode(['success' => false, 'message' => 'Not authenticated']);
        return;
    }
    
    $accountNumber = $_SESSION['user'];
    $amount = (float)($_POST['amount'] ?? 0);
    
    if ($amount <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid amount']);
        return;
    }
    
    // Get current balance
    $stmt = $conn->prepare("SELECT balance FROM accounts WHERE account_number = ?");
    $stmt->bind_param("s", $accountNumber);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    
    // Add amount
    $stmt = $conn->prepare("UPDATE accounts SET balance = balance + ? WHERE account_number = ?");
    $stmt->bind_param("ds", $amount, $accountNumber);
    
    if ($stmt->execute()) {
        // Record transaction
        $transactionStmt = $conn->prepare("INSERT INTO transactions (account_number, transaction_type, amount) VALUES (?, 'deposit', ?)");
        $transactionStmt->bind_param("sd", $accountNumber, $amount);
        $transactionStmt->execute();
        
        echo json_encode(['success' => true, 'message' => 'Deposit successful', 'newBalance' => (float)$user['balance'] + $amount]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Deposit failed']);
    }
    
    $stmt->close();
}

function transfer() {
    global $conn;
    
    if (!isset($_SESSION['user'])) {
        echo json_encode(['success' => false, 'message' => 'Not authenticated']);
        return;
    }
    
    $senderAccount = $_SESSION['user'];
    $recipientAccount = $_POST['recipientAccount'] ?? '';
    $amount = (float)($_POST['amount'] ?? 0);
    
    if (empty($recipientAccount) || $amount <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid recipient or amount']);
        return;
    }
    
    if ($senderAccount === $recipientAccount) {
        echo json_encode(['success' => false, 'message' => 'Cannot transfer to own account']);
        return;
    }
    
    // Check if recipient exists
    $stmt = $conn->prepare("SELECT account_number FROM accounts WHERE account_number = ?");
    $stmt->bind_param("s", $recipientAccount);
    $stmt->execute();
    if ($stmt->get_result()->num_rows === 0) {
        echo json_encode(['success' => false, 'message' => 'Recipient account not found']);
        return;
    }
    
    // Check sender balance
    $stmt = $conn->prepare("SELECT balance FROM accounts WHERE account_number = ?");
    $stmt->bind_param("s", $senderAccount);
    $stmt->execute();
    $result = $stmt->get_result();
    $sender = $result->fetch_assoc();
    
    if ((float)$sender['balance'] < $amount) {
        echo json_encode(['success' => false, 'message' => 'Insufficient balance']);
        return;
    }
    
    // Start transaction
    $conn->begin_transaction();
    
    try {
        // Deduct from sender
        $stmt = $conn->prepare("UPDATE accounts SET balance = balance - ? WHERE account_number = ?");
        $stmt->bind_param("ds", $amount, $senderAccount);
        $stmt->execute();
        
        // Add to recipient
        $stmt = $conn->prepare("UPDATE accounts SET balance = balance + ? WHERE account_number = ?");
        $stmt->bind_param("ds", $amount, $recipientAccount);
        $stmt->execute();
        
        // Record sender transaction
        $stmt = $conn->prepare("INSERT INTO transactions (account_number, transaction_type, amount, recipient_account) VALUES (?, 'transfer', ?, ?)");
        $stmt->bind_param("sds", $senderAccount, $amount, $recipientAccount);
        $stmt->execute();
        
        // Record recipient transaction
        $stmt = $conn->prepare("INSERT INTO transactions (account_number, transaction_type, amount, recipient_account) VALUES (?, 'transfer_received', ?, ?)");
        $stmt->bind_param("sds", $recipientAccount, $amount, $senderAccount);
        $stmt->execute();
        
        $conn->commit();
        
        echo json_encode(['success' => true, 'message' => 'Transfer successful', 'newBalance' => (float)$sender['balance'] - $amount]);
    } catch (Exception $e) {
        $conn->rollback();
        echo json_encode(['success' => false, 'message' => 'Transfer failed: ' . $e->getMessage()]);
    }
}

function getHistory() {
    global $conn;
    
    if (!isset($_SESSION['user'])) {
        echo json_encode(['success' => false, 'message' => 'Not authenticated']);
        return;
    }
    
    $accountNumber = $_SESSION['user'];
    
    $stmt = $conn->prepare("SELECT id, transaction_type, amount, recipient_account, transaction_date FROM transactions WHERE account_number = ? ORDER BY transaction_date DESC LIMIT 50");
    $stmt->bind_param("s", $accountNumber);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $transactions = [];
    while ($row = $result->fetch_assoc()) {
        $transactions[] = [
            'id' => $row['id'],
            'type' => $row['transaction_type'],
            'amount' => (float)$row['amount'],
            'recipientAccount' => $row['recipient_account'],
            'date' => $row['transaction_date']
        ];
    }
    
    echo json_encode(['success' => true, 'transactions' => $transactions]);
    
    $stmt->close();
}
?>
