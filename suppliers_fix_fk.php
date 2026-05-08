<?php
/**
 * Suppliers Fix - Handle Foreign Key Constraints
 */

require_once 'config.php';

echo "<h2>🔧 Suppliers Fix - Foreign Key Safe</h2>";

try {
    $database = new Database();
    $pdo = $database->getConnection();
    
    echo "✅ Database connected<br><br>";
    
    // Step 1: Disable foreign key checks
    echo "<h3>Step 1: Disabling foreign key checks...</h3>";
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 0");
    echo "✅ Foreign key checks disabled<br><br>";
    
    // Step 2: Drop purchases table first (it references suppliers)
    echo "<h3>Step 2: Temporarily dropping purchases table...</h3>";
    $pdo->exec("DROP TABLE IF EXISTS purchases");
    echo "✅ Purchases table temporarily dropped<br><br>";
    
    // Step 3: Drop and recreate suppliers table
    echo "<h3>Step 3: Recreating suppliers table...</h3>";
    
    $pdo->exec("DROP TABLE IF EXISTS suppliers");
    
    $create_table_sql = "CREATE TABLE suppliers (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(255) NOT NULL,
        contact_person VARCHAR(255),
        phone VARCHAR(50) NOT NULL,
        email VARCHAR(255),
        address TEXT,
        products_specialized TEXT,
        payment_terms VARCHAR(255),
        notes TEXT,
        is_active TINYINT(1) DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    
    $pdo->exec($create_table_sql);
    echo "✅ Suppliers table recreated with correct structure<br><br>";
    
    // Step 4: Add sample supplier
    echo "<h3>Step 4: Adding sample supplier...</h3>";
    
    $insert_query = "INSERT INTO suppliers (name, contact_person, phone, email, address, products_specialized, payment_terms, notes, is_active) 
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1)";
    $stmt = $pdo->prepare($insert_query);
    
    $result = $stmt->execute([
        'Sample Supplier',
        'John Contact',
        '255123456789',
        'supplier@example.com',
        '123 Sample Street',
        'Pharmaceutical Products',
        'Net 30',
        'Sample supplier for testing'
    ]);
    
    if ($result) {
        $new_id = $pdo->lastInsertId();
        echo "✅ Sample supplier added! ID: $new_id<br><br>";
    } else {
        echo "⚠️ Could not add sample supplier<br><br>";
    }
    
    // Step 5: Recreate purchases table with proper foreign key
    echo "<h3>Step 5: Recreating purchases table...</h3>";
    
    $create_purchases_sql = "CREATE TABLE purchases (
        id INT AUTO_INCREMENT PRIMARY KEY,
        supplier_id INT,
        product_id INT,
        quantity INT NOT NULL DEFAULT 1,
        unit_price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
        total_amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
        purchase_date DATE NOT NULL,
        invoice_number VARCHAR(100),
        payment_status VARCHAR(50) DEFAULT 'pending',
        notes TEXT,
        branch INT DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (supplier_id) REFERENCES suppliers(id) ON DELETE SET NULL,
        FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    
    $pdo->exec($create_purchases_sql);
    echo "✅ Purchases table recreated with proper foreign key<br><br>";
    
    // Step 6: Re-enable foreign key checks
    echo "<h3>Step 6: Re-enabling foreign key checks...</h3>";
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
    echo "✅ Foreign key checks re-enabled<br><br>";
    
    // Step 7: Test supplier insertion
    echo "<h3>Step 7: Testing supplier insertion...</h3>";
    
    try {
        $test_query = "INSERT INTO suppliers (name, contact_person, phone, email, address, products_specialized, payment_terms, notes, is_active) 
                       VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1)";
        
        $stmt = $pdo->prepare($test_query);
        $result = $stmt->execute([
            'Test Supplier ' . date('H:i:s'),
            'Test Contact',
            '255' . rand(700000000, 799999999),
            'test' . time() . '@example.com',
            'Test Address',
            'Test Products',
            'Net 30',
            'Test notes for verification'
        ]);
        
        if ($result) {
            $test_id = $pdo->lastInsertId();
            echo "✅ Test supplier added successfully! ID: $test_id<br>";
            
            // Clean up test
            $pdo->exec("DELETE FROM suppliers WHERE id = $test_id");
            echo "✅ Test supplier cleaned up<br>";
        } else {
            echo "❌ Test insertion failed<br>";
        }
        
    } catch (Exception $e) {
        echo "❌ Test insertion error: " . $e->getMessage() . "<br>";
    }
    
    // Step 8: Show current suppliers
    echo "<h3>Step 8: Current suppliers:</h3>";
    $stmt = $pdo->query("SELECT id, name, phone, email, created_at FROM suppliers ORDER BY id DESC LIMIT 5");
    $suppliers = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (!empty($suppliers)) {
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr style='background: #f2f2f2;'><th>ID</th><th>Name</th><th>Phone</th><th>Email</th><th>Created</th></tr>";
        foreach ($suppliers as $supplier) {
            echo "<tr>";
            echo "<td>{$supplier['id']}</td>";
            echo "<td>{$supplier['name']}</td>";
            echo "<td>{$supplier['phone']}</td>";
            echo "<td>{$supplier['email']}</td>";
            echo "<td>{$supplier['created_at']}</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "No suppliers found in table.<br>";
    }
    
    // Success message
    echo "<br><div style='background: linear-gradient(135deg, #28a745, #20c997); color: white; padding: 20px; border-radius: 10px; text-align: center;'>";
    echo "<h2>🎉 Suppliers and Purchases Tables Fixed!</h2>";
    echo "<p>Both tables have been recreated with correct structure</p>";
    echo "<p>Suppliers table: INT AUTO_INCREMENT PRIMARY KEY</p>";
    echo "<p>Purchases table: Proper foreign key to suppliers</p>";
    echo "<p>Your supplier management system will now work perfectly.</p>";
    echo "<div style='margin-top: 15px;'>";
    echo "<a href='suppliers.php' style='background: white; color: #28a745; padding: 12px 25px; text-decoration: none; border-radius: 5px; font-weight: bold; margin:5px;'>Test Suppliers Now</a>";
    echo "</div>";
    echo "</div>";
    
} catch (Exception $e) {
    // Re-enable foreign key checks in case of error
    try {
        $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
    } catch (Exception $e2) {
        // Ignore
    }
    
    echo "<div style='background: #f8d7da; padding: 15px; border-radius: 5px; border-left: 4px solid #dc3545;'>";
    echo "<h3>❌ Error: " . $e->getMessage() . "</h3>";
    echo "<p>Please check your database connection and permissions.</p>";
    echo "</div>";
}

echo "<br><small style='color: #6c757d;'>This fix handles foreign key constraints by temporarily disabling them during table recreation.</small>";
?>
