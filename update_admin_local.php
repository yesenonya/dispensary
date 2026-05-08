<?php
require_once 'config.php';
// Use localhost connection for local update
$database = new Database();
$db = $database->getConnection();

echo "=== UPDATING ADMIN CREDENTIALS (LOCAL) ===\n";

try {
    // First, check current admin account
    $current_admin = $db->query("SELECT username, pin, full_name FROM users WHERE role = 'Admin' LIMIT 1");
    $admin = $current_admin->fetch(PDO::FETCH_ASSOC);
    
    if ($admin) {
        echo "Current admin found:\n";
        echo "Username: " . $admin['username'] . "\n";
        echo "PIN: " . $admin['pin'] . "\n";
        echo "Full Name: " . $admin['full_name'] . "\n\n";
        
        // Update admin credentials
        $new_pin = password_hash('Ebenezer@123', PASSWORD_DEFAULT);
        $update_query = "UPDATE users SET pin = :new_pin WHERE role = 'Admin'";
        $stmt = $db->prepare($update_query);
        $stmt->bindParam(':new_pin', $new_pin);
        $result = $stmt->execute();
        
        if ($result) {
            echo "✅ Admin PIN successfully updated!\n";
            echo "New password: Ebenezer@123\n";
            echo "Old PIN 1234 has been removed.\n\n";
            
            // Verify update
            $verify_admin = $db->query("SELECT username, pin FROM users WHERE role = 'Admin' LIMIT 1");
            $updated_admin = $verify_admin->fetch(PDO::FETCH_ASSOC);
            
            echo "Verification:\n";
            echo "Username: " . $updated_admin['username'] . "\n";
            echo "PIN Hash: " . substr($updated_admin['pin'], 0, 20) . "...\n";
            
            echo "\n✅ ADMIN CREDENTIALS UPDATE COMPLETE!\n";
            echo "Login with:\n";
            echo "Username: admin\n";
            echo "Password: Ebenezer@123\n";
            
        } else {
            echo "❌ Failed to update admin PIN\n";
        }
        
    } else {
        echo "❌ No admin account found\n";
    }
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>
