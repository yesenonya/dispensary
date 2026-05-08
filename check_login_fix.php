<?php
require_once 'config.php';

echo "<h2>🔍 Checking Login System</h2>";

// Initialize database connection
$database = new Database();
$db = $database->getConnection();

if (!$db) {
    die("❌ Database connection failed. Please check your database configuration.");
}

try {
    // Check if users table exists
    $result = $db->query("SHOW TABLES LIKE 'users'");
    if ($result->rowCount() == 0) {
        echo "<p style='color: red;'>❌ Users table does not exist. Creating it...</p>";
        
        // Create users table
        $create_table = "CREATE TABLE users (
            id INT AUTO_INCREMENT PRIMARY KEY,
            username VARCHAR(50) UNIQUE NOT NULL,
            pin VARCHAR(255) NOT NULL,
            full_name VARCHAR(100) NOT NULL,
            role VARCHAR(50) NOT NULL,
            initials VARCHAR(5) NOT NULL,
            can_admin BOOLEAN DEFAULT FALSE,
            default_branch VARCHAR(20) DEFAULT 'HQ',
            is_active BOOLEAN DEFAULT TRUE,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )";
        $db->exec($create_table);
        echo "<p style='color: green;'>✅ Users table created successfully</p>";
    }
    
    // Define user accounts with correct usernames for login system
    $user_accounts = [
        [
            'username' => 'Administrator',  // This matches login.php mapping
            'pin' => '1234',
            'full_name' => 'System Administrator',
            'role' => 'Administrator',
            'initials' => 'SA',
            'can_admin' => 1
        ],
        [
            'username' => 'pharmacist',
            'pin' => '1234',
            'full_name' => 'Pharmacist',
            'role' => 'Pharmacist',
            'initials' => 'PH',
            'can_admin' => 0
        ],
        [
            'username' => 'reception',
            'pin' => '1234',
            'full_name' => 'Receptionist',
            'role' => 'Reception',
            'initials' => 'RC',
            'can_admin' => 0
        ],
        [
            'username' => 'mr',
            'pin' => '1234',
            'full_name' => 'Medical Representative',
            'role' => 'Medical Representative',
            'initials' => 'MR',
            'can_admin' => 0
        ]
    ];
    
    echo "<h3>👥 Creating/Updating User Accounts</h3>";
    
    foreach ($user_accounts as $account) {
        // Check if user exists
        $stmt = $db->prepare("SELECT id, username FROM users WHERE username = ?");
        $stmt->execute([$account['username']]);
        $existing_user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($existing_user) {
            // Update existing user
            $hashed_pin = password_hash($account['pin'], PASSWORD_DEFAULT);
            $stmt = $db->prepare("UPDATE users SET pin = ?, full_name = ?, role = ?, initials = ?, can_admin = ?, is_active = 1 WHERE id = ?");
            $stmt->execute([$hashed_pin, $account['full_name'], $account['role'], $account['initials'], $account['can_admin'], $existing_user['id']]);
            
            echo "<p style='color: blue;'>✅ Updated User: {$account['username']} (PIN: {$account['pin']})</p>";
        } else {
            // Create new user
            $hashed_pin = password_hash($account['pin'], PASSWORD_DEFAULT);
            $stmt = $db->prepare("INSERT INTO users (username, pin, full_name, role, initials, can_admin, is_active) VALUES (?, ?, ?, ?, ?, ?, 1)");
            $stmt->execute([$account['username'], $hashed_pin, $account['full_name'], $account['role'], $account['initials'], $account['can_admin']]);
            
            echo "<p style='color: green;'>✅ Created User: {$account['username']} (PIN: {$account['pin']})</p>";
        }
    }
    
    echo "<h3>🔐 Login Credentials</h3>";
    echo "<div style='background: #f8f9fa; padding: 15px; border-radius: 5px; margin: 10px 0;'>";
    echo "<p><strong>Administrator:</strong> Role = Administrator, PIN = 1234</p>";
    echo "<p><strong>Pharmacist:</strong> Role = pharmacist, PIN = 1234</p>";
    echo "<p><strong>Reception:</strong> Role = reception, PIN = 1234</p>";
    echo "<p><strong>Medical Rep:</strong> Role = mr, PIN = 1234</p>";
    echo "</div>";
    
    // Test login
    echo "<h3>🧪 Testing Login</h3>";
    $test_query = "SELECT * FROM users WHERE username = 'Administrator' AND is_active = 1";
    $test_stmt = $db->prepare($test_query);
    $test_stmt->execute();
    $test_user = $test_stmt->fetch();
    
    if ($test_user && password_verify('1234', $test_user['pin'])) {
        echo "<p style='color: green;'>✅ Login test successful for Administrator</p>";
    } else {
        echo "<p style='color: red;'>❌ Login test failed for Administrator</p>";
    }
    
    echo "<h3>🚀 Ready to Login</h3>";
    echo "<p><a href='login.php' style='background: #1D9E75; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Go to Login Page</a></p>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error: " . $e->getMessage() . "</p>";
}
?>
