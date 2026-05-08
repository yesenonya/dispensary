<?php
require_once 'config.php';

echo "<h2>🔍 Sale Completion Diagnostic Tool</h2>";

// Check if user is logged in
requireLogin();

// Initialize database connection
$database = new Database();
$db = $database->getConnection();

$user = getCurrentUser();
$branch = $_SESSION['branch'] ?? 'HQ';

echo "<h3>📊 System Status Check</h3>";

// Check database connection
if ($db) {
    echo "<p style='color: green;'>✅ Database connection successful</p>";
} else {
    echo "<p style='color: red;'>❌ Database connection failed</p>";
    exit;
}

// Check user session
echo "<p><strong>Current User:</strong> " . htmlspecialchars($user['full_name'] ?? 'Unknown') . "</p>";
echo "<p><strong>User Role:</strong> " . htmlspecialchars($user['role'] ?? 'Unknown') . "</p>";
echo "<p><strong>Branch:</strong> " . htmlspecialchars($branch) . "</p>";

echo "<h3>📋 Sales Table Structure</h3>";

try {
    $table_check = $db->query("DESCRIBE sales");
    echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
    echo "<tr style='background: #f0f0f0;'>";
    echo "<th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th>";
    echo "</tr>";
    
    while ($row = $table_check->fetch(PDO::FETCH_ASSOC)) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($row['Field']) . "</td>";
        echo "<td>" . htmlspecialchars($row['Type']) . "</td>";
        echo "<td>" . htmlspecialchars($row['Null']) . "</td>";
        echo "<td>" . htmlspecialchars($row['Key']) . "</td>";
        echo "<td>" . htmlspecialchars($row['Default']) . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} catch (PDOException $e) {
    echo "<p style='color: red;'>❌ Error checking sales table: " . $e->getMessage() . "</p>";
}

echo "<h3>📦 Products Table Status</h3>";

