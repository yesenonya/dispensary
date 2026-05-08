<?php
require_once 'config.php';

echo "<h2>Product Issue Diagnosis</h2>";

// Initialize database connection
$database = new Database();
$db = $database->getConnection();

try {
    // Check current products table structure
    echo "<h3>Current Products Table Structure:</h3>";
    $structure_query = "DESCRIBE products";
    $structure_stmt = $db->prepare($structure_query);
    $structure_stmt->execute();
    $columns = $structure_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
    echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th></tr>";
    
    $required_columns = ['name', 'category', 'description', 'unit_price', 'cost_price', 'current_stock', 'min_stock_level', 'max_stock_level', 'reorder_point', 'unit_of_measure'];
    $missing_columns = [];
    
    foreach ($columns as $column) {
        $field_name = $column['Field'];
        $status = in_array($field_name, $required_columns) ? "✓" : "○";
        $color = in_array($field_name, $required_columns) ? "green" : "gray";
        
        echo "<tr>";
        echo "<td>$status " . htmlspecialchars($field_name) . "</td>";
        echo "<td>" . htmlspecialchars($column['Type']) . "</td>";
        echo "<td>" . htmlspecialchars($column['Null']) . "</td>";
        echo "<td>" . htmlspecialchars($column['Key']) . "</td>";
        echo "</tr>";
        
        if (in_array($field_name, $required_columns)) {
            $key = array_search($field_name, $required_columns);
            unset($required_columns[$key]);
        }
    }
    echo "</table>";
    
    if (!empty($required_columns)) {
        echo "<h3 style='color: red;'>Missing Required Columns:</h3>";
        foreach ($required_columns as $missing) {
            echo "<p style='color: red;'>✗ $missing</p>";
            $missing_columns[] = $missing;
        }
    } else {
        echo "<h3 style='color: green;'>✅ All Required Columns Present</h3>";
    }
    
    // Test a simple product insertion
    echo "<h3>Testing Product Insertion:</h3>";
    
    if (empty($missing_columns)) {
        try {
            $test_query = "INSERT INTO products (name, category, description, unit_price, cost_price, 
                            current_stock, min_stock_level, max_stock_level, reorder_point, unit_of_measure) 
                            VALUES (:name, :category, :description, :unit_price, :cost_price, 
                            :current_stock, :min_stock, :max_stock, :reorder, :uom)";
            
            $test_stmt = $db->prepare($test_query);
            $test_stmt->bindParam(':name', $test_name);
            $test_stmt->bindParam(':category', $test_category);
            $test_stmt->bindParam(':description', $test_description);
            $test_stmt->bindParam(':unit_price', $test_unit_price);
            $test_stmt->bindParam(':cost_price', $test_cost_price);
            $test_stmt->bindParam(':current_stock', $test_current_stock);
            $test_stmt->bindParam(':min_stock', $test_min_stock);
            $test_stmt->bindParam(':max_stock', $test_max_stock);
            $test_stmt->bindParam(':reorder', $test_reorder);
            $test_stmt->bindParam(':uom', $test_uom);
            
            $test_name = "Test Product";
            $test_category = "Test Category";
            $test_description = "Test Description";
            $test_unit_price = 10.50;
            $test_cost_price = 5.25;
            $test_current_stock = 100;
            $test_min_stock = 10;
            $test_max_stock = 1000;
            $test_reorder = 20;
            $test_uom = "units";
            
            if ($test_stmt->execute()) {
                echo "<p style='color: green;'>✅ Test insertion successful!</p>";
                
                // Clean up test product
                $delete_query = "DELETE FROM products WHERE name = 'Test Product' AND category = 'Test Category'";
                $delete_stmt = $db->prepare($delete_query);
                $delete_stmt->execute();
                
                echo "<p style='color: green;'>✅ Product saving should work!</p>";
            } else {
                echo "<p style='color: red;'>✗ Test insertion failed!</p>";
                $error_info = $test_stmt->errorInfo();
                echo "<p style='color: red;'>Error: " . htmlspecialchars($error_info[2]) . "</p>";
            }
        } catch (Exception $e) {
            echo "<p style='color: red;'>✗ Test insertion exception: " . htmlspecialchars($e->getMessage()) . "</p>";
        }
    } else {
        echo "<p style='color: orange;'>⚠ Cannot test insertion - missing columns</p>";
    }
    
    // Provide fix if needed
    if (!empty($missing_columns)) {
        echo "<h3>Auto-Fix Available:</h3>";
        echo "<p><a href='execute_product_fix.php'>Run Auto-Fix Script</a></p>";
    }
    
    echo "<p><a href='inventory.php'>Go to Inventory Page</a></p>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>Database Error: " . htmlspecialchars($e->getMessage()) . "</p>";
}
?>
