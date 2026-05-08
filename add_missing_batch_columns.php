<?php
require_once 'config.php';

echo "<h2>Add Missing Batch Columns</h2>";

// Initialize database connection
$database = new Database();
$db = $database->getConnection();

try {
    // Columns that need to be added
    $columns_to_add = [
        'quantity_received' => 'INT NOT NULL DEFAULT 0',
        'quantity_remaining' => 'INT NOT NULL DEFAULT 0',
        'batch_number' => 'VARCHAR(50) NOT NULL DEFAULT \'\'',
        'manufacture_date' => 'DATE NULL',
        'supplier_id' => 'VARCHAR(20) NULL',
        'cost_price' => 'DECIMAL(10,2) NULL'
    ];
    
    echo "<h3>Adding missing columns to product_batches table...</h3>";
    
    foreach ($columns_to_add as $column_name => $column_definition) {
        try {
            // Check if column exists
            $check_query = "SHOW COLUMNS FROM product_batches LIKE '$column_name'";
            $check_stmt = $db->prepare($check_query);
            $check_stmt->execute();
            
            if ($check_stmt->rowCount() == 0) {
                // Add the column
                $alter_query = "ALTER TABLE product_batches ADD COLUMN $column_name $column_definition";
                $alter_stmt = $db->prepare($alter_query);
                $alter_stmt->execute();
                echo "<p style='color: green;'>✓ Added column: $column_name</p>";
            } else {
                echo "<p style='color: blue;'>→ Column $column_name already exists</p>";
            }
        } catch (Exception $e) {
            echo "<p style='color: red;'>✗ Error adding $column_name: " . $e->getMessage() . "</p>";
        }
    }
    
    // Show updated structure
    echo "<h3>Updated product_batches table structure:</h3>";
    $structure_query = "DESCRIBE product_batches";
    $structure_stmt = $db->prepare($structure_query);
    $structure_stmt->execute();
    $columns = $structure_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
    echo "<tr><th>Column</th><th>Type</th><th>Null</th><th>Key</th></tr>";
    
    foreach ($columns as $column) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($column['Field']) . "</td>";
        echo "<td>" . htmlspecialchars($column['Type']) . "</td>";
        echo "<td>" . htmlspecialchars($column['Null']) . "</td>";
        echo "<td>" . htmlspecialchars($column['Key']) . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    // Now add sample data
    echo "<h3>Adding sample expiry data...</h3>";
    
    // Get some products
    $products_query = "SELECT id, name FROM products LIMIT 5";
    $products_query_stmt = $db->prepare($products_query);
    $products_query_stmt->execute();
    $sample_products = $products_query_stmt->fetchAll();
    
    if (!empty($sample_products)) {
        foreach ($sample_products as $product) {
            // Check if product already has expiry data
            $expiry_check = "SELECT COUNT(*) as count FROM product_batches WHERE product_id = ?";
            $expiry_check_stmt = $db->prepare($expiry_check);
            $expiry_check_stmt->execute([$product['id']]);
            $batch_count = $expiry_check_stmt->fetch()['count'];
            
            if ($batch_count == 0) {
                // Add sample batch with expiry date
                $future_date = date('Y-m-d', strtotime('+'.rand(30, 365).' days'));
                $past_date = date('Y-m-d', strtotime('-'.rand(1, 30).' days'));
                $soon_date = date('Y-m-d', strtotime('+'.rand(1, 30).' days'));
                
                // Mix of expiry dates for testing
                $expiry_dates = [$future_date, $past_date, $soon_date];
                $selected_expiry = $expiry_dates[array_rand($expiry_dates)];
                
                $insert_batch = "INSERT INTO product_batches (product_id, batch_number, quantity_received, quantity_remaining, expiry_date) 
                               VALUES (?, ?, ?, ?, ?)";
                $insert_stmt = $db->prepare($insert_batch);
                
                $batch_number = 'BATCH-' . strtoupper(substr(md5($product['id'] . time()), 0, 8));
                
                if ($insert_stmt->execute([$product['id'], $batch_number, 100, 50, $selected_expiry])) {
                    echo "<p style='color: green;'>✓ Added sample batch for " . htmlspecialchars($product['name']) . " (expires: $selected_expiry)</p>";
                }
            }
        }
    }
    
    echo "<p style='color: green; font-weight: bold;'>✅ Product batches table fixed!</p>";
    echo "<p><a href='expiry.php'>Go to Expiry Alerts Page</a></p>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>Error: " . htmlspecialchars($e->getMessage()) . "</p>";
}
?>
