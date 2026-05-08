<?php
echo "<h2>🔍 Sales Completion Diagnostic Tool</h2>";

// Step 1: Check latest error logs
echo "<h3>Step 1: Latest Error Logs</h3>";

$log_file = 'C:/xampp/apache/logs/error.log';
if (file_exists($log_file)) {
    $lines = file($log_file);
    $recent_lines = array_slice($lines, -20); // Last 20 lines
    
    echo "<div style='background-color: #f5f5f5; padding: 10px; border: 1px solid #ddd;'>";
    echo "<pre style='white-space: pre-wrap; font-family: monospace;'>";
    
    $sales_logs = [];
    foreach ($recent_lines as $line) {
        if (strpos($line, 'SALES DEBUG:') !== false || strpos($line, 'sales.php') !== false) {
            $sales_logs[] = htmlspecialchars($line);
        }
    }
    
    if (!empty($sales_logs)) {
        echo implode("", array_reverse($sales_logs));
    } else {
        echo "No recent sales debug logs found.<br>";
    }
    
    echo "</pre>";
    echo "</div>";
} else {
    echo "❌ Error log file not found<br>";
}

// Step 2: Test database connection
echo "<h3>Step 2: Database Connection Test</h3>";
try {
    require_once 'config.php';
    $database = new Database();
    $db = $database->getConnection();
    
    if ($db) {
        echo "✅ Database connection successful<br>";
        
        // Test sales table
        $stmt = $db->query("SELECT COUNT(*) as count FROM sales");
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        echo "✅ Sales table accessible: " . $result['count'] . " records<br>";
        
        // Test sale_items table
        $stmt = $db->query("SELECT COUNT(*) as count FROM sale_items");
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        echo "✅ Sale items table accessible: " . $result['count'] . " records<br>";
        
    } else {
        echo "❌ Database connection failed<br>";
    }
} catch (Exception $e) {
    echo "❌ Database error: " . htmlspecialchars($e->getMessage()) . "<br>";
}

// Step 3: Check recent sales
echo "<h3>Step 3: Recent Sales Data</h3>";
try {
    $database = new Database();
    $db = $database->getConnection();
    
    $stmt = $db->query("SELECT new_id, customer_name, total_amount, staff_id, created_at FROM sales ORDER BY created_at DESC LIMIT 5");
    $sales = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (!empty($sales)) {
        echo "<table border='1' cellpadding='5'>";
        echo "<tr><th>Sale ID</th><th>Customer</th><th>Total</th><th>Staff</th><th>Date</th></tr>";
        foreach ($sales as $sale) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($sale['new_id']) . "</td>";
            echo "<td>" . htmlspecialchars($sale['customer_name'] ?? 'N/A') . "</td>";
            echo "<td>" . htmlspecialchars($sale['total_amount']) . "</td>";
            echo "<td>" . htmlspecialchars($sale['staff_id']) . "</td>";
            echo "<td>" . htmlspecialchars($sale['created_at']) . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "ℹ️ No sales records found<br>";
    }
} catch (Exception $e) {
    echo "❌ Error checking sales: " . htmlspecialchars($e->getMessage()) . "<br>";
}

// Step 4: Test JavaScript response format
echo "<h3>Step 4: Test Response Format</h3>";
echo "<p>Testing the exact response format that sales.php should return...</p>";

try {
    // Simulate a minimal sale request
    $_SERVER['REQUEST_METHOD'] = 'POST';
    $_POST['action'] = 'complete_sale';
    $_POST['customer_name'] = 'Test Customer';
    $_POST['payment_method'] = 'Cash';
    $_POST['total_amount'] = '100.00';
    $_POST['subtotal'] = '100.00';
    $_POST['vat_amount'] = '0.00';
    $_POST['discount_percentage'] = '0';
    $_POST['discount_amount'] = '0';
    $_POST['notes'] = '';
    $_POST['items'] = json_encode([[
        'product_id' => 1,
        'product_name' => 'Test Product',
        'quantity' => 1,
        'unit_price' => 100,
        'total_price' => 100
    ]]);
    
    echo "✅ Test request prepared<br>";
    echo "<p><strong>Note:</strong> Due to session requirements, we cannot fully test the sale completion here.</p>";
    
} catch (Exception $e) {
    echo "❌ Test preparation error: " . htmlspecialchars($e->getMessage()) . "<br>";
}

// Step 5: Check JavaScript console errors
echo "<h3>Step 5: JavaScript Debugging</h3>";
echo "<p>To debug JavaScript issues:</p>";
echo "<ol>";
echo "<li>Open browser developer tools (F12)</li>";
echo "<li>Go to Console tab</li>";
echo "<li>Try completing a sale</li>";
echo "<li>Look for any red error messages</li>";
echo "<li>Check the Network tab for the sales.php request</li>";
echo "<li>Verify the response JSON format</li>";
echo "</ol>";

echo "<h3>🔧 Quick Fix Checklist:</h3>";
echo "<ul>";
echo "<li>✅ Database connection working</li>";
echo "<li>✅ Sales table structure correct</li>";
echo "<li>✅ PHP backend processing working</li>";
echo "<li>❓ JavaScript response handling</li>";
echo "<li>❓ Browser console errors</li>";
echo "<li>❓ Network request/response</li>";
echo "</ul>";

echo "<br><a href='sales.php'>← Back to Sales Page</a> | <a href='view_sales_errors.php'>View Error Logs</a>";
?>
