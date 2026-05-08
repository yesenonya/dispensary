<?php
/**
 * Quick Admin Fix
 * 
 * This script immediately creates/fixes admin login credentials.
 */

require_once 'config.php';

// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Initialize database connection
$database = new Database();
$pdo = $database->getConnection();

if (!$pdo) {
    die("Database connection failed. Please check your database configuration.");
}

echo "<h2>🔧 Quick Admin Fix</h2>";
echo "<style>body{font-family:Arial,sans-serif;max-width:800px;margin:50px auto;padding:20px;background:#f5f5f5;}
      .info{background:white;padding:20px;border-radius:8px;margin:10px 0;box-shadow:0 2px 5px rgba(0,0,0,0.1);}
      .success{color:#28a745;font-weight:bold;}
      .warning{color:#ff9800;font-weight:bold;}
      .error{color:#dc3545;font-weight:bold;}
      .code{background:#f8f9fa;padding:15px;border-radius:4px;font-family:monospace;margin:15px 0;border-left:4px solid #1D9E75;}
      .btn{background:#1D9E75;color:white;padding:12px 24px;text-decoration:none;border-radius:5px;font-weight:bold;display:inline-block;margin:10px 5px;}
      .btn:hover{background:#0F6E56;}
      .btn-red{background:#dc3545;}
      .btn-red:hover{background:#c82333;}</style>";

try {
    // Check if users table exists
    $stmt = $pdo->query("SHOW TABLES LIKE 'users'");
    if ($stmt->rowCount() === 0) {
        echo "<div class='info'>
                <strong>❌ Users table not found</strong><br>
                <span class='error'>Creating users table...</span>
              </div>";
        
        $create_table = "CREATE TABLE users (
            id INT AUTO_INCREMENT PRIMARY KEY,
            username VARCHAR(50) UNIQUE NOT NULL,
            pin VARCHAR(255) NOT NULL,
            full_name VARCHAR(100) NOT NULL,
            role VARCHAR(20) DEFAULT 'Staff',
            initials VARCHAR(5),
            is_active TINYINT(1) DEFAULT 1,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )";
        $pdo->exec($create_table);
        echo "<div class='info'><span class='success'>✅ Users table created</span></div>";
    }
    
    // Delete all existing admin users to avoid conflicts
    $stmt = $pdo->prepare("DELETE FROM users WHERE role = 'Admin'");
    $stmt->execute();
    $deleted_count = $stmt->rowCount();
    
    if ($deleted_count > 0) {
        echo "<div class='info'>
                <strong>🗑️ Cleaned up existing admin accounts</strong><br>
                <span class='warning'>Removed $deleted_count admin user(s)</span>
              </div>";
    }
    
    // Create new admin with simple credentials
    $username = "admin";
    $pin = "1234";
    $full_name = "System Administrator";
    $hashed_pin = password_hash($pin, PASSWORD_DEFAULT);
    $initials = "SA";
    
    $stmt = $pdo->prepare("INSERT INTO users (username, pin, full_name, role, initials, is_active) VALUES (?, ?, ?, 'Admin', ?, 1)");
    $stmt->execute([$username, $hashed_pin, $full_name, $initials]);
    
    echo "<div class='info'>
            <strong>✅ New Admin Account Created</strong><br>
            <span class='success'>
                Username: <strong>$username</strong><br>
                PIN: <strong>$pin</strong><br>
                Full Name: <strong>$full_name</strong>
            </span>
          </div>";
    
    echo "<div class='code'>
            <strong>🔑 Use These Credentials to Login:</strong><br>
            Username: <strong>$username</strong><br>
            PIN: <strong>$pin</strong>
          </div>";
    
    // Verify the admin was created
    $stmt = $pdo->prepare("SELECT id, username, full_name, role, is_active FROM users WHERE username = ? AND role = 'Admin'");
    $stmt->execute([$username]);
    $admin_check = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($admin_check) {
        echo "<div class='info'>
                <strong>✅ Admin Account Verified</strong><br>
                <span class='success'>
                    ID: {$admin_check['id']}<br>
                    Username: {$admin_check['username']}<br>
                    Role: {$admin_check['role']}<br>
                    Active: " . ($admin_check['is_active'] ? 'Yes' : 'No') . "
                </span>
              </div>";
    }
    
    echo "<div class='info'>
            <h3>🎯 Next Steps:</h3>
            <ol>
                <li>Go to the login page using the button below</li>
                <li>Enter username: <strong>$username</strong></li>
                <li>Enter PIN: <strong>$pin</strong></li>
                <li>Select role: <strong>Admin</strong></li>
                <li>Click login</li>
            </ol>
          </div>";
    
    echo "<div style='text-align:center;margin:30px 0;'>
            <a href='login.php' class='btn'>🔐 Go to Login Page</a>
            <a href='index.php' class='btn'>🏠 Go to Dashboard</a>
            <a href='check_admin.php' class='btn btn-red'>👤 Check All Users</a>
          </div>";
    
    // Test PIN verification
    echo "<h3>🧪 PIN Verification Test:</h3>";
    $stmt = $pdo->prepare("SELECT pin FROM users WHERE username = ? AND role = 'Admin'");
    $stmt->execute([$username]);
    $stored_pin = $stmt->fetchColumn();
    
    if ($stored_pin && password_verify($pin, $stored_pin)) {
        echo "<div class='info'><span class='success'>✅ PIN verification test PASSED</span></div>";
    } else {
        echo "<div class='info'><span class='error'>❌ PIN verification test FAILED</span></div>";
    }
    
} catch (Exception $e) {
    echo "<div class='info'>
            <strong>❌ Error</strong><br>
            <span class='error'>" . htmlspecialchars($e->getMessage()) . "</span>
          </div>";
}
?>
