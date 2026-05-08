<?php
/**
 * Debug Suppliers Script
 * 
 * Diagnoses supplier addition and display issues
 */

require_once 'config.php';

// Check if user is logged in (optional for debugging)
// requireLogin();

echo "<h2>Supplier Management Debug Tool</h2>";

// Initialize database connection
$database = new Database();
$pdo = $database->getConnection();

echo "<h3>1. Database Connection</h3>";
if ($pdo) {
    echo "✅ Database connection successful<br>";
} else {
    echo "❌ Database connection failed<br>";
    exit;
}

echo "<h3>2. Suppliers Table Check</h3>";
try {
    $stmt = $pdo->query("SHOW TABLES LIKE 'suppliers'");
    $table_exists = $stmt->rowCount() > 0;
    
    if ($table_exists) {
        echo "✅ Suppliers table exists<br>";
        
        // Check table structure
        echo "<h4>Table Structure:</h4>";
        $stmt = $pdo->query("DESCRIBE suppliers");
        $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
        echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th></tr>";
        foreach ($columns as $column) {
            echo "<tr>";
            echo "<td>{$column['Field']}</td>";
            echo "<td>{$column['Type']}</td>";
            echo "<td>{$column['Null']}</td>";
            echo "<td>{$column['Key']}</td>";
            echo "<td>{$column['Default']}</td>";
            echo "</tr>";
        }
        echo "</table>";
        
        // Check data count
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM suppliers");
        $count = $stmt->fetchColumn();
        echo "<h4>Data Count:</h4>";
        echo "Total suppliers: <strong>{$count}</strong><br>";
        
        if ($count > 0) {
            echo "<h4>Recent Suppliers:</h4>";
            $stmt = $pdo->query("SELECT * FROM suppliers ORDER BY created_at DESC LIMIT 10");
            $suppliers = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
            echo "<tr><th>ID</th><th>Name</th><th>Contact Person</th><th>Phone</th><th>Email</th><th>Active</th><th>Created</th></tr>";
            foreach ($suppliers as $supplier) {
                echo "<tr>";
                echo "<td>{$supplier['id']}</td>";
                echo "<td>" . htmlspecialchars($supplier['name']) . "</td>";
                echo "<td>" . htmlspecialchars($supplier['contact_person'] ?? 'N/A') . "</td>";
                echo "<td>" . htmlspecialchars($supplier['phone']) . "</td>";
                echo "<td>" . htmlspecialchars($supplier['email'] ?? 'N/A') . "</td>";
                echo "<td>" . ($supplier['is_active'] ? '✅ Active' : '❌ Inactive') . "</td>";
                echo "<td>{$supplier['created_at']}</td>";
                echo "</tr>";
            }
            echo "</table>";
        } else {
            echo "❌ No suppliers found in database<br>";
        }
        
    } else {
        echo "❌ Suppliers table does not exist<br>";
        echo "<h4>Creating suppliers table...</h4>";
        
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
        )";
        
        try {
            $pdo->exec($create_table);
            echo "✅ Suppliers table created successfully<br>";
        } catch (Exception $e) {
            echo "❌ Failed to create suppliers table: " . $e->getMessage() . "<br>";
        }
    }
    
} catch (Exception $e) {
    echo "❌ Error checking suppliers table: " . $e->getMessage() . "<br>";
}

echo "<h3>3. Recent Form Submissions Check</h3>";
// Check if there are any recent POST requests that might have failed
echo "<p>Check browser's Network tab for any failed AJAX requests when adding suppliers.</p>";

echo "<h3>4. Test Supplier Addition</h3>";
if (isset($_GET['test_add'])) {
    try {
        $test_data = [
            'name' => 'Test Supplier ' . date('H:i:s'),
            'contact_person' => 'Test Contact',
            'phone' => '1234567890',
            'email' => 'test@example.com',
            'address' => 'Test Address',
            'products_specialized' => 'Test Products',
            'payment_terms' => 'Net 30',
            'notes' => 'Test notes'
        ];
        
        $query = "INSERT INTO suppliers (name, contact_person, phone, email, address, products_specialized, payment_terms, notes, is_active) 
                 VALUES (:name, :contact_person, :phone, :email, :address, :products_specialized, :payment_terms, :notes, 1)";
        
        $stmt = $pdo->prepare($query);
        $stmt->bindParam(':name', $test_data['name']);
        $stmt->bindParam(':contact_person', $test_data['contact_person']);
        $stmt->bindParam(':phone', $test_data['phone']);
        $stmt->bindParam(':email', $test_data['email']);
        $stmt->bindParam(':address', $test_data['address']);
        $stmt->bindParam(':products_specialized', $test_data['products_specialized']);
        $stmt->bindParam(':payment_terms', $test_data['payment_terms']);
        $stmt->bindParam(':notes', $test_data['notes']);
        
        if ($stmt->execute()) {
            echo "✅ Test supplier added successfully. ID: " . $pdo->lastInsertId() . "<br>";
            echo "<a href='debug_suppliers.php'>Refresh to see the new supplier</a><br>";
        } else {
            echo "❌ Failed to add test supplier<br>";
        }
        
    } catch (Exception $e) {
        echo "❌ Error adding test supplier: " . $e->getMessage() . "<br>";
    }
} else {
    echo "<a href='debug_suppliers.php?test_add=1'>Click here to add a test supplier</a><br>";
}

echo "<h3>5. Supplier Query Test</h3>";
try {
    $query = "SELECT s.*, 
              (SELECT COUNT(*) FROM purchases WHERE supplier_id = s.id) as purchase_count,
              (SELECT COALESCE(SUM(total_amount), 0) FROM purchases WHERE supplier_id = s.id) as total_purchases
              FROM suppliers s WHERE 1=1 ORDER BY s.name";
    
    $stmt = $pdo->prepare($query);
    $stmt->execute();
    $suppliers = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "Query executed successfully. Found " . count($suppliers) . " suppliers<br>";
    
    if (count($suppliers) > 0) {
        echo "<h4>Query Results:</h4>";
        echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
        echo "<tr><th>ID</th><th>Name</th><th>Purchases</th><th>Total</th><th>Active</th></tr>";
        foreach ($suppliers as $supplier) {
            echo "<tr>";
            echo "<td>{$supplier['id']}</td>";
            echo "<td>" . htmlspecialchars($supplier['name']) . "</td>";
            echo "<td>{$supplier['purchase_count']}</td>";
            echo "<td>" . number_format($supplier['total_purchases'], 2) . "</td>";
            echo "<td>" . ($supplier['is_active'] ? '✅' : '❌') . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    
} catch (Exception $e) {
    echo "❌ Error in supplier query: " . $e->getMessage() . "<br>";
}

echo "<h3>6. Recommendations</h3>";
echo "<ul>";
echo "<li>✅ If suppliers exist but don't show in the list, check the search filters on the suppliers page</li>";
echo "<li>✅ Make sure you're looking at the correct page (suppliers.php)</li>";
echo "<li>✅ Check browser console for JavaScript errors</li>";
echo "<li>✅ Check Network tab for failed AJAX requests</li>";
echo "<li>✅ Try refreshing the page after adding a supplier</li>";
echo "</ul>";

echo "<p><a href='suppliers.php'>← Back to Suppliers Page</a></p>";
?>
