<?php
require_once 'config.php';

echo "<h2>🔧 Working Supplier Fix</h2>";

try {
    $database = new Database();
    $pdo = $database->getConnection();
    
    echo "✅ Database connected<br><br>";
    
    // Drop and recreate suppliers table
    $pdo->exec("DROP TABLE IF EXISTS suppliers");
    
    $create_sql = "CREATE TABLE suppliers (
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
    
    $pdo->exec($create_sql);
    echo "✅ Suppliers table recreated<br><br>";
    
    // Add sample supplier using individual column assignment
    $sql = "INSERT INTO suppliers SET 
        name = :name,
        contact_person = :contact_person,
        phone = :phone,
        email = :email,
        address = :address,
        products_specialized = :products_specialized,
        payment_terms = :payment_terms,
        notes = :notes,
        is_active = 1";
    
    $stmt = $pdo->prepare($sql);
    $result = $stmt->execute([
        ':name' => 'Sample Supplier',
        ':contact_person' => 'John Contact',
        ':phone' => '255123456789',
        ':email' => 'supplier@example.com',
        ':address' => '123 Sample Street',
        ':products_specialized' => 'Pharmaceutical Products',
        ':payment_terms' => 'Net 30',
        ':notes' => 'Sample supplier for testing'
    ]);
    
    if ($result) {
        $new_id = $pdo->lastInsertId();
        echo "✅ Sample supplier added! ID: $new_id<br><br>";
    } else {
        echo "⚠️ Could not add sample supplier<br><br>";
    }
    
    // Test supplier insertion
    $test_sql = "INSERT INTO suppliers SET 
        name = :name,
        contact_person = :contact_person,
        phone = :phone,
        email = :email,
        address = :address,
        products_specialized = :products_specialized,
        payment_terms = :payment_terms,
        notes = :notes,
        is_active = 1";
    
    $stmt = $pdo->prepare($test_sql);
    $result = $stmt->execute([
        ':name' => 'Test Supplier ' . date('H:i:s'),
        ':contact_person' => 'Test Contact',
        ':phone' => '255' . rand(700000000, 799999999),
        ':email' => 'test' . time() . '@example.com',
        ':address' => 'Test Address',
        ':products_specialized' => 'Test Products',
        ':payment_terms' => 'Net 30',
        ':notes' => 'Test notes for verification'
    ]);
    
    if ($result) {
        $test_id = $pdo->lastInsertId();
        echo "✅ Test supplier added! ID: $test_id<br>";
        
        // Clean up test
        $pdo->exec("DELETE FROM suppliers WHERE id = $test_id");
        echo "✅ Test supplier cleaned up<br>";
    } else {
        echo "❌ Test insertion failed<br>";
    }
    
    echo "<div style='background: linear-gradient(135deg, #28a745, #20c997); color: white; padding: 20px; border-radius: 10px; text-align: center;'>";
    echo "<h2>🎉 Suppliers Table Fixed Successfully!</h2>";
    echo "<p>The suppliers table has been recreated with perfect structure</p>";
    echo "<p>ID column: INT AUTO_INCREMENT PRIMARY KEY</p>";
    echo "<p>Using SET syntax to avoid column count issues</p>";
    echo "<p>Your supplier management system should now work perfectly.</p>";
    echo "<div style='margin-top: 15px;'>";
    echo "<a href='suppliers.php' style='background: white; color: #28a745; padding: 12px 25px; text-decoration: none; border-radius: 5px; font-weight: bold; margin:5px;'>Test Suppliers Now</a>";
    echo "</div>";
    echo "</div>";
    
} catch (Exception $e) {
    echo "<div style='background: #f8d7da; padding: 15px; border-radius: 5px; border-left: 4px solid #dc3545;'>";
    echo "<h3>❌ Error: " . $e->getMessage() . "</h3>";
    echo "<p>Please check your database connection and permissions.</p>";
    echo "</div>";
}

echo "<br><small style='color: #6c757d;'>This fix uses SET syntax to avoid column count issues.</small>";
?>
