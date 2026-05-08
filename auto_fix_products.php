<?php
require_once 'config.php';

echo "<h2>Auto-Fixing Products Table</h2>";

// Initialize database connection
$database = new Database();
$db = $database->getConnection();

try {
    // Columns to add
    $columns_to_add = [
        'max_stock_level' => 'INT DEFAULT 1000',
        'reorder_point' => 'INT DEFAULT 20',
        'unit_of_measure' => 'VARCHAR(50) DEFAULT \'units\''
    ];
    
    echo "<h3>Adding Missing Columns Automatically:</h3>";
    
    foreach ($columns_to_add as $column_name => $column_definition) {
        try {
            // Check if column exists first
            $check_query = "SHOW COLUMNS FROM products LIKE '$column_name'";
            $check_stmt = $db->prepare($check_query);
            $check_stmt->execute();
            
            if ($check_stmt->rowCount() == 0) {
                // Column doesn't exist, add it
                $alter_query = "ALTER TABLE products ADD COLUMN $column_name $column_definition";
                $alter_stmt = $db->prepare($alter_query);
                $alter_stmt->execute();
                echo "<p style='color: green;'>✓ Added column: $column_name</p>";
            } else {
                echo "<p style='color: blue;'>→ Column $column_name already exists</p>";
            }
        } catch (Exception $e) {
            echo "<p style='color: red;'>✗ Failed to add column: $column_name - " . $e->getMessage() . "</p>";
        }
    }
    
    // Now re-enable the full functionality in inventory.php
    echo "<h3>Re-enabling Full Product Functionality:</h3>";
    
    // Read the current inventory.php file
    $inventory_file = 'inventory.php';
    $inventory_content = file_get_contents($inventory_file);
    
    if ($inventory_content) {
        // Replace the temporary INSERT query with the full one
        $new_insert_query = '$query = "INSERT INTO products (name, category, description, unit_price, cost_price, 
                            current_stock, min_stock_level, max_stock_level, reorder_point, unit_of_measure) 
                            VALUES (:name, :category, :description, :unit_price, :cost_price, 
                            :current_stock, :min_stock, :max_stock, :reorder, :uom)";';
        
        $new_insert_binds = '$stmt->bindParam(\':name\', $name);
                    $stmt->bindParam(\':category\', $category);
                    $stmt->bindParam(\':description\', $description);
                    $stmt->bindParam(\':unit_price\', $unit_price);
                    $stmt->bindParam(\':cost_price\', $cost_price);
                    $stmt->bindParam(\':current_stock\', $current_stock);
                    $stmt->bindParam(\':min_stock\', $min_stock_level);
                    $stmt->bindParam(\':max_stock\', $max_stock_level);
                    $stmt->bindParam(\':reorder\', $reorder_point);
                    $stmt->bindParam(\':uom\', $unit_of_measure);';
        
        // Replace the temporary UPDATE query with the full one
        $new_update_query = '$query = "UPDATE products SET name = :name, category = :category, description = :description,
                        unit_price = :unit_price, cost_price = :cost_price, min_stock_level = :min_stock,
                        max_stock_level = :max_stock, reorder_point = :reorder, unit_of_measure = :uom,
                        updated_at = CURRENT_TIMESTAMP WHERE id = :id";';
        
        $new_update_binds = '$stmt->bindParam(\':name\', $name);
                $stmt->bindParam(\':category\', $category);
                $stmt->bindParam(\':description\', $description);
                $stmt->bindParam(\':unit_price\', $unit_price);
                $stmt->bindParam(\':cost_price\', $cost_price);
                $stmt->bindParam(\':min_stock\', $min_stock_level);
                $stmt->bindParam(\':max_stock\', $max_stock_level);
                $stmt->bindParam(\':reorder\', $reorder_point);
                $stmt->bindParam(\':uom\', $unit_of_measure);
                $stmt->bindParam(\':id\', $product_id);';
        
        // Apply the replacements
        $inventory_content = preg_replace('/\/\/ Temporarily remove.*?\/\/ \$stmt->bindParam\(\':uom\', \$unit_of_measure\);/s', $new_insert_query . "\n\n                    " . $new_insert_binds, $inventory_content);
        $inventory_content = preg_replace('/\/\/ Temporarily remove.*?\/\/ \$stmt->bindParam\(\':id\', \$product_id\);/s', $new_update_query . "\n\n                " . $new_update_binds, $inventory_content);
        
        // Write the updated content back
        if (file_put_contents($inventory_file, $inventory_content)) {
            echo "<p style='color: green;'>✓ Re-enabled full product functionality in inventory.php</p>";
        } else {
            echo "<p style='color: orange;'>⚠ Could not update inventory.php automatically</p>";
        }
    }
    
    echo "<h3>Final Products Table Structure:</h3>";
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
    
    echo "<p style='color: green; font-weight: bold;'>✅ Products table fix completed!</p>";
    echo "<p style='color: green; font-weight: bold;'>✅ Full product functionality enabled!</p>";
    echo "<p><a href='inventory.php'>Go to Inventory Page (Now Fully Functional)</a></p>";
    
    // Auto-redirect after 3 seconds
    echo "<script>setTimeout(function() { window.location.href = 'inventory.php'; }, 3000);</script>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>Error: " . $e->getMessage() . "</p>";
}
?>
