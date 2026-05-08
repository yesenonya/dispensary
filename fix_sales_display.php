<?php
require_once 'config.php';

// Test and fix sales display
echo "<h2>Sales Display Fix</h2>";

try {
    // Check if sales table exists
    $table_check = $db->query("SHOW TABLES LIKE 'sales'");
    $sales_table_exists = $table_check->rowCount() > 0;
    
    echo "<p><strong>Sales table exists:</strong> " . ($sales_table_exists ? 'YES' : 'NO') . "</p>";
    
    if ($sales_table_exists) {
echo "<h2>Sales Display Fix</h2>";

try {
    // Check if sales table exists
    $table_check = $db->query("SHOW TABLES LIKE 'sales'");
    $sales_table_exists = $table_check->rowCount() > 0;
    
    echo "<p><strong>Sales table exists:</strong> " . ($sales_table_exists ? 'YES' : 'NO') . "</p>";
    
    if ($sales_table_exists) {
        // Check if there are any sales
        $count_check = $db->query("SELECT COUNT(*) as count FROM sales");
        $sales_count = $count_check->fetch(PDO::FETCH_ASSOC)['count'];
        
        echo "<p><strong>Total sales in database:</strong> " . $sales_count . "</p>";
        
        if ($sales_count > 0) {
            // Get sample sales data
            $sample_query = "SELECT s.id, s.sale_id, s.created_at, s.total_amount, s.payment_method, s.customer_name 
                           FROM sales s 
                           ORDER BY s.created_at DESC 
                           LIMIT 5";
            
            $stmt = $db->prepare($sample_query);
            $stmt->execute();
            $sample_sales = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            echo "<h3>Sample Sales Data:</h3>";
            echo "<table border='1' style='width:100%; border-collapse: collapse;'>";
            echo "<tr><th>ID</th><th>Sale ID</th><th>Date</th><th>Customer</th><th>Total</th><th>Payment</th></tr>";
            
            foreach ($sample_sales as $sale) {
                echo "<tr>";
                echo "<td>" . $sale['id'] . "</td>";
                echo "<td>" . htmlspecialchars($sale['sale_id']) . "</td>";
                echo "<td>" . date('M j, Y H:i', strtotime($sale['created_at'])) . "</td>";
                echo "<td>" . htmlspecialchars($sale['customer_name']) . "</td>";
                echo "<td>" . formatCurrency($sale['total_amount']) . "</td>";
                echo "<td>" . htmlspecialchars($sale['payment_method']) . "</td>";
                echo "</tr>";
            }
            echo "</table>";
            
            // Check sale_items table
            $items_check = $db->query("SHOW TABLES LIKE 'sale_items'");
            $items_table_exists = $items_check->rowCount() > 0;
            
            echo "<p><strong>Sale items table exists:</strong> " . ($items_table_exists ? 'YES' : 'NO') . "</p>";
            
            if ($items_table_exists) {
                $items_count = $db->query("SELECT COUNT(*) as count FROM sale_items")->fetch(PDO::FETCH_ASSOC)['count'];
                echo "<p><strong>Total sale items in database:</strong> " . $items_count . "</p>";
            }
            
        } else {
            echo "<p style='color: red;'><strong>No sales found in database!</strong></p>";
            echo "<p>You need to add some sales data first.</p>";
        }
    } else {
        echo "<p style='color: red;'><strong>Sales table does not exist!</strong></p>";
        echo "<p>Creating sales table...</p>";
        
        // Create sales table
        $create_sales = "CREATE TABLE IF NOT EXISTS sales (
            id INT AUTO_INCREMENT PRIMARY KEY,
            sale_id VARCHAR(50) UNIQUE,
            customer_name VARCHAR(255),
            patient_id INT,
            total_amount DECIMAL(10,2),
            payment_method VARCHAR(50),
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            branch VARCHAR(100) DEFAULT 'Main'
        )";
        
        $db->exec($create_sales);
        
        // Create sale_items table
        $create_items = "CREATE TABLE IF NOT EXISTS sale_items (
            id INT AUTO_INCREMENT PRIMARY KEY,
            sale_id INT,
            product_id INT,
            product_name VARCHAR(255),
            quantity INT,
            unit_price DECIMAL(10,2),
            total_price DECIMAL(10,2),
            FOREIGN KEY (sale_id) REFERENCES sales(id) ON DELETE CASCADE
        )";
        
        $db->exec($create_items);
        
        echo "<p style='color: green;'><strong>Tables created successfully!</strong></p>";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'><strong>Error:</strong> " . $e->getMessage() . "</p>";
}

echo "<p><a href='sales.php'>← Back to Sales Page</a></p>";
?>