try {
    $products_count = $db->query("SELECT COUNT(*) as count FROM products WHERE is_active = 1 AND current_stock > 0")->fetch()['count'];
    echo "<p><strong>Available Products:</strong> {$products_count}</p>";
    
    if ($products_count > 0) {
        $products_query = "SELECT id, name, unit_price, current_stock FROM products WHERE is_active = 1 AND current_stock > 0 LIMIT 5";
        $products_stmt = $db->query($products_query);
        $products = $products_stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
        echo "<tr style='background: #f0f0f0;'>";
        echo "<th>ID</th><th>Name</th><th>Price</th><th>Stock</th>";
        echo "</tr>";
        
        foreach ($products as $product) {
            echo "<tr>";
            echo "<td>" . $product['id'] . "</td>";
            echo "<td>" . htmlspecialchars($product['name']) . "</td>";
            echo "<td>TZS " . number_format($product['unit_price'], 2) . "</td>";
            echo "<td>" . $product['current_stock'] . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p style='color: orange;'>⚠️ No products available for sale</p>";
    }
} catch (PDOException $e) {
    echo "<p style='color: red;'>❌ Error checking products: " . $e->getMessage() . "</p>";
}

echo "<h3>👥 Patients Table Status</h3>";

try {
    $patients_count = $db->query("SELECT COUNT(*) as count FROM patients")->fetch()['count'];
    echo "<p><strong>Total Patients:</strong> {$patients_count}</p>";
    
    if ($patients_count > 0) {
        $patients_query = "SELECT id, name, phone FROM patients LIMIT 3";
        $patients_stmt = $db->query($patients_query);
        $patients = $patients_stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
        echo "<tr style='background: #f0f0f0;'>";
        echo "<th>ID</th><th>Name</th><th>Phone</th>";
        echo "</tr>";
        
        foreach ($patients as $patient) {
            echo "<tr>";
            echo "<td>" . $patient['id'] . "</td>";
            echo "<td>" . htmlspecialchars($patient['name']) . "</td>";
            echo "<td>" . htmlspecialchars($patient['phone']) . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p style='color: orange;'>⚠️ No patients in database</p>";
    }
} catch (PDOException $e) {
    echo "<p style='color: red;'>❌ Error checking patients: " . $e->getMessage() . "</p>";
}

echo "<h3>🧪 Test Sale Transaction</h3>";

// Test a simple sale transaction
try {
    $db->beginTransaction();
    
    // Get a test product
    $test_product = $db->query("SELECT id, name, unit_price, current_stock FROM products WHERE is_active = 1 AND current_stock > 0 LIMIT 1")->fetch(PDO::FETCH_ASSOC);
    
    if ($test_product) {
        echo "<p><strong>Testing with product:</strong> " . htmlspecialchars($test_product['name']) . "</p>";
        
        // Generate test sale ID
        $sale_id = 'RCP' . date('YmdHis') . '001';
        
        // Test sale insert
        $test_query = "INSERT INTO sales (patient_id, customer_name, payment_method, prescription_id,
                        discount_percentage, discount_amount, subtotal, vat_amount, total_amount, staff_id, branch, notes, created_at) 
                        VALUES (:patient_id, :customer_name, :payment_method, :prescription_id,
                        :discount_pct, :discount_amt, :subtotal, :vat, :total, :staff_id, :branch, :notes, NOW())";
        
        $stmt = $db->prepare($test_query);
        $stmt->bindParam(':patient_id', $test_product['id']);
        $stmt->bindParam(':customer_name', $customer_name);
        $stmt->bindParam(':payment_method', $payment_method);
        $stmt->bindParam(':prescription_id', $prescription_id);
        $stmt->bindParam(':discount_pct', $discount_percentage);
        $stmt->bindParam(':discount_amt', $discount_amount);
        $stmt->bindParam(':subtotal', $subtotal);
        $stmt->bindParam(':vat', $vat_amount);
        $stmt->bindParam(':total', $total_amount);
        $stmt->bindParam(':staff_id', $user['id']);
        $stmt->bindParam(':branch', $branch);
        $stmt->bindParam(':notes', $notes);
        
        // Set test values
        $customer_name = 'Test Customer';
        $payment_method = 'Cash';
        $prescription_id = null;
        $discount_percentage = 0;
        $discount_amount = 0;
        $subtotal = $test_product['unit_price'];
        $vat_amount = $subtotal * 0.18;
        $total_amount = $subtotal + $vat_amount;
        $notes = 'Test transaction';
        
        $stmt->execute();
        
        echo "<p style='color: green;'>✅ Test sale insert successful</p>";
        
        // Rollback the test transaction
        $db->rollBack();
        echo "<p style='color: blue;'>ℹ️ Test transaction rolled back</p>";
        
    } else {
        echo "<p style='color: orange;'>⚠️ No products available for testing</p>";
        $db->rollBack();
    }
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>❌ Test sale failed: " . $e->getMessage() . "</p>";
    $db->rollBack();
}

echo "<h3>🔧 Common Issues & Solutions</h3>";

echo "<div style='background: #f0f8ff; padding: 15px; border-radius: 8px; margin: 10px 0;'>";
echo "<h4>If sale completion fails:</h4>";
echo "<ol>";
echo "<li><strong>Check Stock Levels:</strong> Ensure products have sufficient stock</li>";
echo "<li><strong>Verify Product Data:</strong> Make sure product names and prices are valid</li>";
echo "<li><strong>Check User Permissions:</strong> Ensure user has sales permissions</li>";
echo "<li><strong>Database Connection:</strong> Verify database is accessible</li>";
echo "<li><strong>Form Validation:</strong> Ensure all required fields are filled</li>";
echo "</ol>";
echo "</div>";

echo "<div style='background: #fff3cd; padding: 15px; border-radius: 8px; margin: 10px 0;'>";
echo "<h4>JavaScript Issues:</h4>";
echo "<ol>";
echo "<li><strong>Browser Console:</strong> Check for JavaScript errors (F12)</li>";
echo "<li><strong>Form Data:</strong> Verify form data is being sent correctly</li>";
echo "<li><strong>AJAX Response:</strong> Check server response in network tab</li>";
echo "<li><strong>Session Timeout:</strong> Ensure user is still logged in</li>";
echo "</ol>";
echo "</div>";

echo "<h3>🚀 Quick Actions</h3>";
echo "<div style='text-align: center; margin: 20px 0;'>";
echo "<a href='create_future_use_table.php' class='btn' style='background: #28a745; color: white; padding: 10px 20px; text-decoration: none; margin: 5px;'>🔧 Setup Future Use Table</a>";
echo "<a href='simple_data_creation.php' class='btn' style='background: #007bff; color: white; padding: 10px 20px; text-decoration: none; margin: 5px;'>📊 Create Sample Data</a>";
echo "<a href='sales.php' class='btn' style='background: #6c757d; color: white; padding: 10px 20px; text-decoration: none; margin: 5px;'>💰 Try Sales Page</a>";
echo "<a href='index.php' class='btn' style='background: #6c757d; color: white; padding: 10px 20px; text-decoration: none; margin: 5px;'>🏠 Dashboard</a>";
echo "</div>";

echo "<style>";
echo ".btn { display: inline-block; padding: 10px 20px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; text-decoration: none; border-radius: 8px; font-weight: bold; transition: all 0.3s ease; margin: 5px; }";
echo ".btn:hover { transform: translateY(-2px); box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4); }";
echo "</style>";
?>
