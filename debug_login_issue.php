<?php
require_once 'config.php';

echo "=== DEBUG LOGIN ISSUE ===\n";

// Test login process manually
$role = 'admin';
$username = 'admin';
$pin = 'Ebenezer@123';

echo "Testing login with:\n";
echo "Role: $role\n";
echo "Username: $username\n";
echo "PIN: $pin\n\n";

$database = new Database();
$db = $database->getConnection();

// Check if user exists
$query = "SELECT * FROM users WHERE username = :username AND is_active = 1";
$stmt = $db->prepare($query);
$stmt->bindParam(':username', $username);
$stmt->execute();

$user = $stmt->fetch();

if ($user) {
    echo "✅ User found in database:\n";
    echo "ID: " . $user['id'] . "\n";
    echo "Username: " . $user['username'] . "\n";
    echo "Role: " . $user['role'] . "\n";
    echo "Active: " . ($user['is_active'] ? 'Yes' : 'No') . "\n";
    echo "Stored PIN hash: " . substr($user['pin'], 0, 30) . "...\n\n";
    
    // Test password verification
    if (password_verify($pin, $user['pin'])) {
        echo "✅ Password verification SUCCESS!\n";
        echo "Login should work with these credentials.\n";
    } else {
        echo "❌ Password verification FAILED!\n";
        echo "Testing password verification with current hash...\n";
        
        // Test with different password formats
        $test_passwords = ['1234', 'admin', 'Ebenezer@123', 'Ebenezer123'];
        foreach ($test_passwords as $test_pwd) {
            if (password_verify($test_pwd, $user['pin'])) {
                echo "✅ Password '$test_pwd' works!\n";
            }
        }
    }
} else {
    echo "❌ User NOT found in database!\n";
    echo "Checking all users:\n";
    
    $all_users = $db->query("SELECT username, role, is_active FROM users");
    while ($row = $all_users->fetch(PDO::FETCH_ASSOC)) {
        echo "- " . $row['username'] . " (" . $row['role'] . ") Active: " . ($row['is_active'] ? 'Yes' : 'No') . "\n";
    }
}

echo "\n=== DEBUG COMPLETE ===\n";
?>
