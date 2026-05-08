<?php
require_once 'config.php';

echo "<h2>Fix Permission System</h2>";

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Clear and reset session
session_destroy();
session_start();

echo "✅ Session cleared and restarted<br>";

// Update admin user permissions
try {
    $database = new Database();
    $db = $database->getConnection();
    
    // Make sure admin user has correct permissions
    $query = "UPDATE users SET can_admin = 1, is_active = 1 WHERE username = 'admin'";
    $stmt = $db->prepare($query);
    $stmt->execute();
    echo "✅ Admin user permissions updated<br>";
    
    // Get fresh admin user data
    $query = "SELECT * FROM users WHERE username = 'admin' AND is_active = 1";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $admin_user = $stmt->fetch();
    
    if ($admin_user) {
        // Set session with fresh data
        $_SESSION['user'] = $admin_user;
        $_SESSION['branch'] = 'HQ';
        
        echo "✅ Admin user logged in automatically<br>";
        echo "Username: " . $admin_user['username'] . "<br>";
        echo "Role: " . $admin_user['role'] . "<br>";
        echo "Can Admin: " . ($admin_user['can_admin'] ? 'YES' : 'NO') . "<br>";
        
        // Test permissions
        echo "<h3>Permission Tests:</h3>";
        echo "manage_sales: " . (hasPermission('manage_sales') ? '✅ PASS' : '❌ FAIL') . "<br>";
        echo "view_dashboard: " . (hasPermission('view_dashboard') ? '✅ PASS' : '❌ FAIL') . "<br>";
        echo "manage_inventory: " . (hasPermission('manage_inventory') ? '✅ PASS' : '❌ FAIL') . "<br>";
        
        echo "<h3>Next Steps:</h3>";
        echo "<a href='index.php' style='font-size: 18px; color: #1D9E75; text-decoration: none; font-weight: bold;'>🚀 Go to Dashboard</a><br>";
        echo "<small>Your permissions should now work correctly!</small>";
        
    } else {
        echo "❌ Admin user not found in database<br>";
    }
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage();
}

echo "<hr>";
echo "<p><small>If you still have issues, try the debug tool: <a href='debug_permissions.php'>Debug Permissions</a></small></p>";
?>
