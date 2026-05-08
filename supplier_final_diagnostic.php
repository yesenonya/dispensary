<?php
/**
 * Final Comprehensive Supplier Diagnostic
 */

require_once 'config.php';

echo "<h2>🔍 Final Supplier Diagnostic</h2>";

try {
    $database = new Database();
    $pdo = $database->getConnection();
    
    echo "✅ Database connected<br><br>";
    
    // Step 1: Check if suppliers table exists
    echo "<h3>Step 1: Checking suppliers table existence...</h3>";
    $stmt = $pdo->query("SHOW TABLES LIKE 'suppliers'");
    $table_exists = $stmt->rowCount() > 0;
    
    if ($table_exists) {
        echo "✅ Suppliers table exists<br><br>";
    } else {
        echo "❌ Suppliers table does NOT exist<br><br>";
        echo "<div style='background: #f8d7da; padding: 15px; border-left: 4px solid #dc3545;'>";
        echo "<h4>❌ Critical Issue: Suppliers table missing</h4>";
        echo "<p>The suppliers table doesn't exist. This is why you're getting 'Failed to save supplier' errors.</p>";
        echo "<p><strong>Solution:</strong> Run the final suppliers fix script:</p>";
        echo "<p><a href='final_suppliers_fix.php' style='background: #dc3545; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Run Final Suppliers Fix</a></p>";
        echo "</div>";
        exit;
    }
    
    // Step 2: Check suppliers table structure
    echo "<h3>Step 2: Analyzing suppliers table structure...</h3>";
    $stmt = $pdo->query("DESCRIBE suppliers");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr style='background: #f2f2f2;'><th>Column</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th><th>Status</th></tr>";
    
    $id_column = null;
    $issues = [];
    
    foreach ($columns as $column) {
        $status = '✅ OK';
        $status_color = '#d4edda';
        
        if ($column['Field'] === 'id') {
            $id_column = $column;
            if (strpos($column['Type'], 'int') === false || strpos($column['Extra'], 'auto_increment') === false) {
                $status = '❌ BROKEN';
                $status_color = '#f8d7da';
                $issues[] = "ID column must be INT AUTO_INCREMENT PRIMARY KEY";
            }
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
    
    if (!empty($issues)) {
        echo "<div style='background: #f8d7da; padding: 15px; border-left: 4px solid #dc3545;'>";
        echo "<h4>❌ Critical Issues Found:</h4>";
        foreach ($issues as $issue) {
            echo "<p>• $issue</p>";
        }
        echo "</div><br>";
    }
    
    // Step 3: Test supplier insertion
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
            echo "</div>";
            
        } else {
            echo "<div style='background: #f8d7da; padding: 15px; border-left: 4px solid #dc3545;'>";
            echo "<h4>❌ Supplier Insertion Test: FAILED</h4>";
            echo "<p><strong>Error:</strong> " . implode(', ', $stmt->errorInfo()) . "</p>";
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
            echo "<p>No suppliers found in database.</p>";
        }
        
    } catch (Exception $e) {
        echo "<p>Error retrieving suppliers: " . $e->getMessage() . "</p>";
    }
    
    // Step 5: Recommendations
    echo "<h3>Step 5: Recommendations:</h3>";
    
    echo "<div style='background: #f8f9fa; padding: 15px; border-left: 4px solid #28a745;'>";
    echo "<h4>🎯 Next Steps:</h4>";
    
    if (!empty($issues)) {
        echo "<p><strong>CRITICAL ISSUES FOUND:</strong></p>";
        echo "<p>1. Run the final suppliers fix script: <a href='final_suppliers_fix.php'>final_suppliers_fix.php</a></p>";
        echo "<p>2. After running the fix, test supplier addition again</p>";
        echo "<p>3. If issues persist, the problem may be in the suppliers.php form handling code</p>";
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
        echo "</ul>";
    }
    
    echo "</div>";
    
} catch (Exception $e) {
    echo "<div style='background: #f8d7da; padding: 15px; border-radius: 5px; border-left: 4px solid #dc3545;'>";
    echo "<h3>❌ Critical Error: " . $e->getMessage() . "</h3>";
    echo "<p>Please check your database connection and permissions.</p>";
    echo "</div>";
}

echo "<br><small style='color: #6c757d;'>This comprehensive diagnostic analyzes the suppliers table structure and functionality.</small>";
?>
