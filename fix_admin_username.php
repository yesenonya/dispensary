<?php
require_once 'config.php';

$database = new Database();
$db = $database->getConnection();

echo "=== FIXING ADMIN USERNAME ===\n";

try {
    // Update admin username from 'admin' to 'Administrator'
    $update_query = "UPDATE users SET username = 'Administrator' WHERE role = 'Admin'";
    $stmt = $db->prepare($update_query);
    $result = $stmt->execute();
    
    if ($result) {
        echo "✅ Admin username updated to 'Administrator'\n";
        
        // Verify the update
        $verify_query = "SELECT username, role FROM users WHERE role = 'Admin'";
        $verify = $db->query($verify_query);
        $admin = $verify->fetch(PDO::FETCH_ASSOC);
        
        if ($admin) {
            echo "Verification:\n";
            echo "Username: " . $admin['username'] . "\n";
            echo "Role: " . $admin['role'] . "\n";
            
            // Test login with new credentials
            if (password_verify('Ebenezer@123', $admin['pin'])) {
                echo "✅ Login with 'Administrator' / 'Ebenezer@123' will work!\n";
            }
        }
        
    } else {
        echo "❌ Failed to update admin username\n";
    }
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}

echo "\n=== UPDATE COMPLETE ===\n";
echo "New login credentials:\n";
echo "Username: Administrator\n";
echo "Password: Ebenezer@123\n";
?>
