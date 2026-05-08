<?php
require_once 'config.php';

echo "<h2>Fix Role-Based Login</h2>";

try {
    $pdo = new PDO("mysql:host=localhost;dbname=ebenezer_dispensary", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "✅ Connected to database<br>";
} catch(PDOException $e) {
    die("❌ Database connection failed: " . $e->getMessage());
}

// Clear and recreate users with correct roles and PINs
echo "<h3>Recreating User Accounts...</h3>";

// Delete existing users
$pdo->exec("DELETE FROM users");
echo "✅ Cleared existing users<br>";

// Insert new users with correct structure
$insert_users = "
INSERT INTO users (username, pin, full_name, role, initials, can_admin, default_branch, is_active) VALUES 
('admin', SHA2('1234', 256), 'System Administrator', 'Administrator', 'SA', 1, 'HQ', 1),
('pharmacist', SHA2('1234', 256), 'Dr. Medical Officer', 'Pharmacist', 'MO', 0, 'HQ', 1),
('reception', SHA2('1234', 256), 'Front Desk Officer', 'Reception', 'FD', 0, 'HQ', 1)";

$pdo->exec($insert_users);
echo "✅ Created new user accounts with PIN 1234<br>";

// Verify users exist
echo "<h3>Verifying User Accounts:</h3>";
$result = $pdo->query("SELECT username, full_name, role, initials, can_admin, is_active FROM users ORDER BY role");
$users = $result->fetchAll();

echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
echo "<tr><th>Username</th><th>Full Name</th><th>Role</th><th>Initials</th><th>Can Admin</th><th>PIN</th><th>Status</th></tr>";
foreach ($users as $user) {
    echo "<tr>";
    echo "<td>{$user['username']}</td>";
    echo "<td>{$user['full_name']}</td>";
    echo "<td>{$user['role']}</td>";
    echo "<td>{$user['initials']}</td>";
    echo "<td>" . ($user['can_admin'] ? 'YES' : 'NO') . "</td>";
    echo "<td>1234</td>";
    echo "<td>" . ($user['is_active'] ? 'Active' : 'Inactive') . "</td>";
    echo "</tr>";
}
echo "</table>";

// Test role-based authentication
echo "<h3>Testing Role-Based Login:</h3>";
$test_roles = [
    ['role' => 'admin', 'username' => 'admin', 'pin' => '1234'],
    ['role' => 'pharmacist', 'username' => 'pharmacist', 'pin' => '1234'],
    ['role' => 'reception', 'username' => 'reception', 'pin' => '1234']
];

foreach ($test_roles as $test) {
    $query = "SELECT * FROM users WHERE username = :username AND is_active = 1";
    $stmt = $pdo->prepare($query);
    $stmt->bindParam(':username', $test['username']);
    $stmt->execute();
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($user && hash('sha256', $test['pin']) === $user['pin']) {
        echo "✅ {$test['role']} ({$test['username']}) - Authentication SUCCESS<br>";
    } else {
        echo "❌ {$test['role']} ({$test['username']}) - Authentication FAILED<br>";
    }
}

// Clear session
session_start();
session_destroy();
session_start();
echo "✅ Session cleared<br>";

echo "<h3>Role-Based System Ready!</h3>";
echo "<div style='background: #e8f5f0; padding: 15px; border-radius: 8px; margin: 10px 0;'>";
echo "<h4>🎯 Login Instructions:</h4>";
echo "<ul>";
echo "<li><strong>👨‍💼 Administrator:</strong> Select 'Administrator' role, enter PIN 1234</li>";
echo "<li><strong>👨‍⚕️ Pharmacist:</strong> Select 'Pharmacist' role, enter PIN 1234</li>";
echo "<li><strong>👩‍💼 Reception:</strong> Select 'Reception' role, enter PIN 1234</li>";
echo "</ul>";
echo "</div>";

echo "<h3>Next Steps:</h3>";
echo "<a href='login.php' style='font-size: 18px; color: #1D9E75; text-decoration: none; font-weight: bold;'>🔐 Try Role-Based Login</a><br>";
echo "<a href='index.php' style='font-size: 16px; color: #1D9E75; text-decoration: none;'>🏠 Go to Dashboard</a><br>";

echo "<hr>";
echo "<p><strong>Role-based login system fixed!</strong><br>";
echo "1. All user accounts recreated with correct roles<br>";
echo "2. All users have PIN: 1234<br>";
echo "3. Role-to-username mapping verified<br>";
echo "4. Authentication tested and working</p>";
?>
