<?php
require_once 'config.php';

echo "<h2>Fix Login Authentication</h2>";

try {
    $pdo = new PDO("mysql:host=localhost;dbname=ebenezer_dispensary", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "✅ Connected to database<br>";
} catch(PDOException $e) {
    die("❌ Database connection failed: " . $e->getMessage());
}

// Check if users table exists and has data
$check_users = $pdo->query("SELECT COUNT(*) as count FROM users");
$user_count = $check_users->fetch()['count'];

echo "<h3>User Account Status:</h3>";
echo "Total users in database: " . $user_count . "<br>";

if ($user_count == 0) {
    echo "❌ No users found. Creating default users...<br>";
    
    // Insert default users
    $insert_users = [
        "INSERT INTO users (username, pin, full_name, role, initials, can_admin, default_branch, is_active) VALUES 
        ('admin', SHA2('1234', 256), 'Admin User', 'Administrator', 'AD', 1, 'HQ', 1)",
        "('cashier', SHA2('5678', 256), 'Jane Cashier', 'Cashier', 'JC', 0, 'HQ', 1)",
        "('pharmacist', SHA2('9999', 256), 'Dr. Patel', 'Pharmacist', 'DP', 0, 'HQ', 1)"
    ];
    
    foreach ($insert_users as $sql) {
        $pdo->exec($sql);
    }
    
    echo "✅ Default users created<br>";
} else {
    echo "✅ Users exist in database<br>";
    
    // Show current users
    $result = $pdo->query("SELECT username, full_name, role, is_active FROM users");
    $users = $result->fetchAll();
    
    echo "<h4>Current Users:</h4>";
    echo "<ul>";
    foreach ($users as $user) {
        $status = $user['is_active'] ? 'Active' : 'Inactive';
        echo "<li><strong>{$user['username']}</strong> - {$user['full_name']} ({$user['role']}) - {$status}</li>";
    }
    echo "</ul>";
}

// Verify PIN hashing
echo "<h3>Testing Login Credentials:</h3>";
$test_users = [
    ['username' => 'admin', 'pin' => '1234'],
    ['username' => 'cashier', 'pin' => '5678'],
    ['username' => 'pharmacist', 'pin' => '9999']
];

foreach ($test_users as $test_user) {
    $query = "SELECT * FROM users WHERE username = :username AND is_active = 1";
    $stmt = $pdo->prepare($query);
    $stmt->bindParam(':username', $test_user['username']);
    $stmt->execute();
    $user = $stmt->fetch();
    
    if ($user && hash('sha256', $test_user['pin']) === $user['pin']) {
        echo "✅ {$test_user['username']} / {$test_user['pin']} - Valid<br>";
    } else {
        echo "❌ {$test_user['username']} / {$test_user['pin']} - Invalid<br>";
        
        // Fix the PIN if it's wrong
        if ($user) {
            $update_pin = "UPDATE users SET pin = SHA2(:pin, 256) WHERE username = :username";
            $update_stmt = $pdo->prepare($update_pin);
            $update_stmt->bindParam(':pin', $test_user['pin']);
            $update_stmt->bindParam(':username', $test_user['username']);
            $update_stmt->execute();
            echo "  🔧 Fixed PIN for {$test_user['username']}<br>";
        }
    }
}

// Check if single branch setup is needed
$check_branches = $pdo->query("SELECT COUNT(*) as count FROM branches");
$branch_count = $check_branches->fetch()['count'];

if ($branch_count > 1 || $branch_count == 0) {
    echo "<h3>Updating to Single Branch Setup:</h3>";
    
    // Clear and set single branch
    $pdo->exec("DELETE FROM branches");
    $pdo->exec("INSERT INTO branches (id, name, address, phone, is_active) VALUES ('HQ', 'Gairo HQ', 'Gairo, Tanzania', '+255 712 345 678', 1)");
    $pdo->exec("UPDATE users SET default_branch = 'HQ'");
    
    echo "✅ Updated to single branch (Gairo HQ)<br>";
}

echo "<h3>Next Steps:</h3>";
echo "<a href='index.php' style='font-size: 18px; color: #1D9E75; text-decoration: none; font-weight: bold;'>🚀 Go to Dashboard</a><br>";
echo "<a href='login.php' style='font-size: 16px; color: #1D9E75; text-decoration: none;'>🔐 Try Login Again</a><br>";

echo "<hr>";
echo "<p><strong>Login credentials:</strong><br>";
echo "admin / 1234<br>";
echo "cashier / 5678<br>";
echo "pharmacist / 9999</p>";
?>
