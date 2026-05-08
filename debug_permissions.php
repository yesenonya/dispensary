<?php
require_once 'config.php';

echo "<h2>Permission Debug Tool</h2>";

// Start session if not started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

echo "<h3>Session Status:</h3>";
echo "Session Status: " . session_status() . "<br>";
echo "Session ID: " . session_id() . "<br>";

echo "<h3>Session Data:</h3>";
if (isset($_SESSION['user'])) {
    echo "User found in session<br>";
    $user = $_SESSION['user'];
    echo "Username: " . ($user['username'] ?? 'NOT SET') . "<br>";
    echo "Role: " . ($user['role'] ?? 'NOT SET') . "<br>";
    echo "Can Admin: " . ($user['can_admin'] ?? 'NOT SET') . "<br>";
    echo "Full Name: " . ($user['full_name'] ?? 'NOT SET') . "<br>";
    
    echo "<h3>Permission Checks:</h3>";
    echo "hasPermission('manage_sales'): " . (hasPermission('manage_sales') ? 'TRUE' : 'FALSE') . "<br>";
    echo "hasPermission('view_dashboard'): " . (hasPermission('view_dashboard') ? 'TRUE' : 'FALSE') . "<br>";
    echo "hasPermission('manage_inventory'): " . (hasPermission('manage_inventory') ? 'TRUE' : 'FALSE') . "<br>";
    
} else {
    echo "No user found in session<br>";
    echo "<a href='login.php'>Please login first</a><br>";
}

echo "<h3>Database Users:</h3>";
try {
    $database = new Database();
    $db = $database->getConnection();
    
    $query = "SELECT username, role, can_admin, is_active FROM users";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $users = $stmt->fetchAll();
    
    echo "<table border='1'>";
    echo "<tr><th>Username</th><th>Role</th><th>Can Admin</th><th>Active</th></tr>";
    foreach ($users as $user) {
        echo "<tr>";
        echo "<td>" . $user['username'] . "</td>";
        echo "<td>" . $user['role'] . "</td>";
        echo "<td>" . ($user['can_admin'] ?? 'NULL') . "</td>";
        echo "<td>" . ($user['is_active'] ? 'Yes' : 'No') . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}

echo "<hr>";
echo "<h3>Quick Fix Options:</h3>";
echo "<a href='login.php'>1. Login Again</a><br>";
echo "<a href='fix_permissions.php'>2. Fix Permissions</a><br>";
echo "<a href='index.php'>3. Try Dashboard</a><br>";
?>
