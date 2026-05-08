<?php
/**
 * Comprehensive Supplier Diagnostic Tool
 */

require_once 'config.php';

echo "<h2>🔍 Supplier Management Diagnostic Tool</h2>";
echo "<style>";
echo "body { font-family: Arial, sans-serif; margin: 20px; }";
echo ".success { color: green; font-weight: bold; }";
echo ".error { color: red; font-weight: bold; }";
echo ".warning { color: orange; font-weight: bold; }";
echo ".info { color: blue; }";
echo "table { border: 1px solid #ccc; border-collapse: collapse; margin: 10px 0; }";
echo "th, td { border: 1px solid #ccc; padding: 8px; text-align: left; }";
echo "th { background-color: #f2f2f2; }";
echo "</style>";

// 1. Database Connection Test
echo "<h3>1. Database Connection</h3>";
try {
    $database = new Database();
    $pdo = $database->getConnection();
    echo "<span class='success'>✅ Database connection successful</span><br>";
} catch (Exception $e) {
    echo "<span class='error'>❌ Database connection failed: " . $e->getMessage() . "</span><br>";
    exit;
}

// 2. Suppliers Table Check
echo "<h3>2. Suppliers Table Structure</h3>";
try {
    $stmt = $pdo->query("SHOW TABLES LIKE 'suppliers'");
    if ($stmt->rowCount() > 0) {
        echo "<span class='success'>✅ Suppliers table exists</span><br>";
        
        // Show structure
        $stmt = $pdo->query("DESCRIBE suppliers");
        $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo "<table><tr><th>Column</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th></tr>";
        foreach ($columns as $col) {
            echo "<tr><td>{$col['Field']}</td><td>{$col['Type']}</td><td>{$col['Null']}</td><td>{$col['Key']}</td><td>{$col['Default']}</td></tr>";
        }
        echo "</table>";
    } else {
        echo "<span class='error'>❌ Suppliers table does not exist</span><br>";
        echo "<span class='info'>Creating suppliers table...</span><br>";
        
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
        )";
        
        $pdo->exec($create_sql);
        echo "<span class='success'>✅ Suppliers table created successfully</span><br>";
    }
} catch (Exception $e) {
    echo "<span class='error'>❌ Error checking suppliers table: " . $e->getMessage() . "</span><br>";
}

// 3. Data Count Check
echo "<h3>3. Supplier Data Analysis</h3>";
try {
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM suppliers");
    $total = $stmt->fetchColumn();
    echo "Total suppliers: <strong>{$total}</strong><br>";
    
    if ($total > 0) {
        $stmt = $pdo->query("SELECT COUNT(*) as active FROM suppliers WHERE is_active = 1");
        $active = $stmt->fetchColumn();
        echo "Active suppliers: <strong>{$active}</strong><br>";
        echo "Inactive suppliers: <strong>" . ($total - $active) . "</strong><br>";
        
        // Show recent suppliers
        $stmt = $pdo->query("SELECT * FROM suppliers ORDER BY created_at DESC LIMIT 5");
        $suppliers = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo "<h4>Recent Suppliers:</h4>";
        echo "<table><tr><th>ID</th><th>Name</th><th>Phone</th><th>Active</th><th>Created</th></tr>";
        foreach ($suppliers as $s) {
            $status = $s['is_active'] ? '✅' : '❌';
            echo "<tr><td>{$s['id']}</td><td>" . htmlspecialchars($s['name']) . "</td><td>{$s['phone']}</td><td>{$status}</td><td>{$s['created_at']}</td></tr>";
        }
        echo "</table>";
    } else {
        echo "<span class='warning'>⚠️ No suppliers found in database</span><br>";
    }
} catch (Exception $e) {
    echo "<span class='error'>❌ Error counting suppliers: " . $e->getMessage() . "</span><br>";
}

