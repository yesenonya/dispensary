<?php
/**
 * Check Admin Account
 * 
 * This script shows the current admin account details and helps reset credentials if needed.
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

echo "<h2>🔍 Admin Account Check</h2>";
echo "<style>body{font-family:Arial,sans-serif;max-width:800px;margin:50px auto;padding:20px;background:#f5f5f5;}
      .info{background:white;padding:20px;border-radius:8px;margin:10px 0;box-shadow:0 2px 5px rgba(0,0,0,0.1);}
      .success{color:#28a745;font-weight:bold;}
      .warning{color:#ff9800;font-weight:bold;}
      .error{color:#dc3545;font-weight:bold;}
      .code{background:#f8f9fa;padding:10px;border-radius:4px;font-family:monospace;margin:10px 0;}</style>";

try {
    // Check if users table exists
    $stmt = $pdo->query("SHOW TABLES LIKE 'users'");
    $users_table_exists = $stmt->rowCount() > 0;
    
    if (!$users_table_exists) {
        echo "<div class='info'>
                <strong>❌ Users table not found</strong><br>
                <span class='error'>The users table doesn't exist in your database.</span>
              </div>";
        exit;
    }
    
    // Check all users
    echo "<h3>📋 All Users in Database:</h3>";
    $stmt = $pdo->query("SELECT id, username, full_name, role, is_active, initials FROM users ORDER BY role, username");
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($users)) {
        echo "<div class='info'>
                <strong>❌ No users found</strong><br>
                <span class='warning'>There are no user accounts in the database.</span>
              </div>";
        
        echo "<h3>🔧 Creating Default Admin Account:</h3>";
        
        // Create default admin
        $default_username = "admin";
        $default_pin = "1234";
        $default_full_name = "System Administrator";
        $hashed_pin = password_hash($default_pin, PASSWORD_DEFAULT);
        $initials = "SA";
        
        $stmt = $pdo->prepare("INSERT INTO users (username, pin, full_name, role, initials, is_active) VALUES (?, ?, ?, 'Admin', ?, 1)");
        $stmt->execute([$default_username, $hashed_pin, $default_full_name, $initials]);
        
        echo "<div class='info'>
                <strong>✅ Default admin created</strong><br>
                <span class='success'>
                    Username: <strong>$default_username</strong><br>
                    PIN: <strong>$default_pin</strong><br>
                    Full Name: <strong>$default_full_name</strong>
                </span>
              </div>";
        
        echo "<div class='code'>
                <strong>🔑 Login Credentials:</strong><br>
                Username: $default_username<br>
                PIN: $default_pin
              </div>";
        
        echo "<p><a href='login.php' style='background:#1D9E75;color:white;padding:12px 24px;text-decoration:none;border-radius:5px;font-weight:bold;'>🔐 Go to Login</a></p>";
        
    } else {
        echo "<div class='info'>";
        echo "<table border='1' cellpadding='8' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr style='background: #f8f9fa;'>
                <th>ID</th>
                <th>Username</th>
                <th>Full Name</th>
                <th>Role</th>
                <th>Active</th>
                <th>Initials</th>
              </tr>";
        
        foreach ($users as $user) {
            $status = $user['is_active'] ? '✅ Yes' : '❌ No';
            echo "<tr>
                    <td>{$user['id']}</td>
                    <td><strong>" . htmlspecialchars($user['username']) . "</strong></td>
                    <td>" . htmlspecialchars($user['full_name']) . "</td>
                    <td>" . htmlspecialchars($user['role']) . "</td>
                    <td>$status</td>
                    <td>" . htmlspecialchars($user['initials']) . "</td>
                  </tr>";
        }
        echo "</table>";
        echo "</div>";
        
        // Check for admin users specifically
        echo "<h3>👨‍💼 Admin Users:</h3>";
        $stmt = $pdo->prepare("SELECT id, username, full_name, role, is_active FROM users WHERE role = 'Admin'");
        $stmt->execute();
        $admins = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        if (empty($admins)) {
            echo "<div class='info'>
                    <strong>❌ No admin users found</strong><br>
                    <span class='warning'>You need at least one admin user to manage the system.</span>
                  </div>";
        } else {
            foreach ($admins as $admin) {
                $status = $admin['is_active'] ? '✅ Active' : '❌ Inactive';
                echo "<div class='info'>
                        <strong>Admin Account Found:</strong><br>
                        Username: <strong>" . htmlspecialchars($admin['username']) . "</strong><br>
                        Full Name: " . htmlspecialchars($admin['full_name']) . "<br>
                        Status: $status
                      </div>";
            }
        }
        
        // Provide reset option
        echo "<h3>🔧 Reset Admin Credentials:</h3>";
        echo "<div class='info'>
                <p>If you can't remember the PIN, you can reset it:</p>
                <form method='POST' action='reset_admin_pin.php' style='margin-top: 10px;'>
                    <label>Admin Username:</label><br>
                    <input type='text' name='username' placeholder='Enter admin username' required style='padding: 8px; margin: 5px 0; width: 200px;'><br>
                    <label>New PIN (4+ digits):</label><br>
                    <input type='password' name='new_pin' placeholder='Enter new PIN' required style='padding: 8px; margin: 5px 0; width: 200px;'><br>
                    <button type='submit' style='background:#ff9800;color:white;padding:10px 20px;border:none;border-radius:5px;cursor:pointer;margin-top:10px;'>🔄 Reset PIN</button>
                </form>
              </div>";
        
        echo "<p><a href='login.php' style='background:#1D9E75;color:white;padding:12px 24px;text-decoration:none;border-radius:5px;font-weight:bold;'>🔐 Go to Login</a></p>";
    }
    
} catch (Exception $e) {
    echo "<div class='info'>
            <strong>❌ Database Error</strong><br>
            <span class='error'>" . htmlspecialchars($e->getMessage()) . "</span>
          </div>";
}
?>
