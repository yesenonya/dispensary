<?php
require_once 'config.php';

echo "<h2>Fixing Database Columns</h2>";

try {
    $pdo = new PDO("mysql:host=localhost;dbname=ebenezer_dispensary", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "✅ Connected to database<br>";
} catch(PDOException $e) {
    die("❌ Database connection failed: " . $e->getMessage());
}

// Fix sales table - add missing columns
$sales_fixes = [
    "ALTER TABLE sales ADD COLUMN IF NOT EXISTS sale_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP",
    "ALTER TABLE sales ADD COLUMN IF NOT EXISTS created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP"
];

echo "<h3>Fixing Sales Table:</h3>";
foreach ($sales_fixes as $sql) {
    try {
        $pdo->exec($sql);
        echo "✅ Sales table updated<br>";
    } catch(PDOException $e) {
        echo "⚠️ Sales fix error: " . $e->getMessage() . "<br>";
    }
}

// Fix purchases table - add missing columns
$purchase_fixes = [
    "ALTER TABLE purchases ADD COLUMN IF NOT EXISTS created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP"
];

echo "<h3>Fixing Purchases Table:</h3>";
foreach ($purchase_fixes as $sql) {
    try {
        $pdo->exec($sql);
        echo "✅ Purchases table updated<br>";
    } catch(PDOException $e) {
        echo "⚠️ Purchases fix error: " . $e->getMessage() . "<br>";
    }
}

// Fix expenses table - add missing columns
$expense_fixes = [
    "ALTER TABLE expenses ADD COLUMN IF NOT EXISTS created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP"
];

echo "<h3>Fixing Expenses Table:</h3>";
foreach ($expense_fixes as $sql) {
    try {
        $pdo->exec($sql);
        echo "✅ Expenses table updated<br>";
    } catch(PDOException $e) {
        echo "⚠️ Expenses fix error: " . $e->getMessage() . "<br>";
    }
}

// Check table structures
echo "<h3>Updated Table Structures:</h3>";

$tables_to_check = ['sales', 'purchases', 'expenses', 'users', 'products', 'patients'];

foreach ($tables_to_check as $table) {
    try {
        $result = $pdo->query("DESCRIBE $table");
        $columns = $result->fetchAll(PDO::FETCH_COLUMN);
        
        echo "<strong>$table table:</strong><br>";
        echo implode(", ", $columns) . "<br><br>";
        
    } catch(PDOException $e) {
        echo "❌ Could not describe $table: " . $e->getMessage() . "<br>";
    }
}

echo "<h3>Testing Reports:</h3>";
try {
    // Test the reports query that was failing
    $test_query = "SELECT COUNT(*) as count FROM sales WHERE DATE(sale_date) = CURDATE()";
    $stmt = $pdo->prepare($test_query);
    $stmt->execute();
    $result = $stmt->fetch();
    
    echo "✅ Reports query working - Today's sales: " . $result['count'] . "<br>";
    
} catch(PDOException $e) {
    echo "❌ Reports query failed: " . $e->getMessage() . "<br>";
}

echo "<h3>Next Steps:</h3>";
echo "<a href='index.php' style='font-size: 18px; color: #1D9E75; text-decoration: none; font-weight: bold;'>🚀 Go to Dashboard</a><br>";
echo "<a href='reports.php' style='font-size: 16px; color: #1D9E75; text-decoration: none;'>📊 Test Reports</a><br>";

echo "<hr>";
echo "<p><strong>Database columns have been fixed! Your reports should now work properly.</strong></p>";
?>
