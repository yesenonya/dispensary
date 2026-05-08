<?php
require_once 'config.php';

$database = new Database();
$db = $database->getConnection();

echo "=== USERS TABLE STRUCTURE ===\n";
$result = $db->query('DESCRIBE users');
while($row = $result->fetch(PDO::FETCH_ASSOC)) {
    echo $row['Field'] . ' - ' . $row['Type'] . ' - ' . $row['Null'] . ' - ' . $row['Key'] . "\n";
}

echo "\n=== CURRENT USERS ===\n";
try {
    $current_users = $db->query("SELECT username, full_name, role, status, created_at FROM users ORDER BY created_at");
    while($user = $current_users->fetch(PDO::FETCH_ASSOC)) {
        echo "Username: " . $user['username'] . " | Role: " . $user['role'] . " | Status: " . $user['status'] . "\n";
    }
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>
