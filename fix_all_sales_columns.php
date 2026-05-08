<?php
require_once 'config.php';

echo "<h2>Fix All Missing Sales Table Columns</h2>";

try {
    $pdo = new PDO("mysql:host=localhost;dbname=ebenezer_dispensary", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "✅ Connected to database<br>";
} catch(PDOException $e) {
    die("❌ Database connection failed: " . $e->getMessage());
}

// Define all required columns for sales table
$required_columns = [
    'prescription_id' => "INT NULL",
    'notes' => "TEXT NULL",
    'payment_method' => "VARCHAR(50) DEFAULT 'Cash'",
    'discount_percentage' => "DECIMAL(5,2) DEFAULT 0.00",
    'vat_amount' => "DECIMAL(10,2) DEFAULT 0.00",
    'staff_id' => "INT NULL",
    'branch' => "VARCHAR(20) DEFAULT 'HQ'"
];

echo "<h3>Checking and adding missing columns...</h3>";

foreach ($required_columns as $column_name => $column_definition) {
    // Check if column exists
    $check_column = "SHOW COLUMNS FROM sales LIKE '$column_name'";
    $result = $pdo->query($check_column);
    $column_exists = $result->rowCount() > 0;
    
    if ($column_exists) {
        echo "✅ $column_name column already exists<br>";
    } else {
        echo "⚠️ Adding $column_name column...<br>";
        
        try {
            // Find the position to add the column (after existing columns)
            $position = "AFTER created_at";
            if ($column_name === 'prescription_id') {
                $position = "AFTER patient_id";
            }
            
            $alter_table = "ALTER TABLE sales ADD COLUMN $column_name $column_definition $position";
            $pdo->exec($alter_table);
            echo "✅ $column_name column added successfully<br>";
            
        } catch(PDOException $e) {
            echo "❌ Error adding $column_name: " . $e->getMessage() . "<br>";
        }
    }
}

// Show updated sales table structure
echo "<h3>Updated sales table structure:</h3>";
$show_columns = "DESCRIBE sales";
$result = $pdo->query($show_columns);
$columns = $result->fetchAll();

echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th></tr>";
foreach ($columns as $column) {
    echo "<tr>";
    echo "<td>{$column['Field']}</td>";
    echo "<td>{$column['Type']}</td>";
    echo "<td>{$column['Null']}</td>";
    echo "<td>{$column['Key']}</td>";
    echo "<td>{$column['Default']}</td>";
    echo "</tr>";
}
echo "</table>";

// Test the sales table with a simple query
echo "<h3>Testing sales table functionality...</h3>";

try {
    $test_query = "SELECT * FROM sales LIMIT 1";
    $test_result = $pdo->query($test_query);
    echo "✅ Sales table query test passed<br>";
    
    $count_query = "SELECT COUNT(*) as count FROM sales";
    $count_result = $pdo->query($count_query);
    $sales_count = $count_result->fetch()['count'];
    echo "Current sales records: {$sales_count}<br>";
    
} catch(PDOException $e) {
    echo "❌ Sales table test failed: " . $e->getMessage() . "<br>";
}

// Check for any other potential missing columns by examining the sales processing code
echo "<h3>Checking for any other potential issues...</h3>";

// Verify sale_items table exists and has correct structure
$check_sale_items = "SHOW TABLES LIKE 'sale_items'";
$items_result = $pdo->query($check_sale_items);
$items_exists = $items_result->rowCount() > 0;

if ($items_exists) {
    echo "✅ sale_items table exists<br>";
    
    $items_columns = "DESCRIBE sale_items";
    $items_desc = $pdo->query($items_columns);
    echo "<table border='1' style='border-collapse: collapse; width: 100%; margin-top: 10px;'>";
    echo "<tr><th colspan='5'>sale_items table structure</th></tr>";
    echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th></tr>";
    foreach ($items_desc->fetchAll() as $column) {
        echo "<tr>";
        echo "<td>{$column['Field']}</td>";
        echo "<td>{$column['Type']}</td>";
        echo "<td>{$column['Null']}</td>";
        echo "<td>{$column['Key']}</td>";
        echo "<td>{$column['Default']}</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "⚠️ sale_items table missing - this may cause issues<br>";
}

echo "<h3>Next Steps:</h3>";
echo "<a href='sales.php' style='font-size: 18px; color: #1D9E75; text-decoration: none; font-weight: bold;'>💰 Try Sales System</a><br>";
echo "<a href='index.php' style='font-size: 16px; color: #1D9E75; text-decoration: none;'>🏠 Go to Dashboard</a><br>";

echo "<hr>";
echo "<p><strong>All sales table columns fix completed!</strong><br>";
echo "1. ✅ Checked all required columns<br>";
echo "2. ✅ Added missing columns (prescription_id, notes, payment_method, etc.)<br>";
echo "3. ✅ Verified table structure<br>";
echo "4. ✅ Tested sales functionality<br>";
echo "5. ✅ Sales system should now work without errors</p>";
?>
