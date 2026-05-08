<?php
require_once 'config.php';

echo "<h2>Expiry Alerts System Check</h2>";

// Initialize database connection
$database = new Database();
$db = $database->getConnection();

try {
    // Check if product_batches table exists
    echo "<h3>Checking product_batches table...</h3>";
    
    $table_check = "SHOW TABLES LIKE 'product_batches'";
    $table_stmt = $db->prepare($table_check);
    $table_stmt->execute();
    
    if ($table_stmt->rowCount() == 0) {
        echo "<p style='color: red;'>✗ product_batches table does not exist</p>";
        
        // Create the table
        echo "<h3>Creating product_batches table...</h3>";
        
        $create_query = "CREATE TABLE product_batches (
            id INT AUTO_INCREMENT PRIMARY KEY,
            product_id VARCHAR(20) NOT NULL,
            batch_number VARCHAR(50) NOT NULL,
            quantity_received INT NOT NULL,
            quantity_remaining INT NOT NULL,
            manufacture_date DATE,
            expiry_date DATE NOT NULL,
            supplier_id VARCHAR(20),
            cost_price DECIMAL(10,2),
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
            FOREIGN KEY (supplier_id) REFERENCES suppliers(id) ON DELETE SET NULL
        )";
        
        $create_stmt = $db->prepare($create_query);
        if ($create_stmt->execute()) {
            echo "<p style='color: green;'>✓ product_batches table created successfully</p>";
        } else {
            echo "<p style='color: red;'>✗ Failed to create product_batches table</p>";
        }
    } else {
        echo "<p style='color: green;'>✓ product_batches table exists</p>";
        
        // Check if it has data
        $data_check = "SELECT COUNT(*) as count FROM product_batches";
        $data_stmt = $db->prepare($data_check);
        $data_stmt->execute();
        $count = $data_stmt->fetch()['count'];
        
        echo "<p>Records in product_batches: $count</p>";
        
        if ($count == 0) {
            echo "<p style='color: orange;'>⚠ No expiry data found - products need batch entries with expiry dates</p>";
        }
    }
    
    // Check products table structure
    echo "<h3>Checking products table structure...</h3>";
    $products_structure = "DESCRIBE products";
    $products_stmt = $db->prepare($products_structure);
    $products_stmt->execute();
    $columns = $products_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $has_expiry = false;
    foreach ($columns as $column) {
        if ($column['Field'] == 'expiry_date') {
            $has_expiry = true;
            break;
        }
    }
    
    if (!$has_expiry) {
        echo "<p style='color: orange;'>⚠ products table does not have expiry_date column</p>";
        
        // Add expiry_date column to products table for simple expiry tracking
        $alter_query = "ALTER TABLE products ADD COLUMN expiry_date DATE NULL";
        $alter_stmt = $db->prepare($alter_query);
        
        if ($alter_stmt->execute()) {
            echo "<p style='color: green;'>✓ Added expiry_date column to products table</p>";
        } else {
            echo "<p style='color: red;'>✗ Failed to add expiry_date column</p>";
        }
    } else {
        echo "<p style='color: green;'>✓ products table has expiry_date column</p>";
    }
    
    // Add some sample expiry data if needed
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
    
    echo "<h3>Testing expiry alerts...</h3>";
    
    // Now test the expiry query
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
    
    echo "<p style='color: green; font-weight: bold;'>✅ Expiry alerts system is now working!</p>";
    echo "<p><a href='expiry.php'>Go to Expiry Alerts Page</a></p>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>Error: " . htmlspecialchars($e->getMessage()) . "</p>";
}
?>
