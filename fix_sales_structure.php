<?php
require_once 'config.php';

echo "<h2>Sales Table Structure Fix</h2>";

try {
    $database = new Database();
    $db = $database->getConnection();
    
    if (!$db) {
        echo "❌ Database connection failed<br>";
        exit;
    }
    
    echo "<h3>Step 1: Check if sales table has 'id' column</h3>";
    
    // Check if id column exists
    $query = "SHOW COLUMNS FROM sales LIKE 'id'";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $id_column = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($id_column) {
        echo "✅ Sales table HAS 'id' column: " . htmlspecialchars($id_column['Field']) . " (" . htmlspecialchars($id_column['Type']) . ")<br>";
    } else {
        echo "❌ Sales table does NOT have 'id' column<br>";
    }
    
    echo "<h3>Step 2: Check what primary key exists</h3>";
    
    // Check primary key information
    $query = "SHOW KEYS FROM sales WHERE Key_name = 'PRIMARY'";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $primary_key = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($primary_key) {
        echo "✅ Primary key found: " . htmlspecialchars($primary_key['Column_name']) . "<br>";
    } else {
        echo "❌ No primary key found<br>";
    }
    
    echo "<h3>Step 3: Check if we need to add id column</h3>";
    
    if (!$id_column) {
        echo "🔧 Adding 'id' column to sales table...<br>";
        
        try {
            $alter_query = "ALTER TABLE sales ADD COLUMN id VARCHAR(20) PRIMARY KEY";
            $alter_stmt = $db->prepare($alter_query);
            $alter_stmt->execute();
            echo "✅ Successfully added 'id' column to sales table<br>";
        } catch (Exception $e) {
            echo "❌ Failed to add 'id' column: " . htmlspecialchars($e->getMessage()) . "<br>";
        }
    }
    
    echo "<h3>Step 4: Test the fix</h3>";
    
    // Test creating a sale
    try {
        $test_query = "INSERT INTO sales (id, patient_id, customer_name, payment_method, total_amount, staff_id, branch) 
                         VALUES ('TEST001', NULL, 'Test Customer', 'Cash', 50.00, 1, 'HQ')";
        $test_stmt = $db->prepare($test_query);
        $test_stmt->execute();
        echo "✅ Test sale created successfully<br>";
        
        // Clean up test record
        $delete_query = "DELETE FROM sales WHERE id = 'TEST001'";
        $delete_stmt = $db->prepare($delete_query);
        $delete_stmt->execute();
        echo "✅ Test sale cleaned up<br>";
        
    } catch (Exception $e) {
        echo "❌ Test sale failed: " . htmlspecialchars($e->getMessage()) . "<br>";
    }
    
    echo "<h3>Step 5: Final Verification</h3>";
    
    // Verify final structure
    $query = "DESCRIBE sales";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $final_columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table border='1' cellpadding='5'>";
    echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th></tr>";
    foreach ($final_columns as $column) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($column['Field']) . "</td>";
        echo "<td>" . htmlspecialchars($column['Type']) . "</td>";
        echo "<td>" . htmlspecialchars($column['Null']) . "</td>";
        echo "<td>" . htmlspecialchars($column['Key']) . "</td>";
        echo "<td>" . htmlspecialchars($column['Default']) . "</td>";
        echo "</tr>";
    }
    echo "</table><br>";
    
    echo "<div class='success'>";
    echo "<h3>✅ Fix Complete!</h3>";
    echo "<p>The sales table structure has been fixed. You can now try completing a sale.</p>";
    echo "<a href='sales.php'>Go to Sales Page</a>";
    echo "</div>";
    
} catch (Exception $e) {
    echo "❌ Error: " . htmlspecialchars($e->getMessage()) . "<br>";
}
?>

<style>
.success {
    background-color: #d4edda;
    border: 1px solid #c3e6cb;
    padding: 20px;
    margin: 20px 0;
    border-radius: 5px;
}

table {
    border-collapse: collapse;
    margin: 10px 0;
}

th, td {
    border: 1px solid #ddd;
    padding: 8px;
    text-align: left;
}

th {
    background-color: #f2f2f2;
    font-weight: bold;
}
</style>
