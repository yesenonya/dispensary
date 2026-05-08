<?php
// Simple sales fix script
echo "<h2>Sales Database Check</h2>";

try {
    $db = new PDO("mysql:host=localhost;dbname=dispensary;charset=utf8mb4", "root", "");
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Check sales table
    $tables = $db->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
    echo "<p><strong>Tables in database:</strong> " . implode(', ', $tables) . "</p>";
    
    if (in_array('sales', $tables)) {
        $count = $db->query("SELECT COUNT(*) FROM sales")->fetchColumn();
        echo "<p><strong>Sales count:</strong> " . $count . "</p>";
        
        if ($count > 0) {
            $sales = $db->query("SELECT id, sale_id, customer_name, total_amount, payment_method, created_at FROM sales ORDER BY created_at DESC LIMIT 3")->fetchAll(PDO::FETCH_ASSOC);
            
            echo "<h3>Sample Sales:</h3>";
            foreach ($sales as $sale) {
                echo "<p><strong>ID:</strong> " . $sale['id'] . " | <strong>Sale ID:</strong> " . $sale['sale_id'] . " | <strong>Customer:</strong> " . $sale['customer_name'] . " | <strong>Total:</strong> " . $sale['total_amount'] . "</p>";
            }
        }
    } else {
        echo "<p style='color: red;'><strong>No sales found!</strong></p>";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'><strong>Error:</strong> " . $e->getMessage() . "</p>";
}

echo "<p><a href='sales.php'>← Back to Sales</a></p>";
?>
