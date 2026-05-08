<?php
require_once 'config.php';

echo "<h2>Quick Supplier Test</h2>";

try {
    $database = new Database();
    $pdo = $database->getConnection();
    
    echo "Database connected<br>";
    
    // Test direct supplier insertion
    $test_query = "INSERT INTO suppliers (name, contact_person, phone, email, address, products_specialized, payment_terms, notes, is_active) 
                   VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1)";
    
    $stmt = $pdo->prepare($test_query);
    $result = $stmt->execute([
        'Quick Test Supplier',
        'Test Contact',
        '255123456789',
        'test@example.com',
        'Test Address',
        'Test Products',
        'Net 30',
        'Test notes'
    ]);
    
    if ($result) {
        $new_id = $pdo->lastInsertId();
        echo "<div style='background: #d4edda; padding: 20px; border-radius: 10px;'>";
        echo "<h2>✅ SUCCESS: Supplier Added!</h2>";
        echo "<p>ID: $new_id</p>";
        echo "<p>The suppliers table is working correctly.</p>";
        echo "</div>";
    } else {
        echo "<div style='background: #f8d7da; padding: 20px; border-radius: 10px;'>";
        echo "<h2>❌ FAILED: Supplier Not Added</h2>";
        echo "<p>Error: " . implode(', ', $stmt->errorInfo()) . "</p>";
        echo "</div>";
    }
    
} catch (Exception $e) {
    echo "<div style='background: #f8d7da; padding: 20px; border-radius: 10px;'>";
    echo "<h2>❌ EXCEPTION: " . $e->getMessage() . "</h2>";
    echo "</div>";
}
?>
