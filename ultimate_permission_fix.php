<?php
require_once 'config.php';

echo "<h2>Ultimate Permission Fix</h2>";

try {
    $pdo = new PDO("mysql:host=localhost;dbname=ebenezer_dispensary", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "✅ Connected to database<br>";
} catch(PDOException $e) {
    die("❌ Database connection failed: " . $e->getMessage());
}

// Step 1: Force update admin user in database
$update_admin = "UPDATE users SET can_admin = 1, is_active = 1 WHERE username = 'admin'";
$pdo->exec($update_admin);
echo "✅ Admin user forced to can_admin = 1<br>";

// Step 2: Completely destroy and restart session
session_start();
$_SESSION = array();
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}
session_destroy();
session_start();
echo "✅ Session completely destroyed and restarted<br>";

// Step 3: Fresh database query for admin user
$query = "SELECT * FROM users WHERE username = 'admin' AND is_active = 1";
$stmt = $pdo->prepare($query);
$stmt->execute();
$admin_user = $stmt->fetch(PDO::FETCH_ASSOC);

if ($admin_user) {
    // Step 4: Set fresh session data
    $_SESSION['user'] = $admin_user;
    $_SESSION['branch'] = 'Gairo HQ';
    
    echo "✅ Fresh admin user data loaded into session<br>";
    echo "Username: " . $admin_user['username'] . "<br>";
    echo "Role: " . $admin_user['role'] . "<br>";
    echo "Can Admin: " . ($admin_user['can_admin'] ? 'YES' : 'NO') . "<br>";
    
    // Step 5: Test getCurrentUser function directly
    $current_user = getCurrentUser();
    echo "<h3>getCurrentUser() Test:</h3>";
    echo "Function returns: " . ($current_user ? 'YES' : 'NO') . "<br>";
    if ($current_user) {
        echo "User from function: " . $current_user['username'] . "<br>";
        echo "Can Admin from function: " . ($current_user['can_admin'] ? 'YES' : 'NO') . "<br>";
    }
    
    // Step 6: Test hasPermission function directly
    echo "<h3>hasPermission() Test:</h3>";
    echo "manage_staff: " . (hasPermission('manage_staff') ? '✅ PASS' : '❌ FAIL') . "<br>";
    echo "manage_sales: " . (hasPermission('manage_sales') ? '✅ PASS' : '❌ FAIL') . "<br>";
    echo "view_dashboard: " . (hasPermission('view_dashboard') ? '✅ PASS' : '❌ FAIL') . "<br>";
    
    // Step 7: Test the exact condition from staff.php
    echo "<h3>staff.php Condition Test:</h3>";
    $condition = !($current_user['can_admin'] ?? false);
    echo "Condition result: " . ($condition ? 'BLOCKED' : 'ALLOWED') . "<br>";
    echo "can_admin value: " . ($current_user['can_admin'] ?? 'NULL') . "<br>";
    
} else {
    echo "❌ Admin user not found<br>";
}

// Step 8: Create a simple test staff page
$test_staff_content = '<?php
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
?>';

file_put_contents('test_staff.php', $test_staff_content);
echo "✅ Created test_staff.php for debugging<br>";

echo "<h3>Next Steps:</h3>";
echo "<a href='test_staff.php' style='font-size: 18px; color: #1D9E75; text-decoration: none; font-weight: bold;'>🔍 Test Staff Permission</a><br>";
echo "<a href='staff.php' style='font-size: 16px; color: #1D9E75; text-decoration: none;'>👥 Try Staff Management</a><br>";
echo "<a href='index.php' style='font-size: 16px; color: #1D9E75; text-decoration: none;'>🏠 Go to Dashboard</a><br>";

echo "<hr>";
echo "<p><strong>Ultimate fix applied!</strong><br>";
echo "1. Database admin user forced to can_admin = 1<br>";
echo "2. Session completely destroyed and rebuilt<br>";
echo "3. Fresh user data loaded from database<br>";
echo "4. All permission functions tested<br>";
echo "5. Debug test page created</p>";
?>
