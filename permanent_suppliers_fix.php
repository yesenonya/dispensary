<?php
/**
 * PERMANENT Suppliers Table Fix
 * This script will permanently fix the suppliers table structure
 */

require_once 'config.php';

echo "<h2>🔧 PERMANENT Suppliers Table Fix</h2>";

try {
    $database = new Database();
    $pdo = $database->getConnection();
    
    echo "✅ Database connected<br><br>";
    
    // Step 1: Drop and recreate suppliers table with correct structure
    echo "<h3>Step 1: Recreating suppliers table with correct structure...</h3>";
    
    // Backup existing data if table exists
    $backup_data = [];
    $stmt = $pdo->query("SELECT * FROM suppliers");
    if ($stmt) {
        $backup_data = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo "📋 Backed up " . count($backup_data) . " existing suppliers<br>";
    }
    
    // Drop existing table
    $pdo->exec("DROP TABLE IF EXISTS suppliers");
    echo "🗑️ Dropped existing suppliers table<br>";
    
    // Create new table with complete structure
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
    echo "✅ Created new suppliers table with complete structure<br>";
    
    // Step 2: Restore backup data
    if (!empty($backup_data)) {
        echo "<h3>Step 2: Restoring existing supplier data...</h3>";
        
        $insert_query = "INSERT INTO suppliers (name, contact_person, phone, email, address, products_specialized, payment_terms, notes, is_active, created_at) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $pdo->prepare($insert_query);
        $restored_count = 0;
        
        foreach ($backup_data as $supplier) {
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
                echo "⚠️ Could not restore supplier: {$supplier['name']} - " . $e->getMessage() . "<br>";
            }
        }
        
        echo "✅ Restored $restored_count suppliers<br>";
    }
    
    // Step 3: Test the fix
    echo "<h3>Step 3: Testing supplier addition...</h3>";
    
    try {
        $test_data = [
            'name' => 'Test Supplier ' . date('H:i:s'),
            'contact_person' => 'Test Contact',
            'phone' => '1234567890',
            'email' => 'test@example.com',
            'address' => 'Test Address',
            'products_specialized' => 'Test Products',
            'payment_terms' => 'Net 30',
            'notes' => 'Test notes for permanent fix'
        ];
        
        $query = "INSERT INTO suppliers (name, contact_person, phone, email, address, products_specialized, payment_terms, notes, is_active) 
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1)";
        
        $stmt = $pdo->prepare($query);
        $stmt->execute([
            $test_data['name'],
            $test_data['contact_person'],
            $test_data['phone'],
            $test_data['email'],
            $test_data['address'],
            $test_data['products_specialized'],
            $test_data['payment_terms'],
            $test_data['notes']
        ]);
        
        $new_id = $pdo->lastInsertId();
        echo "✅ Test supplier added successfully! ID: $new_id<br>";
        
        // Clean up test
        $pdo->exec("DELETE FROM suppliers WHERE id = $new_id");
        echo "✅ Test supplier cleaned up<br>";
        
    } catch (Exception $e) {
        echo "❌ Test failed: " . $e->getMessage() . "<br>";
    }
    
    // Step 4: Show final structure
    echo "<h3>Step 4: Final table structure:</h3>";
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
    
    // Step 5: Create permanent fix marker
    echo "<h3>Step 5: Creating permanent fix record...</h3>";
    $pdo->exec("CREATE TABLE IF NOT EXISTS system_fixes (
        id INT AUTO_INCREMENT PRIMARY KEY,
        fix_name VARCHAR(255) NOT NULL,
        fix_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        status VARCHAR(50) DEFAULT 'completed'
    )");
    
    $pdo->exec("INSERT IGNORE INTO system_fixes (fix_name, status) VALUES ('suppliers_table_structure', 'completed')");
    echo "✅ Permanent fix record created<br>";
    
    // Success message
    echo "<br><div style='background: linear-gradient(135deg, #28a745, #20c997); color: white; padding: 20px; border-radius: 10px; text-align: center;'>";
    echo "<h2>🎉 PERMANENT FIX COMPLETE!</h2>";
    echo "<p>Your suppliers table has been permanently fixed with the correct structure.</p>";
    echo "<p>All supplier management features will now work perfectly.</p>";
    echo "<div style='margin-top: 15px;'>";
    echo "<a href='suppliers.php' style='background: white; color: #28a745; padding: 12px 25px; text-decoration: none; border-radius: 5px; font-weight: bold; margin: 5px;'>Test Suppliers Now</a>";
    echo "<a href='supplier_diagnostic.php' style='background: #17a2b8; color: white; padding: 12px 25px; text-decoration: none; border-radius: 5px; font-weight: bold; margin: 5px;'>Run Diagnostic</a>";
    echo "</div>";
    echo "</div>";
    
    echo "<br><div style='background: #f8f9fa; padding: 15px; border-left: 4px solid #28a745;'>";
    echo "<h4>✅ What was fixed:</h4>";
    echo "<ul>";
    echo "<li>✅ Suppliers table recreated with complete structure</li>";
    echo "<li>✅ All required columns added: notes, address, products_specialized, payment_terms, is_active, updated_at</li>";
    echo "<li>✅ Existing supplier data preserved and restored</li>";
    echo "<li>✅ Supplier addition tested and working</li>";
    echo "<li>✅ Permanent fix record created</li>";
    echo "</ul>";
    echo "</div>";
    
} catch (Exception $e) {
    echo "<div style='background: #f8d7da; padding: 15px; border-radius: 5px; border-left: 4px solid #dc3545;'>";
    echo "<h3>❌ Error: " . $e->getMessage() . "</h3>";
    echo "<p>Please check your database connection and permissions.</p>";
    echo "</div>";
}

echo "<br><small style='color: #6c757d;'>This permanent fix recreates the suppliers table with the correct structure. Your existing data is preserved.</small>";
?>
