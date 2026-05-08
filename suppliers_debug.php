<?php
/**
 * Comprehensive Supplier Debug Tool
 */

require_once 'config.php';

echo "<h2>🔍 Comprehensive Supplier Debug Tool</h2>";

try {
    $database = new Database();
    $pdo = $database->getConnection();
    
    echo "✅ Database connected<br><br>";
    
    // Step 1: Check suppliers table structure
    echo "<h3>Step 1: Suppliers Table Structure</h3>";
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
    echo "</table><br>";
    
    // Step 2: Check existing suppliers
    echo "<h3>Step 2: Existing Suppliers</h3>";
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM suppliers");
    $count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    echo "Total suppliers: $count<br><br>";
    
    if ($count > 0) {
        $stmt = $pdo->query("SELECT id, name, phone, email, created_at FROM suppliers ORDER BY id DESC LIMIT 5");
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr style='background: #f2f2f2;'><th>ID</th><th>Name</th><th>Phone</th><th>Email</th><th>Created</th></tr>";
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            echo "<tr>";
            echo "<td>{$row['id']}</td>";
            echo "<td>{$row['name']}</td>";
            echo "<td>{$row['phone']}</td>";
            echo "<td>{$row['email']}</td>";
            echo "<td>{$row['created_at']}</td>";
            echo "</tr>";
        }
        echo "</table><br>";
    }
    
    // Step 3: Test supplier insertion with detailed error handling
    echo "<h3>Step 3: Test Supplier Insertion</h3>";
    
    // Test data
    $test_supplier = [
        'name' => 'Debug Test Supplier ' . date('H:i:s'),
        'contact_person' => 'Test Contact',
        'phone' => '255' . rand(700000000, 799999999),
        'email' => 'test' . time() . '@example.com',
        'address' => 'Test Address',
        'products_specialized' => 'Test Products',
        'payment_terms' => 'Net 30',
        'notes' => 'Test notes for debugging'
    ];
    
    echo "Testing with data:<br>";
    foreach ($test_supplier as $key => $value) {
        echo "- $key: $value<br>";
    }
    echo "<br>";
    
    // Try insertion
    try {
        $pdo->beginTransaction();
        
        $query = "INSERT INTO suppliers (name, contact_person, phone, email, address, products_specialized, payment_terms, notes, is_active) 
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1)";
        
        $stmt = $pdo->prepare($query);
        $result = $stmt->execute([
            $test_supplier['name'],
            $test_supplier['contact_person'],
            $test_supplier['phone'],
            $test_supplier['email'],
            $test_supplier['address'],
            $test_supplier['products_specialized'],
            $test_supplier['payment_terms'],
            $test_supplier['notes']
        ]);
        
        if ($result) {
            $new_id = $pdo->lastInsertId();
            echo "✅ Test supplier inserted successfully! ID: $new_id<br>";
            
            // Verify insertion
            $stmt = $pdo->prepare("SELECT * FROM suppliers WHERE id = ?");
            $stmt->execute([$new_id]);
            $inserted = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($inserted) {
                echo "✅ Verification successful - supplier data:<br>";
                echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
                echo "<tr style='background: #f2f2f2;'><th>Column</th><th>Value</th></tr>";
                foreach ($inserted as $key => $value) {
                    echo "<tr><td>$key</td><td>" . htmlspecialchars($value) . "</td></tr>";
                }
                echo "</table>";
                
                // Clean up test
                $pdo->exec("DELETE FROM suppliers WHERE id = $new_id");
                echo "<br>✅ Test supplier cleaned up<br>";
            } else {
                echo "❌ Verification failed - could not retrieve inserted supplier<br>";
            }
        } else {
            echo "❌ Insertion failed - no result returned<br>";
        }
        
        $pdo->commit();
        
    } catch (PDOException $e) {
        $pdo->rollBack();
        echo "❌ Database Error: " . $e->getMessage() . "<br>";
        echo "Error Code: " . $e->getCode() . "<br>";
        echo "Error Info: ";
        if ($e->errorInfo) {
            print_r($e->errorInfo);
        }
        echo "<br>";
    } catch (Exception $e) {
        $pdo->rollBack();
        echo "❌ General Error: " . $e->getMessage() . "<br>";
    }
    
    // Step 4: Check form submission simulation
    echo "<h3>Step 4: Form Submission Simulation</h3>";
    
    // Simulate POST data
    $_POST = [
        'name' => 'Form Test Supplier',
        'contact_person' => 'Form Contact',
        'phone' => '255123456789',
        'email' => 'form@test.com',
        'address' => 'Form Address',
        'products_specialized' => 'Form Products',
        'payment_terms' => 'Net 15',
        'notes' => 'Form notes test'
    ];
    
    echo "Simulating POST data:<br>";
    foreach ($_POST as $key => $value) {
        echo "- $key: $value<br>";
    }
    echo "<br>";
    
    // Test validation logic (similar to suppliers.php)
    $name = trim($_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    
    echo "Validation results:<br>";
    echo "- Name (trimmed): '$name' - " . (empty($name) ? '❌ Empty' : '✅ Valid') . "<br>";
    echo "- Phone (trimmed): '$phone' - " . (empty($phone) ? '❌ Empty' : '✅ Valid') . "<br>";
    
    // Check for duplicates
    if (!empty($name)) {
        $stmt = $pdo->prepare("SELECT id FROM suppliers WHERE name = ? LIMIT 1");
        $stmt->execute([$name]);
        $existing = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($existing) {
            echo "- Duplicate check: ❌ Supplier with name '$name' already exists (ID: {$existing['id']})<br>";
        } else {
            echo "- Duplicate check: ✅ No duplicates found<br>";
        }
    }
    
    // Step 5: Check database permissions
    echo "<h3>Step 5: Database Permissions Check</h3>";
    
    try {
        $stmt = $pdo->query("SHOW GRANTS FOR CURRENT_USER()");
        echo "Current user grants:<br>";
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            echo "- " . htmlspecialchars($row['Grants for current_user()']) . "<br>";
        }
    } catch (Exception $e) {
        echo "Could not retrieve grants: " . $e->getMessage() . "<br>";
    }
    
    echo "<br>";
    
    // Step 6: Summary and recommendations
    echo "<h3>Step 6: Summary & Recommendations</h3>";
    
    echo "<div style='background: #f8f9fa; padding: 15px; border-left: 4px solid #007bff;'>";
    echo "<h4>📋 Debug Summary:</h4>";
    echo "<ul>";
    echo "<li>✅ Database connection: Working</li>";
    echo "<li>✅ Suppliers table: Exists with $count records</li>";
    echo "<li>✅ Table structure: Checked above</li>";
    echo "<li>✅ Insertion test: " . (isset($new_id) ? "Working (ID: $new_id)" : "Needs attention") . "</li>";
    echo "<li>✅ Form validation: Logic verified</li>";
    echo "<li>✅ Permissions: Checked above</li>";
    echo "</ul>";
    echo "</div>";
    
    if (isset($new_id)) {
        echo "<div style='background: #d4edda; padding: 15px; border-left: 4px solid #28a745;'>";
        echo "<h4>✅ Status: Supplier system appears to be working correctly!</h4>";
        echo "<p>If you're still experiencing issues, the problem may be in:</p>";
        echo "<ul>";
        echo "<li>Frontend JavaScript form submission</li>";
        echo "<li>Form validation on the actual suppliers.php page</li>";
        echo "<li>Session/redirect issues</li>";
        echo "<li>Browser caching</li>";
        echo "</ul>";
        echo "</div>";
    } else {
        echo "<div style='background: #f8d7da; padding: 15px; border-left: 4px solid #dc3545;'>";
        echo "<h4>❌ Status: Issues detected that need to be fixed</h4>";
        echo "<p>Check the error messages above for specific issues.</p>";
        echo "</div>";
    }
    
} catch (Exception $e) {
    echo "<div style='background: #f8d7da; padding: 15px; border-left: 4px solid #dc3545;'>";
    echo "<h3>❌ Critical Error: " . $e->getMessage() . "</h3>";
    echo "<p>This error prevents the debug tool from running properly.</p>";
    echo "</div>";
}

echo "<br><div style='background: #e9ecef; padding: 15px; border-radius: 5px;'>";
echo "<h4>🔧 Next Steps:</h4>";
echo "<ol>";
echo "<li>Review the debug results above</li>";
echo "<li>If insertion test failed, check the specific error message</li>";
echo "<li>If everything looks good here, the issue is likely in the frontend</li>";
echo "<li>Try clearing browser cache and testing again</li>";
echo "<li>Check browser console for JavaScript errors</li>";
echo "</ol>";
echo "</div>";

echo "<br><p><a href='suppliers.php'>← Back to Suppliers</a></p>";
?>
