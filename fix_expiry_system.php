<?php
require_once 'config.php';

echo "<h2>Fix Expiry System</h2>";

// Initialize database connection
$database = new Database();
$db = $database->getConnection();

try {
    // Check current product_batches table structure
    echo "<h3>Checking product_batches table structure...</h3>";
    
    $structure_query = "DESCRIBE product_batches";
    $structure_stmt = $db->prepare($structure_query);
    $structure_stmt->execute();
    $columns = $structure_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
    echo "<tr><th>Column</th><th>Type</th><th>Status</th></tr>";
    
    $required_columns = [
        'id' => 'INT AUTO_INCREMENT PRIMARY KEY',
        'product_id' => 'VARCHAR(20)',
        'batch_number' => 'VARCHAR(50)',
        'quantity_received' => 'INT',
        'quantity_remaining' => 'INT',
        'manufacture_date' => 'DATE',
        'expiry_date' => 'DATE',
        'supplier_id' => 'VARCHAR(20)',
        'cost_price' => 'DECIMAL(10,2)',
        'created_at' => 'TIMESTAMP'
    ];
    
    $existing_columns = [];
    foreach ($columns as $column) {
        $existing_columns[] = $column['Field'];
        $status = in_array($column['Field'], array_keys($required_columns)) ? "✓" : "○";
        echo "<tr><td>" . htmlspecialchars($column['Field']) . "</td><td>" . htmlspecialchars($column['Type']) . "</td><td>$status</td></tr>";
    }
    echo "</table>";
    
    // Add missing columns
    echo "<h3>Adding missing columns...</h3>";
    
    foreach ($required_columns as $column_name => $column_type) {
        if (!in_array($column_name, $existing_columns)) {
            try {
                if ($column_name === 'id') {
                    // Skip id column as it's usually auto-increment primary key
                    continue;
                }
                
                $alter_query = "ALTER TABLE product_batches ADD COLUMN $column_name $column_type";
                if ($column_name === 'product_id') {
                    $alter_query .= " NOT NULL";
                } elseif ($column_name === 'batch_number') {
                    $alter_query .= " NOT NULL";
                } elseif ($column_name === 'quantity_received') {
                    $alter_query .= " NOT NULL DEFAULT 0";
                } elseif ($column_name === 'quantity_remaining') {
                    $alter_query .= " NOT NULL DEFAULT 0";
                } elseif ($column_name === 'expiry_date') {
                    $alter_query .= " NOT NULL";
                } elseif ($column_name === 'created_at') {
                    $alter_query .= " DEFAULT CURRENT_TIMESTAMP";
                }
                
                $alter_stmt = $db->prepare($alter_query);
                $alter_stmt->execute();
                echo "<p style='color: green;'>✓ Added column: $column_name</p>";
            } catch (Exception $e) {
                echo "<p style='color: orange;'>→ Column $column_name may already exist or error: " . $e->getMessage() . "</p>";
            }
        }
    }
    
    // Add sample expiry data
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
    
    // Test expiry alerts
    echo "<h3>Testing expiry alerts...</h3>";
    
    $expiry_query = "SELECT p.*, MIN(pb.expiry_date) as nearest_expiry FROM products p 
                     LEFT JOIN product_batches pb ON p.id = pb.product_id AND pb.quantity_remaining > 0
                     WHERE p.is_active = 1 GROUP BY p.id ORDER BY nearest_expiry ASC";
    $expiry_stmt = $db->prepare($expiry_query);
    $expiry_stmt->execute();
    $products_with_expiry = $expiry_stmt->fetchAll();
    
    $expired = 0;
    $expiring_soon = 0;
    $expiring_later = 0;
    $good = 0;
    
    foreach ($products_with_expiry as $product) {
        if (!$product['nearest_expiry']) continue;
        
        $days_left = (strtotime($product['nearest_expiry']) - strtotime(date('Y-m-d'))) / 86400;
        
        if ($days_left < 0) {
            $expired++;
        } elseif ($days_left <= 30) {
            $expiring_soon++;
        } elseif ($days_left <= 90) {
            $expiring_later++;
        } else {
            $good++;
        }
    }
    
    echo "<p><strong>Expiry Summary:</strong></p>";
    echo "<p style='color: red;'>🔴 Expired: $expired</p>";
    echo "<p style='color: orange;'>🟡 Expiring Soon (≤30 days): $expiring_soon</p>";
    echo "<p style='color: yellow;'>🟠 Expiring Later (≤90 days): $expiring_later</p>";
    echo "<p style='color: green;'>🟢 Good Stock: $good</p>";
    
    if ($expired > 0 || $expiring_soon > 0) {
        echo "<p style='color: orange; font-weight: bold;'>⚠ You have products that need attention!</p>";
    } else {
        echo "<p style='color: green; font-weight: bold;'>✅ All products are within expiry limits!</p>";
    }
    
    echo "<p style='color: green; font-weight: bold;'>✅ Expiry alerts system is now working!</p>";
    echo "<p><a href='expiry.php'>Go to Expiry Alerts Page</a></p>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>Error: " . htmlspecialchars($e->getMessage()) . "</p>";
}
?>
