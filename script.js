// API Base URL - Update this to match your XAMPP setup
const API_BASE = 'http://localhost/test/'; // Change 'test' to your folder name if different

// Current User Session
let currentUser = null;

// ===== AUTH SELECTION =====
function showLoginForm() {
    document.getElementById("authSelectionSection").classList.add("hidden");
    document.getElementById("loginSection").classList.remove("hidden");
}

function showSignupForm() {
    document.getElementById("authSelectionSection").classList.add("hidden");
    document.getElementById("signupSection").classList.remove("hidden");
}

function backToSelection() {
    document.getElementById("loginSection").classList.add("hidden");
    document.getElementById("signupSection").classList.add("hidden");
    document.getElementById("authSelectionSection").classList.remove("hidden");
    document.getElementById("signupMessage").classList.add("hidden");
}

// ===== SHOW DASHBOARD =====
function showDashboard() {
    document.getElementById("loginSection").classList.add("hidden");
    document.getElementById("dashboardSection").classList.remove("hidden");
    document.getElementById("customerName").textContent = currentUser.name;
    document.getElementById("displayAccount").textContent = currentUser.accountNumber;
    updateBalance();
    hideAllOperations();
    hideMessage();
}

// ===== UPDATE BALANCE DISPLAY =====
function updateBalance() {
    document.getElementById("balance").textContent = "$" + currentUser.balance.toFixed(2);
}

// ===== SHOW/HIDE OPERATIONS =====
function showOperation(operation) {
    hideAllOperations();
    
    if (operation === "withdraw") {
        document.getElementById("withdrawOp").classList.remove("hidden");
    } else if (operation === "deposit") {
        document.getElementById("depositOp").classList.remove("hidden");
    } else if (operation === "transfer") {
        document.getElementById("transferOp").classList.remove("hidden");
    } else if (operation === "history") {
        displayTransactionHistory();
        document.getElementById("historyOp").classList.remove("hidden");
    }
    
    hideMessage();
}

function hideOperation() {
    hideAllOperations();
}

function hideAllOperations() {
    document.getElementById("withdrawOp").classList.add("hidden");
    document.getElementById("depositOp").classList.add("hidden");
    document.getElementById("transferOp").classList.add("hidden");
    document.getElementById("historyOp").classList.add("hidden");
}

// ===== WITHDRAW =====
async function withdraw() {
    const amount = parseFloat(document.getElementById("withdrawAmount").value);
    
    if (!amount || amount <= 0) {
        showMessage("Please enter a valid amount", "error");
        return;
    }
    
    if (amount > currentUser.balance) {
        showMessage("Insufficient balance. Available: $" + currentUser.balance.toFixed(2), "error");
        return;
    }
    
    try {
        const formData = new FormData();
        formData.append('action', 'withdraw');
        formData.append('amount', amount);
        
        const response = await fetch(API_BASE + 'api.php', {
            method: 'POST',
            body: formData
        });
        
        const data = await response.json();
        
        if (data.success) {
            currentUser.balance = data.newBalance;
            updateBalance();
            document.getElementById("withdrawAmount").value = "";
            showMessage("Successfully withdrawn $" + amount.toFixed(2), "success");
            hideAllOperations();
        } else {
            showMessage(data.message, "error");
        }
    } catch (error) {
        showMessage("Connection error: " + error.message, "error");
    }
}

// ===== DEPOSIT =====
async function deposit() {
    const amount = parseFloat(document.getElementById("depositAmount").value);
    
    if (!amount || amount <= 0) {
        showMessage("Please enter a valid amount", "error");
        return;
    }
    
    try {
        const formData = new FormData();
        formData.append('action', 'deposit');
        formData.append('amount', amount);
        
        const response = await fetch(API_BASE + 'api.php', {
            method: 'POST',
            body: formData
        });
        
        const data = await response.json();
        
        if (data.success) {
            currentUser.balance = data.newBalance;
            updateBalance();
            document.getElementById("depositAmount").value = "";
            showMessage("Successfully deposited $" + amount.toFixed(2), "success");
            hideAllOperations();
        } else {
            showMessage(data.message, "error");
        }
    } catch (error) {
        showMessage("Connection error: " + error.message, "error");
    }
}

// ===== TRANSFER =====
async function transfer() {
    const recipientAccount = document.getElementById("transferAccount").value;
    const amount = parseFloat(document.getElementById("transferAmount").value);
    
    if (!amount || amount <= 0) {
        showMessage("Please enter a valid amount", "error");
        return;
    }
    
    if (!recipientAccount) {
        showMessage("Please enter recipient account number", "error");
        return;
    }
    
    if (amount > currentUser.balance) {
        showMessage("Insufficient balance", "error");
        return;
    }
    
    if (recipientAccount === currentUser.accountNumber) {
        showMessage("Cannot transfer to your own account", "error");
        return;
    }
    
    try {
        const formData = new FormData();
        formData.append('action', 'transfer');
        formData.append('recipientAccount', recipientAccount);
        formData.append('amount', amount);
        
        const response = await fetch(API_BASE + 'api.php', {
            method: 'POST',
            body: formData
        });
        
        const data = await response.json();
        
        if (data.success) {
            currentUser.balance = data.newBalance;
            updateBalance();
            document.getElementById("transferAccount").value = "";
            document.getElementById("transferAmount").value = "";
            showMessage("Successfully transferred $" + amount.toFixed(2) + " to account " + recipientAccount, "success");
            hideAllOperations();
        } else {
            showMessage(data.message, "error");
        }
    } catch (error) {
        showMessage("Connection error: " + error.message, "error");
    }
}

