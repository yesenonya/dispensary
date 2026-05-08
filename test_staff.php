<?php
require_once "config.php";
session_start();

echo "<h2>Staff Permission Test</h2>";

$user = getCurrentUser();
echo "Current User: " . ($user ? $user["username"] : "NOT FOUND") . "<br>";
echo "Can Admin: " . ($user ? ($user["can_admin"] ? "YES" : "NO") : "N/A") . "<br>";

$has_permission = hasPermission("manage_staff");
echo "Has Permission: " . ($has_permission ? "YES" : "NO") . "<br>";

if ($has_permission) {
    echo "<h3>✅ STAFF MANAGEMENT ACCESS GRANTED</h3>";
    echo "<p>You can access staff management features.</p>";
    echo "<a href=\"staff.php\">Go to Staff Management</a>";
} else {
    echo "<h3>❌ STAFF MANAGEMENT ACCESS DENIED</h3>";
    echo "<p>You do not have permission to manage staff accounts.</p>";
    echo "<p>Current user data:<br>";
    echo "Username: " . ($user ? $user["username"] : "null") . "<br>";
    echo "Can Admin: " . ($user ? ($user["can_admin"] ? "true" : "false") : "null") . "<br>";
    echo "</p>";
}
?>