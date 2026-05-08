<?php
require_once 'config.php';

echo "<h2>Add Sample Sales Data</h2>";

try {
    // Check if sales table exists and has data
    $count_check = $db->query("SELECT COUNT(*) FROM sales");
    $sales_count = $count_check->fetchColumn();
    
    echo "<p><strong>Current sales count:</strong> " . $sales_count . "</p>";
    
    if ($sales_count == 0) {
        echo "<p>Adding sample sales data...</p>";
        
        // Insert sample sales
        $sample_sales = [
            [
                'sale_id' => 'RCP-20250507-001',
                'customer_name' => 'John Doe',
                'total_amount' => 15000.00,
                'payment_method' => 'Cash'
            ],
            [
                'sale_id' => 'RCP-20250507-002', 
                'customer_name' => 'Jane Smith',
                'total_amount' => 8500.00,
                'payment_method' => 'Mobile Money'
            ],
            [
                'sale_id' => 'RCP-20250507-003',
                'customer_name' => 'Mike Johnson', 
                'total_amount' => 22000.00,
                'payment_method' => 'Card'
            ]
        ];
        
        foreach ($sample_sales as $sale) {
            $insert = $db->prepare("INSERT INTO sales (sale_id, customer_name, total_amount, payment_method, created_at) VALUES (?, ?, ?, ?, NOW())");
            $insert->execute([$sale['sale_id'], $sale['customer_name'], $sale['total_amount'], $sale['payment_method']]);
            
            $sale_id = $db->lastInsertId();
            
            // Add sample sale items
            $items = [
                ['product_name' => 'Amoxicillin 250mg', 'quantity' => 2, 'unit_price' => 5000.00, 'total_price' => 10000.00],
                ['product_name' => 'Paracetamol 500mg', 'quantity' => 1, 'unit_price' => 8500.00, 'total_price' => 8500.00],
                ['product_name' => 'Ibuprofen 400mg', 'quantity' => 3, 'unit_price' => 2000.00, 'total_price' => 6000.00]
            ];
            
            foreach ($items as $item) {
                $insert_item = $db->prepare("INSERT INTO sale_items (sale_id, product_id, product_name, quantity, unit_price, total_price) VALUES (?, 1, ?, ?, ?, ?)");
                $insert_item->execute([$sale_id, $item['product_name'], $item['quantity'], $item['unit_price'], $item['total_price']]);
            }
        }
        
        echo "<p style='color: green;'><strong>Sample sales added successfully!</strong></p>";
        echo "<p><strong>Sales added:</strong> " . count($sample_sales) . "</p>";
        
    } else {
        echo "<p>Sales data already exists in database.</p>";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'><strong>Error:</strong> " . $e->getMessage() . "</p>";
}

echo "<p><a href='sales.php'>← Back to Sales Page</a></p>";
?>