// ===== TRANSACTION HISTORY =====
async function displayTransactionHistory() {
    const historyList = document.getElementById("transactionList");
    historyList.innerHTML = "<p style='text-align: center; color: #999;'>Loading...</p>";
    
    try {
        const response = await fetch(API_BASE + 'api.php?action=getHistory');
        const data = await response.json();
        
        if (data.success) {
            if (data.transactions.length === 0) {
                historyList.innerHTML = "<p style='text-align: center; color: #999;'>No transactions yet</p>";
                return;
            }
            
            historyList.innerHTML = "";
            data.transactions.forEach(transaction => {
                const transactionDiv = document.createElement("div");
                transactionDiv.className = "transaction-item";
                
                let html = `<p><strong>${transaction.type.toUpperCase()}</strong></p>
                           <p class="transaction-date">${formatDate(transaction.date)}</p>`;
                
                if (transaction.type === "withdraw") {
                    html += `<p class="transaction-amount amount-withdraw">-$${transaction.amount.toFixed(2)}</p>`;
                } else if (transaction.type === "deposit") {
                    html += `<p class="transaction-amount amount-deposit">+$${transaction.amount.toFixed(2)}</p>`;
                } else if (transaction.type === "transfer") {
                    if (transaction.recipientAccount) {
                        html += `<p>To: ${transaction.recipientAccount}</p>`;
                        html += `<p class="transaction-amount amount-transfer">-$${transaction.amount.toFixed(2)}</p>`;
                    }
                } else if (transaction.type === "transfer_received") {
                    if (transaction.recipientAccount) {
                        html += `<p>From: ${transaction.recipientAccount}</p>`;
                        html += `<p class="transaction-amount amount-deposit">+$${transaction.amount.toFixed(2)}</p>`;
                    }
                }
                
                transactionDiv.innerHTML = html;
                historyList.appendChild(transactionDiv);
            });
        } else {
            historyList.innerHTML = "<p style='text-align: center; color: #999;'>Failed to load history</p>";
        }
    } catch (error) {
        historyList.innerHTML = "<p style='text-align: center; color: red;'>Error: " + error.message + "</p>";
    }
}

// ===== MESSAGE DISPLAY =====
function showMessage(text, type) {
    const messageDiv = document.getElementById("message");
    messageDiv.textContent = text;
    messageDiv.className = `message ${type}`;
}

function hideMessage() {
    document.getElementById("message").classList.add("hidden");
}

// ===== UTILITY =====
function formatDate(dateString) {
    const date = new Date(dateString);
    const year = date.getFullYear();
    const month = String(date.getMonth() + 1).padStart(2, '0');
    const day = String(date.getDate()).padStart(2, '0');
    const hours = String(date.getHours()).padStart(2, '0');
    const minutes = String(date.getMinutes()).padStart(2, '0');
    
    return `${year}-${month}-${day} ${hours}:${minutes}`;
}

// Wait for DOM to be ready
document.addEventListener('DOMContentLoaded', function() {
    
    // ===== LOGIN =====
    document.getElementById("loginForm").addEventListener("submit", async function(e) {
        e.preventDefault();
        
        const accountNumber = document.getElementById("accountNumber").value;
        const pin = document.getElementById("pin").value;
        
        try {
            const formData = new FormData();
            formData.append('action', 'login');
            formData.append('accountNumber', accountNumber);
            formData.append('pin', pin);
            
            const response = await fetch(API_BASE + 'api.php', {
                method: 'POST',
                body: formData
            });
            
            const data = await response.json();
            
            if (data.success) {
                currentUser = data.user;
                showDashboard();
                hideMessage();
            } else {
                showMessage(data.message, "error");
                document.getElementById("loginForm").reset();
            }
        } catch (error) {
            showMessage("Connection error: " + error.message, "error");
        }
    });

    // ===== SIGNUP =====
    document.getElementById("signupForm").addEventListener("submit", async function(e) {
        e.preventDefault();
        
        const fullName = document.getElementById("fullName").value;
        const email = document.getElementById("email").value;
        const pin = document.getElementById("signupPin").value;
        const confirmPin = document.getElementById("confirmPin").value;
        const initialDeposit = document.getElementById("initialDeposit").value;
        
        const signupMessage = document.getElementById("signupMessage");
        
        try {
            const formData = new FormData();
            formData.append('action', 'signup');
            formData.append('fullName', fullName);
            formData.append('email', email);
            formData.append('pin', pin);
            formData.append('confirmPin', confirmPin);
            formData.append('initialDeposit', initialDeposit);
            
            const response = await fetch(API_BASE + 'api.php', {
                method: 'POST',
                body: formData
            });
            
            const data = await response.json();
            
            if (data.success) {
                signupMessage.className = 'message success';
                signupMessage.innerHTML = `<strong>Account Created Successfully!</strong><br>
                    Account Number: <strong>${data.accountNumber}</strong><br>
                    Please remember your account number and PIN.<br>
                    <button class="btn btn-primary" style="margin-top: 10px;" onclick="backToSelection()">Go to Login</button>`;
                signupMessage.classList.remove("hidden");
                document.getElementById("signupForm").reset();
            } else {
                signupMessage.className = 'message error';
                signupMessage.textContent = data.message;
                signupMessage.classList.remove("hidden");
            }
            hideMessage();
        } catch (error) {
            signupMessage.className = 'message error';
            signupMessage.textContent = "Connection error: " + error.message;
            signupMessage.classList.remove("hidden");
        }
    });

    // ===== LOGOUT =====
    document.getElementById("logoutBtn").addEventListener("click", function() {
        currentUser = null;
        document.getElementById("loginSection").classList.remove("hidden");
        document.getElementById("dashboardSection").classList.add("hidden");
        document.getElementById("loginForm").reset();
        hideMessage();
    });

}); // End of DOMContentLoaded event