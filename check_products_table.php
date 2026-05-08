<?php
require_once 'config.php';

echo "<h2>Products Table Structure Check</h2>";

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
    
    $existing_columns = [];
    foreach ($columns as $column) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($column['Field']) . "</td>";
        echo "<td>" . htmlspecialchars($column['Type']) . "</td>";
        echo "<td>" . htmlspecialchars($column['Null']) . "</td>";
        echo "<td>" . htmlspecialchars($column['Key']) . "</td>";
        echo "</tr>";
        $existing_columns[] = $column['Field'];
    }
    echo "</table>";
    
    // Required columns for product functionality
    $required_columns = [
        'name' => 'VARCHAR(255)',
        'category' => 'VARCHAR(100)',
        'description' => 'TEXT',
        'unit_price' => 'DECIMAL(10,2)',
        'cost_price' => 'DECIMAL(10,2)',
        'current_stock' => 'INT',
        'min_stock_level' => 'INT',
        'max_stock_level' => 'INT',
        'reorder_point' => 'INT',
        'unit_of_measure' => 'VARCHAR(50)'
    ];
    
    echo "<h3>Missing Columns Analysis:</h3>";
    
    $missing_columns = [];
    foreach ($required_columns as $column_name => $column_type) {
        if (!in_array($column_name, $existing_columns)) {
            $missing_columns[$column_name] = $column_type;
            echo "<p style='color: red;'>✗ Missing column: $column_name ($column_type)</p>";
        } else {
            echo "<p style='color: green;'>✓ Column $column_name exists</p>";
        }
    }
    
    if (!empty($missing_columns)) {
        echo "<h3>SQL to Add Missing Columns:</h3>";
        echo "<textarea style='width: 100%; height: 200px; font-family: monospace;'>";
        foreach ($missing_columns as $column_name => $column_type) {
            echo "ALTER TABLE products ADD COLUMN $column_name $column_type;\n";
        }
        echo "</textarea>";
        
        echo "<p style='color: orange; font-weight: bold;'>Run the above SQL in phpMyAdmin to fix the products table.</p>";
    } else {
        echo "<p style='color: green; font-weight: bold;'>All required columns exist in products table.</p>";
    }
    
    echo "<p><a href='inventory.php'>Go to Inventory Page</a></p>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>Error: " . $e->getMessage() . "</p>";
}
?>
