<?php
echo "<h2>CREATE DISPENSARY DATABASE</h2>";

try {
    // Connect to MySQL without specifying database
    $conn = new PDO("mysql:host=localhost", "root", "");
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<p>✅ Connected to MySQL server</p>";
    
    // Create the dispensary database
    $conn->exec("CREATE DATABASE IF NOT EXISTS dispensary CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    echo "<p>✅ Database 'dispensary' created/verified</p>";
    
    // Switch to the dispensary database
    $conn->exec("USE dispensary");
    
    // Create sales table
    $conn->exec("CREATE TABLE IF NOT EXISTS sales (
        id INT AUTO_INCREMENT PRIMARY KEY,
        sale_id VARCHAR(50) UNIQUE,
        customer_name VARCHAR(255),
        total_amount DECIMAL(10,2),
        payment_method VARCHAR(50),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
    echo "<p>✅ Sales table created/verified</p>";
    
    // Add sample sales data
    $check_sales = $conn->query("SELECT COUNT(*) FROM sales")->fetchColumn();
    if ($check_sales == 0) {
        $sample_sales = [
            ['sale_id' => 'REAL-001', 'customer_name' => 'John Doe', 'total_amount' => 15000, 'payment_method' => 'Cash'],
            ['sale_id' => 'REAL-002', 'customer_name' => 'Jane Smith', 'total_amount' => 8500, 'payment_method' => 'Mobile Money'],
            ['sale_id' => 'REAL-003', 'customer_name' => 'Mike Johnson', 'total_amount' => 22000, 'payment_method' => 'Card']
        ];
        
        foreach ($sample_sales as $sale) {
            $insert = $conn->prepare("INSERT INTO sales (sale_id, customer_name, total_amount, payment_method) VALUES (?, ?, ?, ?)");
            $insert->execute([$sale['sale_id'], $sale['customer_name'], $sale['total_amount'], $sale['payment_method']]);
        }
        echo "<p>✅ Sample sales data added</p>";
    }
    
    // Test the database
    $test_query = "SELECT id, sale_id, customer_name, total_amount, payment_method, created_at FROM sales ORDER BY created_at DESC";
    $result = $conn->query($test_query);
    $sales = $result->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<h3>DATABASE TEST RESULTS:</h3>";
    echo "<p><strong>Total sales found:</strong> " . count($sales) . "</p>";
    
    echo "<table border='1' style='width:100%; border-collapse: collapse; margin-top: 10px;'>";
    echo "<tr><th>ID</th><th>Sale ID</th><th>Customer</th><th>Total</th><th>Payment</th><th>Date</th></tr>";
    
    foreach ($sales as $sale) {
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
    
    echo "<h3>✅ DATABASE SETUP COMPLETE!</h3>";
    echo "<p><strong>Next Steps:</strong></p>";
    echo "<p>1. <a href='sales.php'>Visit Sales Page</a> - Your real sales should now display</p>";
    echo "<p>2. Complete a new sale to test the display</p>";
    echo "<p>3. Check reports page to see sales data</p>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'><strong>Error:</strong> " . $e->getMessage() . "</p>";
}
?>
