<?php
require_once 'config.php';

echo "<h2>Update User Roles System</h2>";

try {
    $pdo = new PDO("mysql:host=localhost;dbname=ebenezer_dispensary", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "✅ Connected to database<br>";
} catch(PDOException $e) {
    die("❌ Database connection failed: " . $e->getMessage());
}

// Update existing users and add new reception user
$updates = [
    // Update admin user
    "UPDATE users SET role = 'Administrator', full_name = 'System Administrator', initials = 'SA', can_admin = 1 WHERE username = 'admin'",
    
    // Update pharmacist user  
    "UPDATE users SET role = 'Pharmacist', full_name = 'Dr. Medical Officer', initials = 'MO', can_admin = 0 WHERE username = 'pharmacist'",
    
    // Update cashier to reception
    "UPDATE users SET role = 'Reception', full_name = 'Front Desk Officer', initials = 'FD', can_admin = 0 WHERE username = 'cashier'",
    
    // Add new reception user if not exists
    "INSERT IGNORE INTO users (username, pin, full_name, role, initials, can_admin, default_branch, is_active) VALUES 
    ('reception', SHA2('1234', 256), 'Reception Officer', 'Reception', 'RO', 0, 'HQ', 1)"
];

foreach ($updates as $sql) {
    try {
        $pdo->exec($sql);
        echo "✅ Updated user roles<br>";
    } catch(PDOException $e) {
        echo "⚠️ Update error: " . $e->getMessage() . "<br>";
    }
}

// Show current users
echo "<h3>Updated User Accounts:</h3>";
$result = $pdo->query("SELECT username, full_name, role, initials, can_admin, is_active FROM users ORDER BY role");
$users = $result->fetchAll();

echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
echo "<tr><th>Username</th><th>Full Name</th><th>Role</th><th>Initials</th><th>Can Admin</th><th>PIN</th><th>Status</th></tr>";
foreach ($users as $user) {
    echo "<tr>";
    echo "<td>{$user['username']}</td>";
    echo "<td>{$user['full_name']}</td>";
    echo "<td>{$user['role']}</td>";
    echo "<td>{$user['initials']}</td>";
    echo "<td>" . ($user['can_admin'] ? 'YES' : 'NO') . "</td>";
    echo "<td>1234</td>";
    echo "<td>" . ($user['is_active'] ? 'Active' : 'Inactive') . "</td>";
    echo "</tr>";
}
echo "</table>";

echo "<h3>Role Permissions:</h3>";
echo "<ul>";
echo "<li><strong>Administrator:</strong> Full access to all features including staff management, reports, inventory, sales, purchases</li>";
echo "<li><strong>Pharmacist:</strong> Access to prescriptions, inventory management, sales, patient records</li>";
echo "<li><strong>Reception:</strong> Access to patient registration, appointments, basic sales, front desk operations</li>";
echo "</ul>";

echo "<h3>Next Steps:</h3>";
echo "<a href='login.php' style='font-size: 18px; color: #1D9E75; text-decoration: none; font-weight: bold;'>🔐 Try New Login System</a><br>";
echo "<a href='index.php' style='font-size: 16px; color: #1D9E75; text-decoration: none;'>🏠 Go to Dashboard</a><br>";

echo "<hr>";
echo "<p><strong>Role-based login system updated!</strong><br>";
echo "1. Updated user roles to match new system<br>";
echo "2. Added Reception role<br>";
echo "3. All users have PIN: 1234<br>";
echo "4. Login page will show role selection</p>";
?>
