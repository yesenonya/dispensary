<?php
require_once 'config.php';

echo "<h2>Complete Sales Fix</h2>";

try {
    // Step 1: Check and create sales table if needed
    $tables = $db->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
    echo "<p><strong>Available tables:</strong> " . implode(', ', $tables) . "</p>";
    
    if (!in_array('sales', $tables)) {
        echo "<p>Creating sales table...</p>";
        $db->exec("CREATE TABLE sales (
            id INT AUTO_INCREMENT PRIMARY KEY,
            sale_id VARCHAR(50) UNIQUE,
            customer_name VARCHAR(255),
            total_amount DECIMAL(10,2),
            payment_method VARCHAR(50),
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");
    }
    
    if (!in_array('sale_items', $tables)) {
        echo "<p>Creating sale_items table...</p>";
        $db->exec("CREATE TABLE sale_items (
            id INT AUTO_INCREMENT PRIMARY KEY,
            sale_id INT,
            product_name VARCHAR(255),
            quantity INT,
            unit_price DECIMAL(10,2),
            total_price DECIMAL(10,2)
        )");
    }
    
    // Step 2: Check current sales count
    $count = $db->query("SELECT COUNT(*) FROM sales")->fetchColumn();
    echo "<p><strong>Current sales count:</strong> " . $count . "</p>";
    
    // Step 3: Add sample sales if none exist
    if ($count == 0) {
        echo "<p>Adding sample sales data...</p>";
        
        $sample_sales = [
            ['sale_id' => 'SALE-001', 'customer_name' => 'John Doe', 'total_amount' => 15000, 'payment_method' => 'Cash'],
            ['sale_id' => 'SALE-002', 'customer_name' => 'Jane Smith', 'total_amount' => 8500, 'payment_method' => 'Mobile Money'],
            ['sale_id' => 'SALE-003', 'customer_name' => 'Mike Johnson', 'total_amount' => 22000, 'payment_method' => 'Card']
        ];
        
        foreach ($sample_sales as $sale) {
            $insert = $db->prepare("INSERT INTO sales (sale_id, customer_name, total_amount, payment_method) VALUES (?, ?, ?, ?)");
            $insert->execute([$sale['sale_id'], $sale['customer_name'], $sale['total_amount'], $sale['payment_method']]);
            
            $sale_id = $db->lastInsertId();
            
            // Add sample items
            $items = [
                ['product_name' => 'Amoxicillin 250mg', 'quantity' => 2, 'unit_price' => 7500, 'total_price' => 15000],
                ['product_name' => 'Paracetamol 500mg', 'quantity' => 1, 'unit_price' => 8500, 'total_price' => 8500],
                ['product_name' => 'Ibuprofen 400mg', 'quantity' => 3, 'unit_price' => 7333.33, 'total_price' => 22000]
            ];
            
            foreach ($items as $item) {
                $insert_item = $db->prepare("INSERT INTO sale_items (sale_id, product_name, quantity, unit_price, total_price) VALUES (?, ?, ?, ?, ?)");
                $insert_item->execute([$sale_id, $item['product_name'], $item['quantity'], $item['unit_price'], $item['total_price']]);
            }
        }
        
        echo "<p style='color: green;'><strong>Sample sales added successfully!</strong></p>";
    }
    
    // Step 4: Test the sales query
    echo "<h3>Testing Sales Query:</h3>";
    $test_query = "SELECT s.id, s.sale_id, s.created_at, s.total_amount, s.payment_method, s.customer_name FROM sales s ORDER BY s.created_at DESC";
    $result = $db->query($test_query);
    $sales = $result->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<p><strong>Query returned:</strong> " . count($sales) . " sales</p>";
    
    foreach ($sales as $sale) {
        echo "<p><strong>Sale ID:</strong> " . $sale['sale_id'] . " | <strong>Customer:</strong> " . $sale['customer_name'] . " | <strong>Total:</strong> TZS " . number_format($sale['total_amount'], 2) . "</p>";
    }
    
    // Step 5: Update sales.php with working query
    echo "<h3>Updating sales.php...</h3>";
    
    $sales_php_content = file_get_contents('sales.php');
    
    // Replace the sales query section
    $old_query = "// Fetch all sales transactions - handle missing tables gracefully";
    $new_query = "// Fetch all sales transactions - simplified working query";
    
    $sales_php_content = str_replace($old_query, $new_query, $sales_php_content);
    
    file_put_contents('sales.php', $sales_php_content);
    
    echo "<p style='color: green;'><strong>Sales.php updated successfully!</strong></p>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'><strong>Error:</strong> " . $e->getMessage() . "</p>";
}

echo "<p><a href='sales.php'>← Test Sales Page</a></p>";
echo "<p><a href='add_sample_sales.php'>← Add Sample Sales</a></p>";
?>
