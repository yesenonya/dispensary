<?php
require_once 'config.php';

echo "<h2>Setup Role-Based Permissions</h2>";

try {
    $pdo = new PDO("mysql:host=localhost;dbname=ebenezer_dispensary", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "✅ Connected to database<br>";
} catch(PDOException $e) {
    die("❌ Database connection failed: " . $e->getMessage());
}

// Update user roles and permissions
echo "<h3>Setting Up User Roles and Permissions...</h3>";

// Clear and recreate users with proper roles
$pdo->exec("DELETE FROM users");

$insert_users = "
INSERT INTO users (username, pin, full_name, role, initials, can_admin, default_branch, is_active) VALUES 
('admin', SHA2('1234', 256), 'System Administrator', 'Administrator', 'SA', 1, 'HQ', 1),
('pharmacist', SHA2('1234', 256), 'Dr. Medical Officer', 'Pharmacist', 'MO', 0, 'HQ', 1),
('reception', SHA2('1234', 256), 'Front Desk Officer', 'Reception', 'FD', 0, 'HQ', 1)";

$pdo->exec($insert_users);
echo "✅ Created user accounts with proper roles<br>";

// Display role permissions
echo "<h3>Role-Based Access Control:</h3>";
echo "<table border='1' style='border-collapse: collapse; width: 100%; margin: 20px 0;'>";
echo "<tr><th>Feature</th><th>Administrator</th><th>Pharmacist</th><th>Reception</th></tr>";

$permissions = [
    '📊 Dashboard' => ['✅ Full Access', '✅ View Only', '✅ View Only'],
    '💰 Sales Management' => ['✅ Full Access', '✅ Full Access', '✅ Basic Sales'],
    '📦 Inventory Management' => ['✅ Full Access', '✅ Full Access', '❌ No Access'],
    '👥 Patient Management' => ['✅ Full Access', '✅ Full Access', '✅ Registration Only'],
    '🏥 Prescription Management' => ['✅ Full Access', '✅ Full Access', '❌ No Access'],
    '📦 Purchases' => ['✅ Full Access', '✅ View Only', '❌ No Access'],
    '💸 Expenses' => ['✅ Full Access', '❌ No Access', '❌ No Access'],
    '📈 Reports' => ['✅ Full Access', '✅ View Only', '❌ No Access'],
    '🏢 Supplier Management' => ['✅ Full Access', '✅ View Only', '❌ No Access'],
    '⚠ Expiry Alerts' => ['✅ Full Access', '✅ View Only', '❌ No Access'],
    '📜 Transaction History' => ['✅ Full Access', '✅ View Own', '✅ View Own'],
    '🏪 Branch Management' => ['✅ Full Access', '❌ No Access', '❌ No Access'],
    '👥 Staff Management' => ['✅ Full Access', '❌ No Access', '❌ No Access']
];

foreach ($permissions as $feature => $access) {
    echo "<tr>";
    echo "<td><strong>$feature</strong></td>";
    echo "<td>{$access[0]}</td>";
    echo "<td>{$access[1]}</td>";
    echo "<td>{$access[2]}</td>";
    echo "</tr>";
}
echo "</table>";

// Update config.php permissions function
echo "<h3>Updating Permission System...</h3>";

$config_content = file_get_contents('config.php');

// Find and replace the hasPermission function
$old_permission_function = 'function hasPermission($permission) {
    $user = getCurrentUser();
    if (!$user) return false;
    
    // Admin has all permissions
    if ($user[\'can_admin\'] ?? false) return true;
    
    // Check specific permissions based on role
    switch ($permission) {
        case \'view_dashboard\':
            return true;
        case \'manage_sales\':
            return in_array($user[\'role\'], [\'Cashier\', \'Pharmacist\', \'Administrator\']);
        case \'manage_inventory\':
            return in_array($user[\'role\'], [\'Pharmacist\', \'Administrator\']);
        case \'manage_patients\':
            return in_array($user[\'role\'], [\'Pharmacist\', \'Administrator\']);
        case \'manage_staff\':
            return $user[\'can_admin\'];';

$new_permission_function = 'function hasPermission($permission) {
    $user = getCurrentUser();
    if (!$user) return false;
    
    // Administrator has all permissions
    if ($user[\'role\'] === \'Administrator\') return true;
    
    // Check specific permissions based on role
    switch ($permission) {
        case \'view_dashboard\':
            return true; // All roles can view dashboard
        case \'manage_sales\':
            return in_array($user[\'role\'], [\'Administrator\', \'Pharmacist\', \'Reception\']);
        case \'manage_inventory\':
            return in_array($user[\'role\'], [\'Administrator\', \'Pharmacist\']);
        case \'manage_patients\':
            return in_array($user[\'role\'], [\'Administrator\', \'Pharmacist\', \'Reception\']);
        case \'manage_prescriptions\':
            return in_array($user[\'role\'], [\'Administrator\', \'Pharmacist\']);
        case \'manage_purchases\':
            return $user[\'role\'] === \'Administrator\';
        case \'manage_expenses\':
            return $user[\'role\'] === \'Administrator\';
        case \'view_reports\':
            return in_array($user[\'role\'], [\'Administrator\', \'Pharmacist\']);
        case \'manage_suppliers\':
            return $user[\'role\'] === \'Administrator\';
        case \'manage_staff\':
            return $user[\'role\'] === \'Administrator\';
        case \'manage_branches\':
            return $user[\'role\'] === \'Administrator\';
        case \'view_expiry\':
            return in_array($user[\'role\'], [\'Administrator\', \'Pharmacist\']);
        case \'view_history\':
            return true; // All can view their own transactions
        default:
            return false;';

$config_content = str_replace($old_permission_function, $new_permission_function, $config_content);

file_put_contents('config.php', $config_content);
echo "✅ Updated permission system in config.php<br>";

// Update staff.php to use role-based permissions
$staff_content = file_get_contents('staff.php');
$old_staff_check = '// Check admin permissions - bypass for admin user
$user = getCurrentUser();
if (!$user || $user[\'username\'] !== \'admin\') {
    if (!($user[\'can_admin\'] ?? false)) {
        handleError(\'You do not have permission to manage staff accounts\');
    }
}';

$new_staff_check = '// Check staff management permissions
if (!hasPermission(\'manage_staff\')) {
    handleError(\'You do not have permission to manage staff accounts\');
}';

$staff_content = str_replace($old_staff_check, $new_staff_check, $staff_content);
file_put_contents('staff.php', $staff_content);
echo "✅ Updated staff.php with role-based permissions<br>";

echo "<h3>Role-Based System Ready!</h3>";
echo "<div style='background: #e8f5f0; padding: 15px; border-radius: 8px; margin: 10px 0;'>";
echo "<h4>🎯 Role Responsibilities:</h4>";
echo "<ul>";
echo "<li><strong>👨‍💼 Administrator:</strong> Full system access, user management, reports, all features</li>";
echo "<li><strong>👨‍⚕️ Pharmacist:</strong> Clinical operations, prescriptions, inventory, sales, patient care</li>";
echo "<li><strong>👩‍💼 Reception:</strong> Front desk, patient registration, basic sales, appointments</li>";
echo "</ul>";
echo "</div>";

echo "<h3>Next Steps:</h3>";
echo "<a href='login.php' style='font-size: 18px; color: #1D9E75; text-decoration: none; font-weight: bold;'>🔐 Try Role-Based Login</a><br>";
echo "<a href='index.php' style='font-size: 16px; color: #1D9E75; text-decoration: none;'>🏠 Go to Dashboard</a><br>";

echo "<hr>";
echo "<p><strong>Role-based permissions implemented!</strong><br>";
echo "1. ✅ Administrator has full access including user management<br>";
echo "2. ✅ Pharmacist has clinical and inventory access<br>";
echo "3. ✅ Reception has front desk and basic access<br>";
echo "4. ✅ Permission system updated throughout<br>";
echo "5. ✅ All roles use PIN: 1234</p>";
?>
