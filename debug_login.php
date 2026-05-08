<?php
/**
 * Debug Login System
 * 
 * This script shows exactly what's happening during login submission.
 */

require_once 'config.php';

// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>🔍 Login System Debug</h2>";
echo "<style>body{font-family:Arial,sans-serif;max-width:800px;margin:50px auto;padding:20px;background:#f5f5f5;}
      .info{background:white;padding:20px;border-radius:8px;margin:10px 0;box-shadow:0 2px 5px rgba(0,0,0,0.1);}
      .success{color:#28a745;font-weight:bold;}
      .warning{color:#ff9800;font-weight:bold;}
      .error{color:#dc3545;font-weight:bold;}
      .code{background:#f8f9fa;padding:15px;border-radius:4px;font-family:monospace;margin:15px 0;border-left:4px solid #1D9E75;}
      .btn{background:#1D9E75;color:white;padding:12px 24px;text-decoration:none;border-radius:5px;font-weight:bold;display:inline-block;margin:10px 5px;}
      .btn:hover{background:#0F6E56;}</style>";

// Handle login submission for debugging
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    echo "<h3>📊 Login Submission Debug:</h3>";
    
    $role = sanitize($_POST['role'] ?? '');
    $pin = sanitize($_POST['pin'] ?? '');
    
    echo "<div class='info'>";
    echo "<strong>POST Data Received:</strong><br>";
    echo "Role: '$role'<br>";
    echo "PIN: '$pin'<br>";
    echo "</div>";
    
    // Map role to username
    $username = '';
    switch ($role) {
        case 'admin':
            $username = 'admin';
            break;
        case 'pharmacist':
            $username = 'pharmacist';
            break;
        case 'reception':
            $username = 'reception';
            break;
        case 'mr':
            $username = 'mr';
            break;
    }
    
    echo "<div class='info'>";
    echo "<strong>Role to Username Mapping:</strong><br>";
    echo "Input Role: '$role'<br>";
    echo "Mapped Username: '$username'<br>";
    echo "</div>";
    
    if (empty($username) || empty($pin)) {
        echo "<div class='info'>";
        echo "<strong>❌ Validation Error:</strong><br>";
        echo "<span class='error'>Username and PIN are required</span><br>";
        echo "Username empty: " . (empty($username) ? 'YES' : 'NO') . "<br>";
        echo "PIN empty: " . (empty($pin) ? 'YES' : 'NO') . "<br>";
        echo "</div>";
    } else {
        $database = new Database();
        $db = $database->getConnection();
        
        $query = "SELECT * FROM users WHERE username = :username AND is_active = 1";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':username', $username);
        $stmt->execute();
        
        $user = $stmt->fetch();
        
        echo "<div class='info'>";
        echo "<strong>Database Query:</strong><br>";
        echo "SQL: $query<br>";
        echo "Username parameter: '$username'<br>";
        echo "Users found: " . ($user ? 'YES' : 'NO') . "<br>";
        echo "</div>";
        
        if ($user) {
            echo "<div class='info'>";
            echo "<strong>User Found in Database:</strong><br>";
            echo "ID: {$user['id']}<br>";
            echo "Username: {$user['username']}<br>";
            echo "Full Name: {$user['full_name']}<br>";
            echo "Role: {$user['role']}<br>";
            echo "Active: " . ($user['is_active'] ? 'YES' : 'NO') . "<br>";
            echo "Stored PIN (hashed): " . substr($user['pin'], 0, 20) . "...<br>";
            echo "</div>";
            
            // Test password verification
            $pin_valid = password_verify($pin, $user['pin']);
            
            echo "<div class='info'>";
            echo "<strong>Password Verification:</strong><br>";
            echo "Entered PIN: '$pin'<br>";
            echo "Password verify result: " . ($pin_valid ? '✅ PASSED' : '❌ FAILED') . "<br>";
            echo "</div>";
            
            if ($pin_valid) {
                echo "<div class='info'>";
                echo "<strong>✅ Login Should Succeed!</strong><br>";
                echo "<span class='success'>All checks passed - user should be logged in</span><br>";
                echo "</div>";
            } else {
                echo "<div class='info'>";
                echo "<strong>❌ Login Failed - Wrong PIN</strong><br>";
                echo "<span class='error'>Password verification failed</span><br>";
                echo "</div>";
            }
        } else {
            echo "<div class='info'>";
            echo "<strong>❌ Login Failed - User Not Found</strong><br>";
            echo "<span class='error'>No user found with username: '$username'</span><br>";
            echo "</div>";
        }
    }
    
    echo "<hr>";
}

// Show current users in database
echo "<h3>👥 Current Users in Database:</h3>";

$database = new Database();
$db = $database->getConnection();

$stmt = $db->query("SELECT username, full_name, role, is_active FROM users ORDER BY role");
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (empty($users)) {
    echo "<div class='info'>";
    echo "<strong>❌ No Users Found</strong><br>";
    echo "<span class='warning'>There are no users in the database</span><br>";
    echo "</div>";
} else {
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
}

// Show test login form
echo "<h3>🧪 Test Login Form:</h3>";
echo "<div class='info'>";
echo "<form method='POST' action='debug_login.php'>";
echo "<div style='margin-bottom: 10px;'>";
echo "<label>Role:</label><br>";
echo "<select name='role' required style='padding: 8px; width: 200px;'>";
echo "<option value=''>-- select role --</option>";
echo "<option value='admin'>👨‍💼 Administrator</option>";
echo "<option value='pharmacist'>👨‍⚕️ Pharmacist</option>";
echo "<option value='reception'>👩‍💼 Reception</option>";
echo "<option value='mr'>🏥 Medical Representative</option>";
echo "</select>";
echo "</div>";
echo "<div style='margin-bottom: 10px;'>";
echo "<label>PIN:</label><br>";
echo "<input type='password' name='pin' placeholder='Enter PIN' required style='padding: 8px; width: 200px;'>";
echo "</div>";
echo "<button type='submit' style='background:#1D9E75;color:white;padding:10px 20px;border:none;border-radius:5px;cursor:pointer;'>🔍 Test Login</button>";
echo "</form>";
echo "</div>";

echo "<div style='text-align:center;margin:30px 0;'>";
echo "<a href='login.php' class='btn'>🔐 Go to Real Login</a>";
echo "<a href='fix_login_credentials.php' class='btn'>🔧 Fix Credentials</a>";
echo "</div>";
?>
