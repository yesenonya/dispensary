<?php
require_once 'config.php';

$database = new Database();
$db = $database->getConnection();

echo "Cleaning up user accounts - keeping only admin...\n";

try {
    // First, show current users
    echo "\n=== CURRENT USERS ===\n";
    $current_users = $db->query("SELECT username, full_name, role, default_branch, is_active, created_at FROM users ORDER BY created_at");
    while($user = $current_users->fetch(PDO::FETCH_ASSOC)) {
        echo "Username: " . $user['username'] . " | Role: " . $user['role'] . " | Active: " . ($user['is_active'] ? 'Yes' : 'No') . "\n";
    }
    
    // Delete all non-admin users
    $delete_non_admin = $db->exec("DELETE FROM users WHERE role != 'Admin'");
    echo "\nDeleted $delete_non_admin non-admin user accounts\n";
    
    // Reset auto-increment counter
    $db->exec("ALTER TABLE users AUTO_INCREMENT = 1");
    echo "Reset auto-increment counter\n";
    
    // Show remaining users
    echo "\n=== REMAINING USERS ===\n";
    $remaining_users = $db->query("SELECT username, full_name, role, default_branch, is_active, created_at FROM users ORDER BY created_at");
    while($user = $remaining_users->fetch(PDO::FETCH_ASSOC)) {
        echo "Username: " . $user['username'] . " | Role: " . $user['role'] . " | Active: " . ($user['is_active'] ? 'Yes' : 'No') . "\n";
    }
    
    // Verify only admin remains
    $admin_count = $db->query("SELECT COUNT(*) as count FROM users WHERE role = 'Admin'")->fetch(PDO::FETCH_ASSOC)['count'];
    $total_count = $db->query("SELECT COUNT(*) as count FROM users")->fetch(PDO::FETCH_ASSOC)['count'];
    
    echo "\n=== VERIFICATION ===\n";
    echo "Admin users: $admin_count\n";
    echo "Total users remaining: $total_count\n";
    
    if ($admin_count > 0 && $admin_count == $total_count) {
        echo "\n✅ Cleanup successful! Only admin accounts remain.\n";
    } else {
        echo "\n❌ Cleanup issue detected. Please check manually.\n";
    }
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>
