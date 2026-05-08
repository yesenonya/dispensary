<?php
require_once 'config.php';

echo "<h2>TEST SALES COMPLETION</h2>";

try {
    // Test database connection
    $db = new PDO("mysql:host=localhost;dbname=ebenezer_dispensary;charset=utf8mb4", "root", "");
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<p>✅ Database connected</p>";
    
    // Test sales table structure
    $result = $db->query("DESCRIBE sales");
    $columns = $result->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<h3>Sales Table Structure:</h3>";
    echo "<table border='1'>";
    echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th></tr>";
    foreach ($columns as $column) {
        echo "<tr>";
        echo "<td>" . $column['Field'] . "</td>";
        echo "<td>" . $column['Type'] . "</td>";
        echo "<td>" . $column['Null'] . "</td>";
        echo "<td>" . $column['Key'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    // Test manual insert
    echo "<h3>Testing Manual Sales Insert:</h3>";
    
    $test_sale_id = 'MANUAL-' . date('YmdHis');
    $test_customer = 'Manual Test Customer';
    $test_total = 12500;
    $test_payment = 'Cash';
    
    $insert_query = "INSERT INTO sales (sale_id, customer_name, total_amount, payment_method, created_at) 
                   VALUES (:sale_id, :customer_name, :total, :payment_method, NOW())";
    
    echo "<p><strong>Query:</strong> " . htmlspecialchars($insert_query) . "</p>";
    
    $stmt = $db->prepare($insert_query);
    $stmt->bindParam(':sale_id', $test_sale_id);
    $stmt->bindParam(':customer_name', $test_customer);
    $stmt->bindParam(':total', $test_total);
    $stmt->bindParam(':payment_method', $test_payment);
    
    $result = $stmt->execute();
    
    if ($result) {
        echo "<p style='color: green;'>✅ Manual insert successful!</p>";
        echo "<p><strong>Sale ID:</strong> " . $test_sale_id . "</p>";
        echo "<p><strong>Customer:</strong> " . $test_customer . "</p>";
        echo "<p><strong>Total:</strong> TZS " . number_format($test_total, 2) . "</p>";
    } else {
        echo "<p style='color: red;'>❌ Manual insert failed!</p>";
        echo "<p><strong>Error:</strong> " . implode(', ', $stmt->errorInfo()) . "</p>";
    }
    
    // Check current sales
    echo "<h3>All Sales in Database:</h3>";
    $check_query = "SELECT id, sale_id, customer_name, total_amount, payment_method, created_at 
                     FROM sales 
                     ORDER BY created_at DESC";
    
    $sales_result = $db->query($check_query);
    $all_sales = $sales_result->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<p><strong>Total sales:</strong> " . count($all_sales) . "</p>";
    
    if (!empty($all_sales)) {
        echo "<table border='1' style='width:100%; border-collapse: collapse;'>";
        echo "<tr><th>ID</th><th>Sale ID</th><th>Customer</th><th>Total</th><th>Payment</th><th>Date</th></tr>";
        
        foreach ($all_sales as $sale) {
            echo "<tr>";
            echo "<td>" . $sale['id'] . "</td>";
            echo "<td><strong>" . htmlspecialchars($sale['sale_id']) . "</strong></td>";
            echo "<td>" . htmlspecialchars($sale['customer_name']) . "</td>";
            echo "<td>TZS " . number_format($sale['total_amount'], 2) . "</td>";
            echo "<td>" . htmlspecialchars($sale['payment_method']) . "</td>";
            echo "<td>" . date('M j, Y H:i', strtotime($sale['created_at'])) . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    
    echo "<h3>CONCLUSION:</h3>";
    echo "<p>If you can see this manual test sale above, then the database insert works.</p>";
    echo "<p>The issue might be in the sales.php form submission process.</p>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'><strong>Error:</strong> " . $e->getMessage() . "</p>";
}

echo "<hr>";
echo "<p><strong>NEXT STEPS:</strong></p>";
echo "<p>1. If manual test works, the issue is in sales.php form processing</p>";
echo "<p>2. Check XAMPP error logs for sales.php errors</p>";
echo "<p>3. Test the actual sales form on sales.php</p>";
?>
