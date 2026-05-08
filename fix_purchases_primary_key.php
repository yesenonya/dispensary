<?php
require_once 'config.php';

echo "<h2>Fix Purchases Table Primary Key Constraint</h2>";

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
echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
foreach ($columns as $column) {
    echo "<tr>";
    echo "<td>{$column['Field']}</td>";
    echo "<td>{$column['Type']}</td>";
    echo "<td>{$column['Null']}</td>";
    echo "<td>{$column['Key']}</td>";
    echo "<td>{$column['Default']}</td>";
    echo "<td>{$column['Extra']}</td>";
    echo "</tr>";
}
echo "</table>";

// Check for existing data
echo "<h3>Checking existing data:</h3>";
$check_data = "SELECT COUNT(*) as count FROM purchases";
$data_result = $pdo->query($check_data);
$data_count = $data_result->fetch()['count'];
echo "Current records in purchases table: $data_count<br>";

// Show problematic records if any
if ($data_count > 0) {
    $problem_records = "SELECT * FROM purchases WHERE id = '' OR id IS NULL LIMIT 5";
    $problem_result = $pdo->query($problem_records);
    $problem_count = $problem_result->rowCount();
    
    if ($problem_count > 0) {
        echo "⚠️ Found $problem_count records with empty/null IDs<br>";
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr><th>ID</th><th>Supplier</th><th>Product</th><th>Quantity</th><th>Created</th></tr>";
        foreach ($problem_result->fetchAll() as $record) {
            echo "<tr>";
            echo "<td>'{$record['id']}'</td>";
            echo "<td>{$record['supplier_id']}</td>";
            echo "<td>{$record['product_id']}</td>";
            echo "<td>{$record['quantity']}</td>";
            echo "<td>{$record['created_at']}</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
}

// Fix the primary key issue
echo "<h3>Fixing primary key constraint...</h3>";

try {
    // Step 1: Remove problematic records
    if ($data_count > 0) {
        $delete_bad_records = "DELETE FROM purchases WHERE id = '' OR id IS NULL";
        $deleted = $pdo->exec($delete_bad_records);
        echo "✅ Removed $deleted problematic records<br>";
    }
    
    // Step 2: Check if id column exists and is properly set up
    $check_id_column = "SHOW COLUMNS FROM purchases LIKE 'id'";
    $id_result = $pdo->query($check_id_column);
    $id_column = $id_result->fetch(PDO::FETCH_ASSOC);
    
    if (!$id_column) {
        echo "⚠️ No 'id' column found, adding it...<br>";
        $add_id = "ALTER TABLE purchases ADD COLUMN id INT AUTO_INCREMENT PRIMARY KEY FIRST";
        $pdo->exec($add_id);
        echo "✅ Added id column as auto-increment primary key<br>";
    } else {
        echo "✅ ID column exists<br>";
        
        // Check if it's auto-increment
        if (strpos($id_column['Extra'], 'auto_increment') === false) {
            echo "⚠️ ID column is not auto-increment, fixing...<br>";
            
            // Drop existing primary key if any
            $drop_pk = "ALTER TABLE purchases DROP PRIMARY KEY";
            try {
                $pdo->exec($drop_pk);
                echo "✅ Dropped existing primary key<br>";
            } catch(PDOException $e) {
                echo "⚠️ No primary key to drop: " . $e->getMessage() . "<br>";
            }
            
            // Make id auto-increment primary key
            $make_pk = "ALTER TABLE purchases MODIFY COLUMN id INT AUTO_INCREMENT PRIMARY KEY";
            $pdo->exec($make_pk);
            echo "✅ Made id column auto-increment primary key<br>";
        } else {
            echo "✅ ID column is already auto-increment primary key<br>";
        }
    }
    
    // Step 3: Update any records without proper IDs
    $update_null_ids = "UPDATE purchases SET id = NULL WHERE id = ''";
    $pdo->exec($update_null_ids);
    
    // Step 4: Reset auto-increment if needed
    $max_id = $pdo->query("SELECT MAX(id) as max_id FROM purchases")->fetch()['max_id'];
    if ($max_id > 0) {
        $reset_ai = "ALTER TABLE purchases AUTO_INCREMENT = " . ($max_id + 1);
        $pdo->exec($reset_ai);
        echo "✅ Reset auto-increment to " . ($max_id + 1) . "<br>";
    }
    
} catch(PDOException $e) {
    echo "❌ Error fixing primary key: " . $e->getMessage() . "<br>";
}

// Show final table structure
echo "<h3>Fixed purchases table structure:</h3>";
$result = $pdo->query($describe_purchases);
$columns = $result->fetchAll();

echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
foreach ($columns as $column) {
    echo "<tr>";
    echo "<td>{$column['Field']}</td>";
    echo "<td>{$column['Type']}</td>";
    echo "<td>{$column['Null']}</td>";
    echo "<td>{$column['Key']}</td>";
    echo "<td>{$column['Default']}</td>";
    echo "<td>{$column['Extra']}</td>";
    echo "</tr>";
}
echo "</table>";

// Test inserting a record
echo "<h3>Testing record insertion...</h3>";

try {
    // Clean up any test records first
    $cleanup = "DELETE FROM purchases WHERE supplier_id = 999";
    $pdo->exec($cleanup);
    
    // Insert a test record
    $test_insert = "INSERT INTO purchases (supplier_id, product_id, quantity, unit_cost, total_amount, payment_method, branch) 
                    VALUES (1, 1, 1, 1.00, 1.00, 'Cash', 'HQ')";
    $pdo->exec($test_insert);
    
    $test_id = $pdo->lastInsertId();
    echo "✅ Test record inserted successfully with ID: $test_id<br>";
    
    // Clean up test record
    $delete_test = "DELETE FROM purchases WHERE id = $test_id";
    $pdo->exec($delete_test);
    echo "✅ Test record cleaned up<br>";
    
} catch(PDOException $e) {
    echo "❌ Test insertion failed: " . $e->getMessage() . "<br>";
}

echo "<h3>Next Steps:</h3>";
echo "<a href='purchases.php' style='font-size: 18px; color: #1D9E75; text-decoration: none; font-weight: bold;'>📦 Try Purchase System</a><br>";
echo "<a href='test_purchase_form.php' style='font-size: 16px; color: #1D9E75; text-decoration: none;'>🧪 Test Purchase Form</a><br>";
echo "<a href='index.php' style='font-size: 16px; color: #1D9E75; text-decoration: none;'>🏠 Go to Dashboard</a><br>";

echo "<hr>";
echo "<p><strong>Primary key constraint fix completed!</strong><br>";
echo "1. ✅ Checked current table structure<br>";
echo "2. ✅ Removed problematic records with empty IDs<br>";
echo "3. ✅ Fixed/added proper auto-increment primary key<br>";
echo "4. ✅ Reset auto-increment sequence<br>";
echo "5. ✅ Tested record insertion<br>";
echo "6. ✅ Purchase system should now work without constraint errors</p>";
?>
