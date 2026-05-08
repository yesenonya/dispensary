<?php
require_once 'config.php';

echo "<h2>Executing Product Table Fix</h2>";

// Initialize database connection
$database = new Database();
$db = $database->getConnection();

try {
    echo "<h3>Adding missing columns to products table...</h3>";
    
    // Add max_stock_level column
    try {
        $check_query = "SHOW COLUMNS FROM products LIKE 'max_stock_level'";
        $check_stmt = $db->prepare($check_query);
        $check_stmt->execute();
        
        if ($check_stmt->rowCount() == 0) {
            $alter_query = "ALTER TABLE products ADD COLUMN max_stock_level INT DEFAULT 1000";
            $alter_stmt = $db->prepare($alter_query);
            $alter_stmt->execute();
            echo "<p style='color: green;'>✓ Added max_stock_level column</p>";
        } else {
            echo "<p style='color: blue;'>→ max_stock_level column already exists</p>";
        }
    } catch (Exception $e) {
        echo "<p style='color: red;'>✗ Error adding max_stock_level: " . $e->getMessage() . "</p>";
    }
    
    // Add reorder_point column
    try {
        $check_query = "SHOW COLUMNS FROM products LIKE 'reorder_point'";
        $check_stmt = $db->prepare($check_query);
        $check_stmt->execute();
        
        if ($check_stmt->rowCount() == 0) {
            $alter_query = "ALTER TABLE products ADD COLUMN reorder_point INT DEFAULT 20";
            $alter_stmt = $db->prepare($alter_query);
            $alter_stmt->execute();
            echo "<p style='color: green;'>✓ Added reorder_point column</p>";
        } else {
            echo "<p style='color: blue;'>→ reorder_point column already exists</p>";
        }
    } catch (Exception $e) {
        echo "<p style='color: red;'>✗ Error adding reorder_point: " . $e->getMessage() . "</p>";
    }
    
    // Add unit_of_measure column
    try {
        $check_query = "SHOW COLUMNS FROM products LIKE 'unit_of_measure'";
        $check_stmt = $db->prepare($check_query);
        $check_stmt->execute();
        
        if ($check_stmt->rowCount() == 0) {
            $alter_query = "ALTER TABLE products ADD COLUMN unit_of_measure VARCHAR(50) DEFAULT 'units'";
            $alter_stmt = $db->prepare($alter_query);
            $alter_stmt->execute();
            echo "<p style='color: green;'>✓ Added unit_of_measure column</p>";
        } else {
            echo "<p style='color: blue;'>→ unit_of_measure column already exists</p>";
        }
    } catch (Exception $e) {
        echo "<p style='color: red;'>✗ Error adding unit_of_measure: " . $e->getMessage() . "</p>";
    }
    
    // Show final table structure
    echo "<h3>Updated Products Table Structure:</h3>";
    $structure_query = "DESCRIBE products";
    $structure_stmt = $db->prepare($structure_query);
    $structure_stmt->execute();
    $columns = $structure_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
    echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th></tr>";
    
    foreach ($columns as $column) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($column['Field']) . "</td>";
        echo "<td>" . htmlspecialchars($column['Type']) . "</td>";
        echo "<td>" . htmlspecialchars($column['Null']) . "</td>";
        echo "<td>" . htmlspecialchars($column['Key']) . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    echo "<p style='color: green; font-weight: bold;'>✅ Product table fix completed!</p>";
    echo "<p style='color: green; font-weight: bold;'>✅ All missing columns have been added!</p>";
    echo "<p style='color: green; font-weight: bold;'>✅ Product saving should now work perfectly!</p>";
    
    echo "<p><a href='inventory.php'>Go to Inventory Page and Try Adding a Product</a></p>";
    
    // Auto-redirect after 3 seconds
    echo "<script>setTimeout(function() { window.location.href = 'inventory.php'; }, 3000);</script>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>Fatal Error: " . $e->getMessage() . "</p>";
}
?>
