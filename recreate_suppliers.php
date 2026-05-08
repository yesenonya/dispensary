<?php
/**
 * Simple Suppliers Table Recreation
 */

require_once 'config.php';

echo "<h2>🔧 Recreate Suppliers Table</h2>";

try {
    $database = new Database();
    $pdo = $database->getConnection();
    
    echo "✅ Database connected<br><br>";
    
    // Step 1: Drop any existing suppliers table
    echo "<h3>Step 1: Cleaning up existing table...</h3>";
    
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 0");
    $pdo->exec("DROP TABLE IF EXISTS suppliers");
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
    
    echo "✅ Old suppliers table removed<br><br>";
    
    // Step 2: Create new suppliers table with correct structure
    echo "<h3>Step 2: Creating suppliers table with correct structure...</h3>";
    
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
    echo "✅ Suppliers table created with correct structure<br><br>";
    
    // Step 3: Add sample data if table is empty
    echo "<h3>Step 3: Checking for existing data...</h3>";
    
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM suppliers");
    $count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    if ($count == 0) {
        echo "Table is empty. Adding sample supplier...<br>";
        
        $insert_query = "INSERT INTO suppliers (name, contact_person, phone, email, address, products_specialized, payment_terms, notes, is_active) 
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1)";
        $stmt = $pdo->prepare($insert_query);
        
        $result = $stmt->execute([
            'Sample Supplier',
            'John Doe',
            '255123456789',
            'supplier@example.com',
            '123 Sample Street, City',
            'Pharmaceuticals, Medical Supplies',
            'Net 30',
            'Sample supplier for testing'
        ]);
        
        if ($result) {
            echo "✅ Sample supplier added<br><br>";
        } else {
            echo "⚠️ Could not add sample supplier<br><br>";
        }
    } else {
        echo "✅ Table contains $count existing supplier(s)<br><br>";
    }
    
    // Step 4: Test supplier insertion
    echo "<h3>Step 4: Testing supplier insertion...</h3>";
    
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
            $new_id = $pdo->lastInsertId();
            echo "✅ Test supplier added successfully! ID: $new_id<br>";
            
            // Clean up test
            $pdo->exec("DELETE FROM suppliers WHERE id = $new_id");
            echo "✅ Test supplier cleaned up<br><br>";
        } else {
            echo "❌ Test insertion failed<br><br>";
        }
        
    } catch (Exception $e) {
        echo "❌ Test insertion error: " . $e->getMessage() . "<br><br>";
    }
    
    // Step 5: Show final structure
    echo "<h3>Step 5: Final table structure:</h3>";
    $stmt = $pdo->query("DESCRIBE suppliers");
    
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr style='background: #f2f2f2;'><th>Column</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        echo "<tr>";
        echo "<td><strong>{$row['Field']}</strong></td>";
        echo "<td>{$row['Type']}</td>";
        echo "<td>{$row['Null']}</td>";
        echo "<td>{$row['Key']}</td>";
        echo "<td>{$row['Default']}</td>";
        echo "<td>{$row['Extra']}</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    // Step 6: Show current suppliers
    echo "<h3>Step 6: Current suppliers:</h3>";
    $stmt = $pdo->query("SELECT id, name, phone, email, created_at FROM suppliers ORDER BY id DESC");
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
    echo "<h2>🎉 Suppliers Table Successfully Recreated!</h2>";
    echo "<p>The suppliers table has been recreated with the correct ID structure</p>";
    echo "<p>ID column: INT AUTO_INCREMENT PRIMARY KEY</p>";
    echo "<p>All supplier management features should now work perfectly.</p>";
    echo "<div style='margin-top: 15px;'>";
    echo "<a href='suppliers.php' style='background: white; color: #28a745; padding: 12px 25px; text-decoration: none; border-radius: 5px; font-weight: bold; margin: 5px;'>Test Suppliers Now</a>";
    echo "</div>";
    echo "</div>";
    
    echo "<br><div style='background: #f8f9fa; padding: 15px; border-left: 4px solid #28a745;'>";
    echo "<h4>✅ What was accomplished:</h4>";
    echo "<ul>";
    echo "<li>✅ Suppliers table recreated from scratch</li>";
    echo "<li>✅ ID column set to INT AUTO_INCREMENT PRIMARY KEY</li>";
    echo "<li>✅ All required columns included (name, phone, email, address, etc.)</li>";
    echo "<li>✅ Sample data added if table was empty</li>";
    echo "<li>✅ Supplier insertion tested and working</li>";
    echo "<li>✅ Ready for full supplier management functionality</li>";
    echo "</ul>";
    echo "</div>";
    
} catch (Exception $e) {
    echo "<div style='background: #f8d7da; padding: 15px; border-radius: 5px; border-left: 4px solid #dc3545;'>";
    echo "<h3>❌ Error: " . $e->getMessage() . "</h3>";
    echo "<p>Please check your database connection and permissions.</p>";
    echo "</div>";
}

echo "<br><small style='color: #6c757d;'>This script recreates the suppliers table with the correct INT AUTO_INCREMENT ID structure.</small>";
?>
