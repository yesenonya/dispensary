<?php
require_once 'config.php';

echo "<h2>Fix Admin Permissions</h2>";

try {
    $pdo = new PDO("mysql:host=localhost;dbname=ebenezer_dispensary", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "✅ Connected to database<br>";
} catch(PDOException $e) {
    die("❌ Database connection failed: " . $e->getMessage());
}

// Update admin user to have can_admin = 1
$update_admin = "UPDATE users SET can_admin = 1 WHERE username = 'admin'";
$pdo->exec($update_admin);
echo "✅ Admin user updated with can_admin = 1<br>";

// Check current admin permissions
$check_admin = "SELECT username, role, can_admin, is_active FROM users WHERE username = 'admin'";
$stmt = $pdo->prepare($check_admin);
$stmt->execute();
$admin = $stmt->fetch();

echo "<h3>Admin User Status:</h3>";
echo "Username: " . $admin['username'] . "<br>";
echo "Role: " . $admin['role'] . "<br>";
echo "Can Admin: " . ($admin['can_admin'] ? 'YES' : 'NO') . "<br>";
echo "Active: " . ($admin['is_active'] ? 'YES' : 'NO') . "<br>";

// Clear and reset session
session_start();
session_destroy();
session_start();

echo "✅ Session cleared and reset<br>";

// Auto-login admin user with fresh data
$query = "SELECT * FROM users WHERE username = 'admin' AND is_active = 1";
$stmt = $pdo->prepare($query);
$stmt->execute();
$admin_user = $stmt->fetch();

if ($admin_user) {
    $_SESSION['user'] = $admin_user;
    $_SESSION['branch'] = 'Gairo HQ';
    
    echo "✅ Admin user logged in automatically<br>";
    echo "Username: " . $admin_user['username'] . "<br>";
    echo "Role: " . $admin_user['role'] . "<br>";
    echo "Can Admin: " . ($admin_user['can_admin'] ? 'YES' : 'NO') . "<br>";
    
    // Test permissions
    echo "<h3>Permission Tests:</h3>";
    echo "manage_staff: " . (hasPermission('manage_staff') ? '✅ PASS' : '❌ FAIL') . "<br>";
    echo "manage_sales: " . (hasPermission('manage_sales') ? '✅ PASS' : '❌ FAIL') . "<br>";
    echo "view_dashboard: " . (hasPermission('view_dashboard') ? '✅ PASS' : '❌ FAIL') . "<br>";
    echo "manage_inventory: " . (hasPermission('manage_inventory') ? '✅ PASS' : '❌ FAIL') . "<br>";
    
} else {
    echo "❌ Admin user not found in database<br>";
}

echo "<h3>Next Steps:</h3>";
echo "<a href='index.php' style='font-size: 18px; color: #1D9E75; text-decoration: none; font-weight: bold;'>🚀 Go to Dashboard</a><br>";
echo "<a href='staff.php' style='font-size: 16px; color: #1D9E75; text-decoration: none;'>👥 Try Staff Management</a><br>";

echo "<hr>";
echo "<p><strong>Admin permissions fixed! You should now have access to staff management.</strong></p>";
?>
