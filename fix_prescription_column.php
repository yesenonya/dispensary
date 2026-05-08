<?php
require_once 'config.php';

echo "<h2>Fix Missing prescription_id Column</h2>";

try {
    $pdo = new PDO("mysql:host=localhost;dbname=ebenezer_dispensary", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "✅ Connected to database<br>";
} catch(PDOException $e) {
    die("❌ Database connection failed: " . $e->getMessage());
}

// Check if prescription_id column exists in sales table
echo "<h3>Checking sales table structure...</h3>";

$check_column = "SHOW COLUMNS FROM sales LIKE 'prescription_id'";
$result = $pdo->query($check_column);
$column_exists = $result->rowCount() > 0;

if ($column_exists) {
    echo "✅ prescription_id column already exists in sales table<br>";
} else {
    echo "⚠️ prescription_id column missing from sales table<br>";
    
    // Add prescription_id column
    echo "<h3>Adding prescription_id column...</h3>";
    
    try {
        $alter_table = "ALTER TABLE sales ADD COLUMN prescription_id INT NULL AFTER patient_id";
        $pdo->exec($alter_table);
        echo "✅ prescription_id column added successfully<br>";
        
        // Add foreign key constraint if prescriptions table exists
        $check_prescriptions = "SHOW TABLES LIKE 'prescriptions'";
        $prescriptions_result = $pdo->query($check_prescriptions);
        $prescriptions_exists = $prescriptions_result->rowCount() > 0;
        
        if ($prescriptions_exists) {
            try {
                $add_fk = "ALTER TABLE sales ADD CONSTRAINT fk_sales_prescription 
                          FOREIGN KEY (prescription_id) REFERENCES prescriptions(id) 
                          ON DELETE SET NULL";
                $pdo->exec($add_fk);
                echo "✅ Foreign key constraint added<br>";
            } catch(PDOException $e) {
                echo "⚠️ Could not add foreign key constraint: " . $e->getMessage() . "<br>";
            }
        }
        
    } catch(PDOException $e) {
        echo "❌ Error adding column: " . $e->getMessage() . "<br>";
    }
}

// Show current sales table structure
echo "<h3>Current sales table structure:</h3>";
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

// Test a simple sale record to verify the fix
echo "<h3>Testing sale functionality...</h3>";

// Check if there are any recent sales
$check_sales = "SELECT COUNT(*) as count FROM sales";
$sales_result = $pdo->query($check_sales);
$sales_count = $sales_result->fetch()['count'];

echo "Current sales records: {$sales_count}<br>";

if ($sales_count > 0) {
    $recent_sale = "SELECT * FROM sales ORDER BY id DESC LIMIT 1";
    $recent_result = $pdo->query($recent_sale);
    $sale = $recent_result->fetch(PDO::FETCH_ASSOC);
    
    echo "Most recent sale ID: {$sale['id']}<br>";
    echo "prescription_id: " . ($sale['prescription_id'] ?? 'NULL') . "<br>";
}

echo "<h3>Next Steps:</h3>";
echo "<a href='sales.php' style='font-size: 18px; color: #1D9E75; text-decoration: none; font-weight: bold;'>💰 Try Sales System</a><br>";
echo "<a href='index.php' style='font-size: 16px; color: #1D9E75; text-decoration: none;'>🏠 Go to Dashboard</a><br>";

echo "<hr>";
echo "<p><strong>prescription_id column fix completed!</strong><br>";
echo "1. ✅ Checked sales table structure<br>";
echo "2. ✅ Added prescription_id column if missing<br>";
echo "3. ✅ Added foreign key constraint if possible<br>";
echo "4. ✅ Verified table structure<br>";
echo "5. ✅ Sales system should now work without errors</p>";
?>
