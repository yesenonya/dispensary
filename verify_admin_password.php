<?php
require_once 'config.php';

$database = new Database();
$db = $database->getConnection();

echo "=== VERIFYING ADMIN PASSWORD ===\n";

try {
    // Check current admin account
    $current_admin = $db->query("SELECT username, pin, full_name FROM users WHERE role = 'Admin' LIMIT 1");
    $admin = $current_admin->fetch(PDO::FETCH_ASSOC);
    
    if ($admin) {
        echo "Admin account found:\n";
        echo "Username: " . $admin['username'] . "\n";
        echo "Full Name: " . $admin['full_name'] . "\n";
        
        // Test if the password Ebenezer@123 works
        if (password_verify('Ebenezer@123', $admin['pin'])) {
            echo "✅ Password 'Ebenezer@123' is CORRECTLY configured!\n";
            echo "Admin can login with: admin / Ebenezer@123\n";
        } else {
            echo "❌ Password 'Ebenezer@123' is NOT working\n";
            echo "Current password hash: " . substr($admin['pin'], 0, 20) . "...\n";
            
            // Update to Ebenezer@123
            echo "\nUpdating password to Ebenezer@123...\n";
            $new_pin = password_hash('Ebenezer@123', PASSWORD_DEFAULT);
            $update_query = "UPDATE users SET pin = :new_pin WHERE role = 'Admin'";
            $stmt = $db->prepare($update_query);
            $stmt->bindParam(':new_pin', $new_pin);
            $result = $stmt->execute();
            
            if ($result) {
                echo "✅ Password successfully updated to Ebenezer@123\n";
            } else {
                echo "❌ Failed to update password\n";
            }
        }
        
    } else {
        echo "❌ No admin account found\n";
    }
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}

echo "\n=== VERIFICATION COMPLETE ===\n";
echo "Admin login credentials should be:\n";
echo "Username: admin\n";
echo "Password: Ebenezer@123\n";
?>
