<?php
/**
 * Complete Supplier Debug - Find Exact Issue
 */

require_once 'config.php';

echo "<h2>🔍 Complete Supplier Debug</h2>";

try {
    $database = new Database();
    $pdo = $database->getConnection();
    
    echo "✅ Database connected<br><br>";
    
    // Step 1: Check suppliers table existence and structure
    echo "<h3>Step 1: Checking suppliers table...</h3>";
    
    $stmt = $pdo->query("SHOW TABLES LIKE 'suppliers'");
    $table_exists = $stmt->rowCount() > 0;
    
    if (!$table_exists) {
        echo "❌ Suppliers table does NOT exist<br>";
        echo "<div style='background: #f8d7da; padding: 15px; border-left: 4px solid #dc3545;'>";
        echo "<h4>❌ CRITICAL: Suppliers table missing</h4>";
        echo "<p>Run: <a href='suppliers_fix_fk.php'>suppliers_fix_fk.php</a></p>";
        echo "</div>";
        exit;
    }
    
    echo "✅ Suppliers table exists<br>";
    
    // Step 2: Check table structure
    echo "<h3>Step 2: Analyzing table structure...</h3>";
    $stmt = $pdo->query("DESCRIBE suppliers");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $id_column_ok = false;
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr style='background: #f2f2f2;'><th>Column</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th><th>Status</th></tr>";
    
    foreach ($columns as $column) {
        $status = '❌ BROKEN';
        $status_color = '#f8d7da';
        
        if ($column['Field'] === 'id') {
            if (strpos($column['Type'], 'int') !== false && strpos($column['Extra'], 'auto_increment') !== false) {
                $status = '✅ OK';
                $status_color = '#d4edda';
                $id_column_ok = true;
            }
        } else {
            $status = '✅ OK';
            $status_color = '#d4edda';
        }
        
        echo "<tr>";
        echo "<td><strong>{$column['Field']}</strong></td>";
        echo "<td>{$column['Type']}</td>";
        echo "<td>{$column['Null']}</td>";
        echo "<td>{$column['Key']}</td>";
        echo "<td>" . ($column['Default'] ?: 'NULL') . "</td>";
        echo "<td>{$column['Extra']}</td>";
        echo "<td style='background: $status_color; color: white; font-weight: bold;'>$status</td>";
        echo "</tr>";
    }
    echo "</table><br>";
    
    if (!$id_column_ok) {
        echo "<div style='background: #f8d7da; padding: 15px; border-left: 4px solid #dc3545;'>";
        echo "<h4>❌ ID COLUMN ISSUE</h4>";
        echo "<p>ID column must be INT AUTO_INCREMENT PRIMARY KEY</p>";
        echo "<p>Run: <a href='suppliers_fix_fk.php'>suppliers_fix_fk.php</a></p>";
        echo "</div><br>";
    }
    
    // Step 3: Test actual supplier insertion
    echo "<h3>Step 3: Testing supplier insertion...</h3>";
    
    try {
        $test_data = [
            'name' => 'Test Supplier ' . date('H:i:s'),
            'contact_person' => 'Test Contact',
            'phone' => '255' . rand(700000000, 799999999),
            'email' => 'test' . time() . '@example.com',
            'address' => 'Test Address',
            'products_specialized' => 'Test Products',
            'payment_terms' => 'Net 30',
            'notes' => 'Test notes for verification'
        ];
        
        $test_query = "INSERT INTO suppliers (name, contact_person, phone, email, address, products_specialized, payment_terms, notes, is_active) 
                       VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1)";
        
        $stmt = $pdo->prepare($test_query);
        $result = $stmt->execute([
            $test_data['name'],
            $test_data['contact_person'],
            $test_data['phone'],
            $test_data['email'],
            $test_data['address'],
            $test_data['products_specialized'],
            $test_data['payment_terms'],
            $test_data['notes']
        ]);
        
        if ($result) {
            $new_id = $pdo->lastInsertId();
            echo "✅ Test supplier added successfully! ID: $new_id<br>";
            
            // Clean up test
            $pdo->exec("DELETE FROM suppliers WHERE id = $new_id");
            echo "✅ Test supplier cleaned up<br>";
            
            echo "<div style='background: #d4edda; padding: 15px; border-left: 4px solid #28a745;'>";
            echo "<h4>✅ Supplier Insertion Test: PASSED</h4>";
            echo "<p>The suppliers table is working correctly for inserting new suppliers.</p>";
            echo "<p><strong>If you're still getting 'Failed to save supplier' errors, the issue is in:</strong></p>";
            echo "<ul>";
            echo "<li>• Frontend JavaScript form submission</li>";
            echo "<li>• PHP session/redirect handling</li>";
            echo "<li>• Form validation logic</li>";
            echo "<li>• Browser cache/cookies</li>";
            echo "</ul>";
            echo "</div>";
            
        } else {
            echo "<div style='background: #f8d7da; padding: 15px; border-left: 4px solid #dc3545;'>";
            echo "<h4>❌ Supplier Insertion Test: FAILED</h4>";
            echo "<p><strong>Database Error:</strong> " . implode(', ', $stmt->errorInfo()) . "</p>";
            echo "</div>";
        }
        
    } catch (Exception $e) {
        echo "<div style='background: #f8d7da; padding: 15px; border-left: 4px solid #dc3545;'>";
        echo "<h4>❌ Supplier Insertion Test: EXCEPTION</h4>";
        echo "<p><strong>Exception:</strong> " . $e->getMessage() . "</p>";
        echo "</div>";
    }
    
    // Step 4: Check current suppliers
    echo "<h3>Step 4: Current suppliers in database:</h3>";
    
    try {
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
            echo "<p>No suppliers found in table.</p>";
        }
        
    } catch (Exception $e) {
        echo "<p>Error retrieving suppliers: " . $e->getMessage() . "</p>";
    }
    
    // Step 5: Recommendations
    echo "<h3>Step 5: Recommendations:</h3>";
    
    echo "<div style='background: #f8f9fa; padding: 15px; border-left: 4px solid #28a745;'>";
    echo "<h4>🎯 Next Steps:</h4>";
    
    if (!$id_column_ok) {
        echo "<p><strong>CRITICAL ISSUE FOUND:</strong></p>";
        echo "<p>1. Run the suppliers fix: <a href='suppliers_fix_fk.php'>suppliers_fix_fk.php</a></p>";
        echo "<p>2. After running the fix, test supplier addition again</p>";
    } else {
        echo "<p><strong>SUPPLIERS TABLE APPEARS HEALTHY:</strong></p>";
        echo "<p>1. The suppliers table structure is correct</p>";
        echo "<p>2. Supplier insertion test passed</p>";
        echo "<p>3. If you're still getting 'Failed to save supplier' errors, the issue is likely in:</p>";
        echo "<ul>";
        echo "<li>• Frontend JavaScript form submission</li>";
        echo "<li>• PHP session/redirect handling</li>";
        echo "<li>• Form validation logic</li>";
        echo "<li>• Browser cache/cookies</li>";
        echo "<li>• Check browser console for JavaScript errors</li>";
        echo "</ul>";
    }
    
    echo "</div>";
    
} catch (Exception $e) {
    echo "<div style='background: #f8d7da; padding: 15px; border-radius: 5px; border-left: 4px solid #dc3545;'>";
    echo "<h3>❌ Critical Error: " . $e->getMessage() . "</h3>";
    echo "<p>Please check your database connection and permissions.</p>";
    echo "</div>";
}

echo "<br><small style='color: #6c757d;'>This comprehensive debug analyzes suppliers table structure and functionality.</small>";
?>
