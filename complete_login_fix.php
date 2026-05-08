<?php
require_once 'config.php';

echo "<h2>Complete Login System Rebuild</h2>";

try {
    $pdo = new PDO("mysql:host=localhost;dbname=ebenezer_dispensary", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "✅ Connected to database<br>";
} catch(PDOException $e) {
    die("❌ Database connection failed: " . $e->getMessage());
}

// Completely rebuild users table with correct structure
echo "<h3>Rebuilding Users Table...</h3>";

// Drop and recreate users table
$pdo->exec("DROP TABLE IF EXISTS users");

$create_users = "
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    pin VARCHAR(64) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    role VARCHAR(50) NOT NULL,
    initials VARCHAR(5) NOT NULL,
    can_admin BOOLEAN DEFAULT FALSE,
    default_branch VARCHAR(20) DEFAULT 'HQ',
    email VARCHAR(100),
    phone VARCHAR(20),
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
)";

$pdo->exec($create_users);
echo "✅ Users table recreated with correct structure<br>";

// Insert users with properly hashed PINs
$insert_users = "
INSERT INTO users (username, pin, full_name, role, initials, can_admin, default_branch, is_active) VALUES 
('admin', SHA2('1234', 256), 'Admin User', 'Administrator', 'AD', 1, 'HQ', 1),
('cashier', SHA2('5678', 256), 'Jane Cashier', 'Cashier', 'JC', 0, 'HQ', 1),
('pharmacist', SHA2('9999', 256), 'Dr. Patel', 'Pharmacist', 'DP', 0, 'HQ', 1)
";

$pdo->exec($insert_users);
echo "✅ Users inserted with correct SHA-256 hashing<br>";

// Test the authentication directly
echo "<h3>Testing Authentication...</h3>";

$test_credentials = [
    ['username' => 'admin', 'pin' => '1234'],
    ['username' => 'cashier', 'pin' => '5678'],
    ['username' => 'pharmacist', 'pin' => '9999']
];

foreach ($test_credentials as $creds) {
    $query = "SELECT * FROM users WHERE username = :username AND is_active = 1";
    $stmt = $pdo->prepare($query);
    $stmt->bindParam(':username', $creds['username']);
    $stmt->execute();
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($user) {
        $input_hash = hash('sha256', $creds['pin']);
        $db_hash = $user['pin'];
        
        echo "Testing {$creds['username']}:<br>";
        echo "  Input hash: $input_hash<br>";
        echo "  DB hash: $db_hash<br>";
        echo "  Match: " . ($input_hash === $db_hash ? '✅ YES' : '❌ NO') . "<br><br>";
    } else {
        echo "❌ User {$creds['username']} not found<br>";
    }
}

// Create a simple test login page
echo "<h3>Creating Test Login...</h3>";

$test_login_content = '<?php
session_start();

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = $_POST["username"] ?? "";
    $pin = $_POST["pin"] ?? "";
    
    try {
        $pdo = new PDO("mysql:host=localhost;dbname=ebenezer_dispensary", "root", "");
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? AND is_active = 1");
        $stmt->execute([$username]);
        $user = $stmt->fetch();
        
        if ($user && hash("sha256", $pin) === $user["pin"]) {
            $_SESSION["user"] = $user;
            $_SESSION["branch"] = "Gairo HQ";
            header("Location: index.php");
            exit();
        } else {
            $error = "Invalid username or PIN";
        }
    } catch(PDOException $e) {
        $error = "Database error: " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Test Login</title>
    <style>
        body { font-family: Arial; max-width: 400px; margin: 50px auto; padding: 20px; }
        .form-group { margin-bottom: 15px; }
        label { display: block; margin-bottom: 5px; }
        input { width: 100%; padding: 8px; border: 1px solid #ccc; }
        button { background: #1D9E75; color: white; padding: 10px 20px; border: none; cursor: pointer; }
        .error { color: red; margin-bottom: 15px; }
    </style>
</head>
<body>
    <h2>Test Login</h2>
    <?php if (isset($error)): ?>
        <div class="error"><?php echo $error; ?></div>
    <?php endif; ?>
    <form method="post">
        <div class="form-group">
            <label>Username:</label>
            <input type="text" name="username" required>
        </div>
        <div class="form-group">
            <label>PIN:</label>
            <input type="password" name="pin" required>
        </div>
        <button type="submit">Login</button>
    </form>
    <p><strong>Credentials:</strong><br>
    admin / 1234<br>
    cashier / 5678<br>
    pharmacist / 9999</p>
</body>
</html>';

file_put_contents('test_login.php', $test_login_content);
echo "✅ Created test_login.php for direct testing<br>";

echo "<h3>Next Steps:</h3>";
echo "<a href='test_login.php' style='font-size: 18px; color: #1D9E75; text-decoration: none; font-weight: bold;'>🔐 Try Test Login</a><br>";
echo "<a href='login.php' style='font-size: 16px; color: #1D9E75; text-decoration: none;'>🔐 Try Original Login</a><br>";

echo "<hr>";
echo "<p><strong>Complete rebuild done!</strong><br>";
echo "1. Users table recreated with correct structure<br>";
echo "2. PINs properly hashed with SHA-256<br>";
echo "3. Test login page created for debugging<br>";
echo "4. All credentials should now work</p>";
?>
