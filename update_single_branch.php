<?php
require_once 'config.php';

echo "<h2>Updating to Single Branch Setup (Gairo HQ)</h2>";

try {
    $pdo = new PDO("mysql:host=localhost;dbname=ebenezer_dispensary", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "✅ Connected to database<br>";
} catch(PDOException $e) {
    die("❌ Database connection failed: " . $e->getMessage());
}

// Update branches table to have only Gairo HQ
$updates = [
    // Clear existing branches
    "DELETE FROM branches",
    
    // Insert Gairo HQ as the only branch
    "INSERT INTO branches (id, name, address, phone, is_active) VALUES 
    ('HQ', 'Gairo HQ', 'Gairo, Tanzania', '+255 712 345 678', 1)"
];

foreach ($updates as $sql) {
    try {
        $pdo->exec($sql);
        echo "✅ Updated branches table<br>";
    } catch(PDOException $e) {
        echo "⚠️ Update error: " . $e->getMessage() . "<br>";
    }
}

// Update all users to have Gairo HQ as default branch
$user_update = "UPDATE users SET default_branch = 'HQ'";
try {
    $pdo->exec($user_update);
    echo "✅ Updated user default branches<br>";
} catch(PDOException $e) {
    echo "⚠️ User update error: " . $e->getMessage() . "<br>";
}

// Update any existing sales to use Gairo HQ
$sales_update = "UPDATE sales SET branch = 'HQ'";
try {
    $pdo->exec($sales_update);
    echo "✅ Updated existing sales<br>";
} catch(PDOException $e) {
    echo "⚠️ Sales update error: " . $e->getMessage() . "<br>";
}

// Verify the setup
$result = $pdo->query("SELECT * FROM branches");
$branches = $result->fetchAll();

echo "<h3>Branch Setup Complete:</h3>";
echo "<ul>";
foreach ($branches as $branch) {
    echo "<li><strong>{$branch['name']}</strong> - {$branch['address']} ({$branch['phone']})</li>";
}
echo "</ul>";

echo "<h3>Next Steps:</h3>";
echo "<a href='index.php' style='font-size: 18px; color: #1D9E75; text-decoration: none; font-weight: bold;'>🚀 Go to Dashboard</a><br>";
echo "<small>Your system is now configured for single-branch operation with Gairo HQ as the main office.</small>";

echo "<hr>";
echo "<p><strong>Single-branch setup completed! Your dispensary is now configured for Gairo HQ only.</strong></p>";
?>
