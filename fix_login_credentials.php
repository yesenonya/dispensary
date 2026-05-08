<?php
/**
 * Fix Login Credentials
 * 
 * This script fixes the password hashing issue by creating user accounts 
 * with the correct hashing method that matches the login system.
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

echo "<h2>🔧 Fix Login Credentials</h2>";
echo "<style>body{font-family:Arial,sans-serif;max-width:800px;margin:50px auto;padding:20px;background:#f5f5f5;}
      .info{background:white;padding:20px;border-radius:8px;margin:10px 0;box-shadow:0 2px 5px rgba(0,0,0,0.1);}
      .success{color:#28a745;font-weight:bold;}
      .warning{color:#ff9800;font-weight:bold;}
      .error{color:#dc3545;font-weight:bold;}
      .code{background:#f8f9fa;padding:15px;border-radius:4px;font-family:monospace;margin:15px 0;border-left:4px solid #1D9E75;}
      .btn{background:#1D9E75;color:white;padding:12px 24px;text-decoration:none;border-radius:5px;font-weight:bold;display:inline-block;margin:10px 5px;}
      .btn:hover{background:#0F6E56;}</style>";

try {
    // Clear all existing users to avoid conflicts
    $stmt = $pdo->prepare("DELETE FROM users");
    $stmt->execute();
    $deleted_count = $stmt->rowCount();
    
    if ($deleted_count > 0) {
        echo "<div class='info'>
                <strong>🗑️ Cleared existing users</strong><br>
                <span class='warning'>Removed $deleted_count user(s)</span>
              </div>";
    }
    
    // Define user accounts with proper password hashing
    $user_accounts = [
        [
            'username' => 'admin',
            'pin' => '1234',
            'full_name' => 'System Administrator',
            'role' => 'Admin',
            'initials' => 'SA'
        ],
        [
            'username' => 'pharmacist',
            'pin' => '1234',
            'full_name' => 'Pharmacist',
            'role' => 'Pharmacist',
            'initials' => 'PH'
        ],
        [
            'username' => 'reception',
            'pin' => '1234',
            'full_name' => 'Receptionist',
            'role' => 'Reception',
            'initials' => 'RC'
        ],
        [
            'username' => 'mr',
            'pin' => '1234',
            'full_name' => 'Medical Representative',
            'role' => 'Medical Representative',
            'initials' => 'MR'
        ]
    ];
    
    $created_count = 0;
    
    foreach ($user_accounts as $account) {
        // Create user with proper password hashing
        $hashed_pin = password_hash($account['pin'], PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO users (username, pin, full_name, role, initials, is_active) VALUES (?, ?, ?, ?, ?, 1)");
        $stmt->execute([$account['username'], $hashed_pin, $account['full_name'], $account['role'], $account['initials']]);
        
        echo "<div class='info'>
                <strong>✅ Created User:</strong> {$account['username']}<br>
                <span class='success'>
                    Role: {$account['role']}<br>
                    Full Name: {$account['full_name']}<br>
                    PIN: {$account['pin']}
                </span>
              </div>";
        $created_count++;
    }
    
    echo "<div class='code'>
            <strong>🔑 Login Credentials (All PIN = 1234):</strong><br>
            👨‍💼 Administrator: username 'admin'<br>
            👨‍⚕️ Pharmacist: username 'pharmacist'<br>
            👩‍💼 Reception: username 'reception'<br>
            🏥 Medical Representative: username 'mr'
          </div>";
    
    // Test login for each user
    echo "<h3>🧪 Testing Login Credentials:</h3>";
    
    foreach ($user_accounts as $account) {
        $stmt = $pdo->prepare("SELECT pin FROM users WHERE username = ?");
        $stmt->execute([$account['username']]);
        $stored_pin = $stmt->fetchColumn();
        
        if ($stored_pin && password_verify($account['pin'], $stored_pin)) {
            echo "<div class='info'>
                    <strong>✅ {$account['username']}</strong><br>
                    <span class='success'>Login test PASSED</span>
                  </div>";
        } else {
            echo "<div class='info'>
                    <strong>❌ {$account['username']}</strong><br>
                    <span class='error'>Login test FAILED</span>
                  </div>";
        }
    }
    
    // Show all users
    echo "<h3>📋 All Users in Database:</h3>";
    $stmt = $pdo->query("SELECT username, full_name, role, is_active FROM users ORDER BY role");
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<div class='info'>";
    echo "<table border='1' cellpadding='8' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr style='background: #f8f9fa;'>
            <th>Username</th>
            <th>Full Name</th>
            <th>Role</th>
            <th>Active</th>
          </tr>";
    
    foreach ($users as $user) {
        $status = $user['is_active'] ? '✅ Yes' : '❌ No';
        echo "<tr>
                <td><strong>" . htmlspecialchars($user['username']) . "</strong></td>
                <td>" . htmlspecialchars($user['full_name']) . "</td>
                <td>" . htmlspecialchars($user['role']) . "</td>
                <td>$status</td>
              </tr>";
    }
    echo "</table>";
    echo "</div>";
    
    echo "<div class='info'>
            <strong>📊 Summary:</strong><br>
            <span class='success'>
                Total users created: $created_count<br>
                All users use PIN: 1234<br>
                Password hashing: PASSWORD_DEFAULT (bcrypt)<br>
                Login verification: password_verify()
            </span>
          </div>";
    
    echo "<div style='text-align:center;margin:30px 0;'>
            <a href='login.php' class='btn'>🔐 Go to Login Page</a>
            <a href='index.php' class='btn'>🏠 Go to Dashboard</a>
          </div>";
    
} catch (Exception $e) {
    echo "<div class='info'>
            <strong>❌ Error</strong><br>
            <span class='error'>" . htmlspecialchars($e->getMessage()) . "</span>
          </div>";
}
?>
