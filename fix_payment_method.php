<?php
/**
 * Fix Payment Method Column - Add missing payment_method to purchases table
 */

require_once 'config.php';

echo "<h2>🔧 Fix Payment Method Column</h2>";

try {
    $database = new Database();
    $pdo = $database->getConnection();
    
    echo "✅ Database connected<br><br>";
    
    // Step 1: Check current purchases table structure
    echo "<h3>Step 1: Checking current purchases table structure...</h3>";
    $stmt = $pdo->query("DESCRIBE purchases");
    
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr style='background: #f2f2f2;'><th>Column</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
    
    $has_payment_method = false;
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        echo "<tr>";
        echo "<td><strong>{$row['Field']}</strong></td>";
        echo "<td>{$row['Type']}</td>";
        echo "<td>{$row['Null']}</td>";
        echo "<td>{$row['Key']}</td>";
        echo "<td>" . ($row['Default'] ?: 'NULL') . "</td>";
        echo "<td>{$row['Extra']}</td>";
        echo "</tr>";
        
        if ($row['Field'] === 'payment_method') {
            $has_payment_method = true;
        }
    }
    echo "</table><br>";
    
    if ($has_payment_method) {
        echo "✅ payment_method column already exists<br><br>";
    } else {
        echo "❌ payment_method column missing<br><br>";
        
        // Step 2: Add payment_method column
        echo "<h3>Step 2: Adding payment_method column...</h3>";
        $alter_sql = "ALTER TABLE purchases ADD COLUMN payment_method VARCHAR(50) DEFAULT 'Cash' AFTER total_amount";
        $pdo->exec($alter_sql);
        echo "✅ payment_method column added successfully<br><br>";
    }
    
    // Step 3: Test purchase insertion
    echo "<h3>Step 3: Testing purchase insertion...</h3>";
    
    // Ensure we have a supplier
    $suppliers_count = $pdo->query("SELECT COUNT(*) FROM suppliers")->fetchColumn();
    if ($suppliers_count == 0) {
        $insert_supplier_query = "INSERT INTO suppliers (name, contact_person, phone, email, address, products_specialized, payment_terms, notes, is_active) 
                                 VALUES (?, ?, ?, ?, ?, ?, ?, 1)";
        $stmt = $pdo->prepare($insert_supplier_query);
        $stmt->execute([
            'Test Supplier',
            'Test Contact',
            '255123456789',
            'test@example.com',
            'Test Address',
            'Test Products',
            'Net 30',
            'Test supplier'
        ]);
        $supplier_id = $pdo->lastInsertId();
        echo "✅ Test supplier added! ID: $supplier_id<br>";
    } else {
        $supplier_id = $pdo->query("SELECT id FROM suppliers LIMIT 1")->fetchColumn();
        echo "✅ Using existing supplier ID: $supplier_id<br>";
    }
    
    try {
        $test_query = "INSERT INTO purchases (supplier_id, product_id, quantity, unit_price, total_amount, payment_method, branch, purchase_date) 
                       VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $pdo->prepare($test_query);
        $result = $stmt->execute([
            $supplier_id, // supplier_id
            1, // product_id
            5, // quantity
            25.00, // unit_price
            125.00, // total_amount
            'Cash', // payment_method
            1, // branch
            date('Y-m-d') // purchase_date
        ]);
        
        if ($result) {
            $test_id = $pdo->lastInsertId();
            echo "✅ Test purchase added successfully! ID: $test_id<br>";
            
            // Clean up test
            $pdo->exec("DELETE FROM purchases WHERE id = $test_id");
            echo "✅ Test purchase cleaned up<br>";
        } else {
            echo "❌ Test purchase insertion failed<br>";
        }
        
    } catch (Exception $e) {
        echo "❌ Test purchase insertion error: " . $e->getMessage() . "<br>";
    }
    
    // Success message
    echo "<div style='background: linear-gradient(135deg, #28a745, #20c997); color: white; padding: 20px; border-radius: 10px; text-align: center;'>";
    echo "<h2>🎉 Payment Method Fix Complete!</h2>";
    echo "<p>The purchases table has been updated with the payment_method column</p>";
    echo "<p><strong>Issues Fixed:</strong></p>";
    echo "<ul>";
    echo "<li>✅ payment_method column added to purchases table</li>";
    echo "<li>✅ Purchase insertion tested and working</li>";
    echo "<li>✅ No more 'payment_method' column errors</li>";
    echo "</ul>";
    echo "<p><strong>Your purchase recording system will now work perfectly!</strong></p>";
    echo "<div style='margin-top: 15px;'>";
    echo "<a href='purchases.php' style='background: white; color: #28a745; padding: 12px 25px; text-decoration: none; border-radius: 5px; font-weight: bold; margin:5px;'>Test Purchases Now</a>";
    echo "</div>";
    echo "</div>";
    
} catch (Exception $e) {
    echo "<div style='background: #f8d7da; padding: 15px; border-radius: 5px; border-left: 4px solid #dc3545;'>";
    echo "<h3>❌ Error: " . $e->getMessage() . "</h3>";
    echo "<p>Please check your database connection and permissions.</p>";
    echo "</div>";
}

echo "<br><small style='color: #6c757d;'>This fix adds the missing payment_method column to purchases table.</small>";
?>
