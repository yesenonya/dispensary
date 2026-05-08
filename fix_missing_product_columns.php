<?php
require_once 'config.php';

echo "<h2>Fix Missing Product Columns</h2>";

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
    
    echo "<h3>Adding Missing Columns:</h3>";
    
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
    
    // Show updated structure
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
    
    echo "<p style='color: green; font-weight: bold;'>Product table fix completed!</p>";
    echo "<p><a href='inventory.php'>Go to Inventory Page</a></p>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>Error: " . $e->getMessage() . "</p>";
}
?>