// 4. Query Test (same as suppliers.php)
echo "<h3>4. Supplier Query Test (Same as suppliers.php)</h3>";
try {
    $search = '';
    $status_filter = 'all';
    
    $suppliers_query = "SELECT s.*, 
                       (SELECT COUNT(*) FROM purchases WHERE supplier_id = s.id) as purchase_count,
                       (SELECT COALESCE(SUM(total_amount), 0) FROM purchases WHERE supplier_id = s.id) as total_purchases
                       FROM suppliers s WHERE 1=1";
    
    if (!empty($search)) {
        $suppliers_query .= " AND (s.name LIKE :search OR s.contact_person LIKE :search OR s.phone LIKE :search OR s.email LIKE :search)";
    }
    
    if ($status_filter !== 'all') {
        $suppliers_query .= " AND s.is_active = :status";
    }
    
    $suppliers_query .= " ORDER BY s.name";
    
    $stmt = $pdo->prepare($suppliers_query);
    
    if (!empty($search)) {
        $search_param = "%$search%";
        $stmt->bindParam(':search', $search_param);
    }
    
    if ($status_filter !== 'all') {
        $status_value = ($status_filter === 'active') ? 1 : 0;
        $stmt->bindParam(':status', $status_value);
    }
    
    $stmt->execute();
    $suppliers = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "Query executed successfully. Found <strong>" . count($suppliers) . "</strong> suppliers<br>";
    
    if (count($suppliers) > 0) {
        echo "<table><tr><th>ID</th><th>Name</th><th>Purchases</th><th>Total</th><th>Active</th></tr>";
        foreach ($suppliers as $s) {
            $status = $s['is_active'] ? '✅' : '❌';
            echo "<tr><td>{$s['id']}</td><td>" . htmlspecialchars($s['name']) . "</td><td>{$s['purchase_count']}</td><td>" . number_format($s['total_purchases'], 2) . "</td><td>{$status}</td></tr>";
        }
        echo "</table>";
    }
    
} catch (Exception $e) {
    echo "<span class='error'>❌ Query test failed: " . $e->getMessage() . "</span><br>";
}

// 5. Test Supplier Addition
echo "<h3>5. Test Supplier Addition</h3>";
if (isset($_POST['add_test'])) {
    try {
        $test_name = "Test Supplier " . date('H:i:s');
        $test_phone = "1234567890";
        
        $query = "INSERT INTO suppliers (name, phone, is_active) VALUES (:name, :phone, 1)";
        $stmt = $pdo->prepare($query);
        $stmt->bindParam(':name', $test_name);
        $stmt->bindParam(':phone', $test_phone);
        
        if ($stmt->execute()) {
            $new_id = $pdo->lastInsertId();
            echo "<span class='success'>✅ Test supplier added successfully! ID: {$new_id}</span><br>";
            echo "<a href='supplier_diagnostic.php'>Refresh to see the new supplier</a><br>";
        } else {
            echo "<span class='error'>❌ Failed to add test supplier</span><br>";
        }
    } catch (Exception $e) {
        echo "<span class='error'>❌ Error adding test supplier: " . $e->getMessage() . "</span><br>";
    }
} else {
    echo "<form method='post'>";
    echo "<input type='hidden' name='add_test' value='1'>";
    echo "<button type='submit'>Add Test Supplier</button>";
    echo "</form>";
}

// 6. Common Issues and Solutions
echo "<h3>6. Common Issues & Solutions</h3>";
echo "<div style='background: #f9f9f9; padding: 15px; border-left: 4px solid #2196F3;'>";
echo "<h4>If suppliers exist but don't show in the list:</h4>";
echo "<ul>";
echo "<li>✅ Check the search filters - clear any search terms and set status to 'All'</li>";
echo "<li>✅ Refresh the page after adding a supplier</li>";
echo "<li>✅ Check browser console for JavaScript errors (F12 → Console)</li>";
echo "<li>✅ Check Network tab for failed AJAX requests</li>";
echo "<li>✅ Make sure you're on the correct page (suppliers.php)</li>";
echo "</ul>";
echo "<h4>If supplier addition fails:</h4>";
echo "<ul>";
echo "<li>✅ Ensure required fields (Name, Phone) are filled</li>";
echo "<li>✅ Check for duplicate supplier names</li>";
echo "<li>✅ Look for error messages on the page</li>";
echo "<li>✅ Use this diagnostic tool to test direct addition</li>";
echo "</ul>";
echo "</div>";

echo "<br><br>";
echo "<a href='suppliers.php'>← Go to Suppliers Page</a> | ";
echo "<a href='test_supplier_add.php'>Simple Test Form</a> | ";
echo "<a href='check_suppliers.php'>Quick Check</a>";
?>
