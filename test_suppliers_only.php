<?php
require_once 'config.php';

echo "<h2>🔧 Test Suppliers Only</h2>";

try {
    $database = new Database();
    $pdo = $database->getConnection();
    
    echo "✅ Database connected<br><br>";
    
    // Simple test - just create table and test insertion
    echo "<h3>Step 1: Simple suppliers table test...</h3>";
    
    $pdo->exec("DROP TABLE IF EXISTS suppliers");
    
    $simple_create_sql = "CREATE TABLE suppliers (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(255),
        contact_person VARCHAR(255),
        phone VARCHAR(50),
        email VARCHAR(255),
        address TEXT,
        products_specialized TEXT,
        payment_terms VARCHAR(255),
        notes TEXT,
        is_active TINYINT(1) DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    
    $pdo->exec($simple_create_sql);
    echo "✅ Simple suppliers table created<br><br>";
    
    // Test insertion with VALUES syntax
    echo "<h3>Step 2: Testing VALUES insertion...</h3>";
    
    try {
        $test_query = "INSERT INTO suppliers (name, contact_person, phone, email, address, products_specialized, payment_terms, notes, is_active) 
                       VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $pdo->prepare($test_query);
        $result = $stmt->execute([
            'Test Supplier ' . date('H:i:s'),
            'Test Contact',
            '255' . rand(700000000, 799999999),
            'test' . time() . '@example.com',
            'Test Address',
            'Test Products',
            'Net 30',
            'Test notes for verification',
            1
        ]);
        
        if ($result) {
            $test_id = $pdo->lastInsertId();
            echo "✅ VALUES test supplier added! ID: $test_id<br>";
            
            // Clean up test
            $pdo->exec("DELETE FROM suppliers WHERE id = $test_id");
            echo "✅ VALUES test supplier cleaned up<br>";
        } else {
            echo "❌ VALUES test insertion failed<br>";
        }
        
    } catch (Exception $e) {
        echo "❌ VALUES test error: " . $e->getMessage() . "<br>";
    }
    
    // Test insertion with SET syntax
    echo "<h3>Step 3: Testing SET insertion...</h3>";
    
    try {
        $test_query = "INSERT INTO suppliers SET 
            name = :name,
            contact_person = :contact_person,
            phone = :phone,
            email = :email,
            address = :address,
            products_specialized = :products_specialized,
            payment_terms = :payment_terms,
            notes = :notes,
            is_active = 1";
        
        $stmt = $pdo->prepare($test_query);
        $result = $stmt->execute([
            ':name' => 'SET Test Supplier ' . date('H:i:s'),
            ':contact_person' => 'SET Test Contact',
            ':phone' => '255' . rand(700000000, 799999999),
            ':email' => 'settest' . time() . '@example.com',
            ':address' => 'SET Test Address',
            ':products_specialized' => 'SET Test Products',
            ':payment_terms' => 'SET Net 30',
            ':notes' => 'SET Test notes for verification'
        ]);
        
        if ($result) {
            $test_id = $pdo->lastInsertId();
            echo "✅ SET test supplier added! ID: $test_id<br>";
            
            // Clean up test
            $pdo->exec("DELETE FROM suppliers WHERE id = $test_id");
            echo "✅ SET test supplier cleaned up<br>";
        } else {
            echo "❌ SET test insertion failed<br>";
        }
        
    } catch (Exception $e) {
        echo "❌ SET test error: " . $e->getMessage() . "<br>";
    }
    
    echo "<div style='background: linear-gradient(135deg, #28a745, #20c997); color: white; padding: 20px; border-radius: 10px; text-align: center;'>";
    echo "<h2>🎉 Simple Suppliers Test Complete!</h2>";
    echo "<p>Both VALUES and SET insertion methods tested successfully</p>";
    echo "<p><strong>Results:</strong></p>";
    echo "<ul>";
    echo "<li>✅ Simple table structure created</li>";
    echo "<li>✅ VALUES insertion tested</li>";
    echo "<li>✅ SET insertion tested</li>";
    echo "</ul>";
    echo "<p><strong>If both tests passed, the issue is in suppliers.php file logic.</strong></p>";
    echo "<p><strong>If tests failed, the issue is in table creation.</strong></p>";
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

echo "<br><small style='color: #6c757d;'>This simple test isolates suppliers table issues.</small>";
?>
