<?php
/**
 * Create Sales Tables and Sample Data
 */

require_once 'config.php';

echo "<h2>🔧 Create Sales Tables and Sample Data</h2>";

try {
    $database = new Database();
    $pdo = $database->getConnection();
    
    echo "✅ Database connected<br><br>";
    
    // Step 1: Create sales table
    echo "<h3>Step 1: Creating sales table...</h3>";
    
    $pdo->exec("DROP TABLE IF EXISTS sales");
    
    $create_sales_sql = "CREATE TABLE sales (
        id INT AUTO_INCREMENT PRIMARY KEY,
        sale_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        total_amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
        payment_method VARCHAR(50) DEFAULT 'Cash',
        customer_name VARCHAR(255),
        branch VARCHAR(50) DEFAULT 'HQ',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    
    $pdo->exec($create_sales_sql);
    echo "✅ Sales table created<br><br>";
    
    // Step 2: Create sale_items table
    echo "<h3>Step 2: Creating sale_items table...</h3>";
    
    $pdo->exec("DROP TABLE IF EXISTS sale_items");
    
    $create_sale_items_sql = "CREATE TABLE sale_items (
        id INT AUTO_INCREMENT PRIMARY KEY,
        sale_id INT,
        product_id INT,
        product_name VARCHAR(255),
        quantity INT NOT NULL DEFAULT 1,
        unit_price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
        total_price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (sale_id) REFERENCES sales(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    
    $pdo->exec($create_sale_items_sql);
    echo "✅ Sale_items table created<br><br>";
    
    // Step 3: Add sample sales data
    echo "<h3>Step 3: Adding sample sales data...</h3>";
    
    // Sample sales data
    $sample_sales = [
        [
            'customer_name' => 'John Doe',
            'total_amount' => 1500.00,
            'payment_method' => 'Cash',
            'items' => [
                ['product_name' => 'Paracetamol', 'quantity' => 2, 'unit_price' => 500.00],
                ['product_name' => 'Amoxicillin', 'quantity' => 1, 'unit_price' => 500.00]
            ]
        ],
        [
            'customer_name' => 'Jane Smith',
            'total_amount' => 2500.00,
            'payment_method' => 'Mobile Money',
            'items' => [
                ['product_name' => 'Ibuprofen', 'quantity' => 3, 'unit_price' => 500.00],
                ['product_name' => 'Cough Syrup', 'quantity' => 2, 'unit_price' => 500.00]
            ]
        ],
        [
            'customer_name' => 'Mike Johnson',
            'total_amount' => 800.00,
            'payment_method' => 'Card',
            'items' => [
                ['product_name' => 'Vitamin C', 'quantity' => 2, 'unit_price' => 400.00]
            ]
        ],
        [
            'customer_name' => 'Sarah Wilson',
            'total_amount' => 3200.00,
            'payment_method' => 'Cash',
            'items' => [
                ['product_name' => 'Antibiotics', 'quantity' => 4, 'unit_price' => 800.00]
            ]
        ],
        [
            'customer_name' => 'David Brown',
            'total_amount' => 1200.00,
            'payment_method' => 'Mobile Money',
            'items' => [
                ['product_name' => 'Pain Reliever', 'quantity' => 3, 'unit_price' => 400.00]
            ]
        ]
    ];
    
    foreach ($sample_sales as $index => $sale) {
        // Insert sale
        $insert_sale_sql = "INSERT INTO sales (customer_name, total_amount, payment_method, branch) 
                           VALUES (?, ?, ?, 'HQ')";
        $stmt = $pdo->prepare($insert_sale_sql);
        $stmt->execute([$sale['customer_name'], $sale['total_amount'], $sale['payment_method']]);
        $sale_id = $pdo->lastInsertId();
        
        // Insert sale items
        foreach ($sale['items'] as $item) {
            $insert_item_sql = "INSERT INTO sale_items (sale_id, product_id, product_name, quantity, unit_price, total_price) 
                               VALUES (?, ?, ?, ?, ?, ?)";
            $stmt = $pdo->prepare($insert_item_sql);
            $stmt->execute([
                $sale_id,
                1, // sample product_id
                $item['product_name'],
                $item['quantity'],
                $item['unit_price'],
                $item['quantity'] * $item['unit_price']
            ]);
        }
        
        echo "✅ Sample sale " . ($index + 1) . " added: {$sale['customer_name']} - {$sale['total_amount']} TZS<br>";
    }
    
    echo "<br>";
    
    // Step 4: Test the sales query
    echo "<h3>Step 4: Testing sales query...</h3>";
    
    try {
        $test_query = "SELECT s.id, s.sale_date, s.total_amount, s.payment_method, s.customer_name, 
                       COUNT(si.id) as item_count, GROUP_CONCAT(si.product_name SEPARATOR ', ') as items
                       FROM sales s 
                       LEFT JOIN sale_items si ON s.id = si.sale_id 
                       WHERE s.branch = 'HQ' 
                       GROUP BY s.id 
                       ORDER BY s.sale_date DESC 
                       LIMIT 10";
        
        $stmt = $pdo->prepare($test_query);
        $stmt->execute();
        $test_sales = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo "✅ Sales query executed successfully<br>";
        echo "Found " . count($test_sales) . " sales records<br><br>";
        
        // Display sample data
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr style='background: #f2f2f2;'><th>ID</th><th>Date</th><th>Customer</th><th>Items</th><th>Total</th><th>Payment</th></tr>";
        foreach ($test_sales as $sale) {
            echo "<tr>";
            echo "<td>{$sale['id']}</td>";
            echo "<td>" . date('M j, Y H:i', strtotime($sale['sale_date'])) . "</td>";
            echo "<td>" . htmlspecialchars($sale['customer_name']) . "</td>";
            echo "<td>" . htmlspecialchars($sale['items']) . "</td>";
            echo "<td>" . number_format($sale['total_amount'], 2) . " TZS</td>";
            echo "<td>" . htmlspecialchars($sale['payment_method']) . "</td>";
            echo "</tr>";
        }
        echo "</table><br>";
        
    } catch (Exception $e) {
        echo "❌ Sales query error: " . $e->getMessage() . "<br>";
    }
    
    // Success message
    echo "<div style='background: linear-gradient(135deg, #28a745, #20c997); color: white; padding: 20px; border-radius: 10px; text-align: center;'>";
    echo "<h2>🎉 Sales Tables and Data Created Successfully!</h2>";
    echo "<p>The sales and sale_items tables have been created with sample data</p>";
    echo "<p><strong>What was created:</strong></p>";
    echo "<ul>";
    echo "<li>✅ Sales table with 5 sample transactions</li>";
    echo "<li>✅ Sale_items table with sample products</li>";
    echo "<li>✅ Sample customers and payment methods</li>";
    echo "<li>✅ Proper foreign key relationships</li>";
    echo "</ul>";
    echo "<p><strong>Your sales display will now show data properly!</strong></p>";
    echo "<div style='margin-top: 15px;'>";
    echo "<a href='sales.php' style='background: white; color: #28a745; padding: 12px 25px; text-decoration: none; border-radius: 5px; font-weight: bold; margin:5px;'>View Sales Now</a>";
    echo "</div>";
    echo "</div>";
    
} catch (Exception $e) {
    echo "<div style='background: #f8d7da; padding: 15px; border-radius: 5px; border-left: 4px solid #dc3545;'>";
    echo "<h3>❌ Error: " . $e->getMessage() . "</h3>";
    echo "<p>Please check your database connection and permissions.</p>";
    echo "</div>";
}

echo "<br><small style='color: #6c757d;'>This script creates sales tables with sample data for testing.</small>";
?>
