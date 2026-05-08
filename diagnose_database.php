<?php
require_once 'config.php';

echo "<h2>Database Structure Diagnosis</h2>";

try {
    $database = new Database();
    $db = $database->getConnection();
    
    if (!$db) {
        echo "❌ Database connection failed<br>";
        exit;
    }
    
    echo "✅ Database connection successful<br><br>";
    
    // Check actual sales table structure
    echo "<h3>Actual Sales Table Structure:</h3>";
    $query = "DESCRIBE sales";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table border='1' cellpadding='5'>";
    echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th></tr>";
    foreach ($columns as $column) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($column['Field']) . "</td>";
        echo "<td>" . htmlspecialchars($column['Type']) . "</td>";
        echo "<td>" . htmlspecialchars($column['Null']) . "</td>";
        echo "<td>" . htmlspecialchars($column['Key']) . "</td>";
        echo "<td>" . htmlspecialchars($column['Default']) . "</td>";
        echo "</tr>";
    }
    echo "</table><br>";
    
    // Check actual sale_items table structure
    echo "<h3>Actual Sale Items Table Structure:</h3>";
    $query = "DESCRIBE sale_items";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table border='1' cellpadding='5'>";
    echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th></tr>";
    foreach ($columns as $column) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($column['Field']) . "</td>";
        echo "<td>" . htmlspecialchars($column['Type']) . "</td>";
        echo "<td>" . htmlspecialchars($column['Null']) . "</td>";
        echo "<td>" . htmlspecialchars($column['Key']) . "</td>";
        echo "<td>" . htmlspecialchars($column['Default']) . "</td>";
        echo "</tr>";
    }
    echo "</table><br>";
    
    // Test a simple INSERT to see what columns are expected
    echo "<h3>Test INSERT Query:</h3>";
    try {
        $test_query = "INSERT INTO sales (sale_date, total_amount) VALUES (NOW(), 100.00)";
        $test_stmt = $db->prepare($test_query);
        $test_stmt->execute();
        echo "✅ Basic INSERT test successful<br>";
        
        // Clean up the test record
        $delete_query = "DELETE FROM sales WHERE sale_date = NOW() AND total_amount = 100.00";
        $delete_stmt = $db->prepare($delete_query);
        $delete_stmt->execute();
        
    } catch (Exception $e) {
        echo "❌ INSERT test failed: " . htmlspecialchars($e->getMessage()) . "<br>";
    }
    
    // Check what the current sales INSERT query expects
    echo "<h3>Current Sales INSERT Query Analysis:</h3>";
    echo "<pre>";
    echo "INSERT INTO sales (id, patient_id, customer_name, payment_method, prescription_id,
                    discount_percentage, discount_amount, subtotal, vat_amount, total_amount, staff_id, branch, notes) 
                    VALUES (:id, :patient_id, :customer_name, :payment_method, :prescription_id,
                    :discount_pct, :discount_amt, :subtotal, :vat, :total, :staff_id, :branch, :notes)";
    echo "</pre><br>";
    
    echo "<h3>Recommendation:</h3>";
    echo "If you're getting 'Unknown column id' error, it means your actual database doesn't have the 'id' column that the code expects.<br>";
    echo "You may need to either:<br>";
    echo "1. Update your database to match the expected structure, OR<br>";
    echo "2. Update the code to match your actual database structure<br>";
    
} catch (Exception $e) {
    echo "❌ Error: " . htmlspecialchars($e->getMessage()) . "<br>";
}
?>
