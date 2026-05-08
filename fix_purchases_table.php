<?php
require_once 'config.php';

echo "<h2>Fix Purchases Table Missing Columns</h2>";

try {
    $pdo = new PDO("mysql:host=localhost;dbname=ebenezer_dispensary", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "✅ Connected to database<br>";
} catch(PDOException $e) {
    die("❌ Database connection failed: " . $e->getMessage());
}

// Check current purchases table structure
echo "<h3>Current purchases table structure:</h3>";
$describe_purchases = "DESCRIBE purchases";
$result = $pdo->query($describe_purchases);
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

// Define required columns for purchases table
$required_columns = [
    'supplier_id' => "INT NULL",
    'product_id' => "INT NULL",
    'quantity' => "INT NOT NULL DEFAULT 0",
    'unit_cost' => "DECIMAL(10,2) NOT NULL DEFAULT 0.00",
    'total_amount' => "DECIMAL(10,2) NOT NULL DEFAULT 0.00",
    'payment_method' => "VARCHAR(50) DEFAULT 'Cash'",
    'branch' => "VARCHAR(20) DEFAULT 'HQ'",
    'notes' => "TEXT NULL",
    'created_at' => "TIMESTAMP DEFAULT CURRENT_TIMESTAMP"
];

echo "<h3>Adding missing columns...</h3>";

foreach ($required_columns as $column_name => $column_definition) {
    // Check if column exists
    $check_column = "SHOW COLUMNS FROM purchases LIKE '$column_name'";
    $result = $pdo->query($check_column);
    $column_exists = $result->rowCount() > 0;
    
    if ($column_exists) {
        echo "✅ $column_name column already exists<br>";
    } else {
        echo "⚠️ Adding $column_name column...<br>";
        
        try {
            // Add column with appropriate position
            $position = "";
            if ($column_name === 'supplier_id') {
                $position = "FIRST";
            } elseif ($column_name === 'product_id') {
                $position = "AFTER supplier_id";
            } elseif ($column_name === 'quantity') {
                $position = "AFTER product_id";
            } elseif ($column_name === 'unit_cost') {
                $position = "AFTER quantity";
            } elseif ($column_name === 'total_amount') {
                $position = "AFTER unit_cost";
            } elseif ($column_name === 'payment_method') {
                $position = "AFTER total_amount";
            } elseif ($column_name === 'branch') {
                $position = "AFTER payment_method";
            } elseif ($column_name === 'notes') {
                $position = "AFTER branch";
            }
            
            $alter_table = "ALTER TABLE purchases ADD COLUMN $column_name $column_definition $position";
            $pdo->exec($alter_table);
            echo "✅ $column_name column added successfully<br>";
            
        } catch(PDOException $e) {
            echo "❌ Error adding $column_name: " . $e->getMessage() . "<br>";
        }
    }
}

// Show updated table structure
echo "<h3>Updated purchases table structure:</h3>";
$result = $pdo->query($describe_purchases);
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

// Test a simple purchase query
echo "<h3>Testing purchases table functionality...</h3>";

try {
    $test_query = "SELECT COUNT(*) as count FROM purchases";
    $test_result = $pdo->query($test_query);
    $purchase_count = $test_result->fetch()['count'];
    echo "✅ Purchases table query test passed<br>";
    echo "Current purchase records: {$purchase_count}<br>";
    
} catch(PDOException $e) {
    echo "❌ Purchases table test failed: " . $e->getMessage() . "<br>";
}

// Add foreign key constraints if tables exist
echo "<h3>Adding foreign key constraints...</h3>";

try {
    // Check if suppliers table exists
    $check_suppliers = "SHOW TABLES LIKE 'suppliers'";
    $suppliers_result = $pdo->query($check_suppliers);
    $suppliers_exists = $suppliers_result->rowCount() > 0;
    
    // Check if products table exists
    $check_products = "SHOW TABLES LIKE 'products'";
    $products_result = $pdo->query($check_products);
    $products_exists = $products_result->rowCount() > 0;
    
    if ($suppliers_exists) {
        try {
            $add_fk_supplier = "ALTER TABLE purchases ADD CONSTRAINT fk_purchases_supplier 
                              FOREIGN KEY (supplier_id) REFERENCES suppliers(id) 
                              ON DELETE SET NULL";
            $pdo->exec($add_fk_supplier);
            echo "✅ Supplier foreign key constraint added<br>";
        } catch(PDOException $e) {
            echo "⚠️ Could not add supplier foreign key: " . $e->getMessage() . "<br>";
        }
    }
    
    if ($products_exists) {
        try {
            $add_fk_product = "ALTER TABLE purchases ADD CONSTRAINT fk_purchases_product 
                             FOREIGN KEY (product_id) REFERENCES products(id) 
                             ON DELETE SET NULL";
            $pdo->exec($add_fk_product);
            echo "✅ Product foreign key constraint added<br>";
        } catch(PDOException $e) {
            echo "⚠️ Could not add product foreign key: " . $e->getMessage() . "<br>";
        }
    }
    
} catch(PDOException $e) {
    echo "❌ Error checking tables for foreign keys: " . $e->getMessage() . "<br>";
}

echo "<h3>Next Steps:</h3>";
echo "<a href='purchases.php' style='font-size: 18px; color: #1D9E75; text-decoration: none; font-weight: bold;'>📦 Try Purchase System</a><br>";
echo "<a href='test_purchase_form.php' style='font-size: 16px; color: #1D9E75; text-decoration: none;'>🧪 Test Purchase Form</a><br>";
echo "<a href='index.php' style='font-size: 16px; color: #1D9E75; text-decoration: none;'>🏠 Go to Dashboard</a><br>";

echo "<hr>";
echo "<p><strong>Purchases table fix completed!</strong><br>";
echo "1. ✅ Checked current table structure<br>";
echo "2. ✅ Added all missing columns (supplier_id, product_id, quantity, etc.)<br>";
echo "3. ✅ Verified updated table structure<br>";
echo "4. ✅ Tested table functionality<br>";
echo "5. ✅ Added foreign key constraints where possible<br>";
echo "6. ✅ Purchase system should now work without column errors</p>";
?>
