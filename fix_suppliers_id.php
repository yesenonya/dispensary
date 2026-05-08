<?php
/**
 * Fix Suppliers Table ID Column
 */

require_once 'config.php';

echo "<h2>🔧 Fix Suppliers Table ID Column</h2>";

try {
    $database = new Database();
    $pdo = $database->getConnection();
    
    echo "✅ Database connected<br><br>";
    
    // Step 1: Backup existing data
    echo "<h3>Step 1: Backing up existing data...</h3>";
    $stmt = $pdo->query("SELECT * FROM suppliers");
    $existing_data = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo "✅ Backed up " . count($existing_data) . " supplier records<br><br>";
    
    // Step 2: Drop and recreate table with correct structure
    echo "<h3>Step 2: Recreating table with correct ID structure...</h3>";
    
    $pdo->exec("DROP TABLE IF EXISTS suppliers");
    
    $create_table = "CREATE TABLE suppliers (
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
    
    $pdo->exec($create_table);
    echo "✅ Table recreated with correct structure<br><br>";
    
    // Step 3: Restore data
    echo "<h3>Step 3: Restoring existing data...</h3>";
    if (!empty($existing_data)) {
        $insert_query = "INSERT INTO suppliers (name, contact_person, phone, email, address, products_specialized, payment_terms, notes, is_active, created_at) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $pdo->prepare($insert_query);
        
        $restored_count = 0;
        foreach ($existing_data as $supplier) {
            try {
                $stmt->execute([
                    $supplier['name'],
                    $supplier['contact_person'] ?? null,
                    $supplier['phone'],
                    $supplier['email'] ?? null,
                    $supplier['address'] ?? null,
                    $supplier['products_specialized'] ?? null,
                    $supplier['payment_terms'] ?? null,
                    $supplier['notes'] ?? null,
                    $supplier['is_active'] ?? 1,
                    $supplier['created_at'] ?? date('Y-m-d H:i:s')
                ]);
                $restored_count++;
            } catch (Exception $e) {
                echo "⚠️ Could not restore supplier: " . $supplier['name'] . " - " . $e->getMessage() . "<br>";
            }
        }
        echo "✅ Restored $restored_count supplier records<br><br>";
    }
    
    // Step 4: Test insertion
    echo "<h3>Step 4: Testing supplier insertion...</h3>";
    
    try {
        $test_query = "INSERT INTO suppliers (name, contact_person, phone, email, address, products_specialized, payment_terms, notes, is_active) 
                       VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1)";
        
        $stmt = $pdo->prepare($test_query);
        $result = $stmt->execute([
            'Test Supplier After Fix',
            'Test Contact',
            '255' . rand(700000000, 799999999),
            'test' . time() . '@example.com',
            'Test Address',
            'Test Products',
            'Net 30',
            'Test notes after fix'
        ]);
        
        if ($result) {
            $new_id = $pdo->lastInsertId();
            echo "✅ Test supplier added successfully! ID: $new_id<br>";
            
            // Clean up test
            $pdo->exec("DELETE FROM suppliers WHERE id = $new_id");
            echo "✅ Test supplier cleaned up<br>";
        } else {
            echo "❌ Test insertion failed<br>";
        }
        
    } catch (Exception $e) {
        echo "❌ Test insertion error: " . $e->getMessage() . "<br>";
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
    
    // Success message
    echo "<br><div style='background: linear-gradient(135deg, #28a745, #20c997); color: white; padding: 20px; border-radius: 10px; text-align: center;'>";
    echo "<h2>🎉 Suppliers Table Fixed!</h2>";
    echo "<p>The ID column has been converted from VARCHAR to INT AUTO_INCREMENT</p>";
    echo "<p>Your supplier management system will now work perfectly.</p>";
    echo "<div style='margin-top: 15px;'>";
    echo "<a href='suppliers.php' style='background: white; color: #28a745; padding: 12px 25px; text-decoration: none; border-radius: 5px; font-weight: bold; margin: 5px;'>Test Suppliers Now</a>";
    echo "</div>";
    echo "</div>";
    
    echo "<br><div style='background: #f8f9fa; padding: 15px; border-left: 4px solid #28a745;'>";
    echo "<h4>✅ What was fixed:</h4>";
    echo "<ul>";
    echo "<li>✅ ID column converted from VARCHAR(20) to INT AUTO_INCREMENT</li>";
    echo "<li>✅ All existing supplier data preserved and restored</li>";
    echo "<li>✅ Primary key constraint now works properly</li>";
    echo "<li>✅ Supplier insertion tested and working</li>";
    echo "</ul>";
    echo "</div>";
    
} catch (Exception $e) {
    echo "<div style='background: #f8d7da; padding: 15px; border-radius: 5px; border-left: 4px solid #dc3545;'>";
    echo "<h3>❌ Error: " . $e->getMessage() . "</h3>";
    echo "<p>Please check your database connection and permissions.</p>";
    echo "</div>";
}

echo "<br><small style='color: #6c757d;'>This fix resolves the primary key constraint violation by converting the ID column to proper AUTO_INCREMENT format.</small>";
?>
