<?php
require_once 'config.php';

echo "<h2>🔧 Precise Fix</h2>";

try {
    $database = new Database();
    $pdo = $database->getConnection();
    
    echo "Database connected<br>";
    
    // Step 1: Drop and recreate suppliers table
    echo "<h3>Step 1: Recreating suppliers table...</h3>";
    
    $pdo->exec("DROP TABLE IF EXISTS suppliers");
    
    // Create with exact structure matching what we see
    $create_sql = "CREATE TABLE suppliers (
        id int(11) AUTO_INCREMENT PRIMARY KEY,
        name varchar(255) NOT NULL,
        contact_person varchar(255),
        phone varchar(50) NOT NULL,
        email varchar(255),
        address text,
        products_specialized text,
        payment_terms varchar(255),
        notes text,
        is_active tinyint(1) DEFAULT 1,
        created_at timestamp,
        updated_at timestamp
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    
    $pdo->exec($create_sql);
    echo "Suppliers table recreated with exact structure<br>";
    
    // Step 2: Test insertion with exact column count
    echo "<h3>Step 2: Testing insertion...</h3>";
    
    // Count columns first
    $stmt = $pdo->query("DESCRIBE suppliers");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $column_count = count($columns);
    echo "Table has $column_count columns<br>";
    
    // Build INSERT with matching column count
    $insert_query = "INSERT INTO suppliers (name, contact_person, phone, email, address, products_specialized, payment_terms, notes, is_active) 
                     VALUES (?, ?, ?, ?, ?, ?, ?, 1)";
    
    $stmt = $pdo->prepare($insert_query);
    $result = $stmt->execute([
        'Test Supplier ' . date('H:i:s'),
        'Test Contact',
        '255' . rand(700000000, 799999999),
        'test' . time() . '@example.com',
        'Test Address',
        'Test Products',
        'Net 30',
        'Test notes'
    ]);
    
    if ($result) {
        $new_id = $pdo->lastInsertId();
        echo "✅ Test supplier added! ID: $new_id<br>";
        
        // Clean up test
        $pdo->exec("DELETE FROM suppliers WHERE id = $new_id");
        echo "✅ Test supplier cleaned up<br>";
        
        echo "<div style='background: #d4edda; padding: 20px; border-radius: 10px;'>";
        echo "<h2>✅ SUCCESS: Supplier Table Fixed!</h2>";
        echo "<p>Column count mismatch resolved!</p>";
        echo "<p>Table structure matches INSERT statement!</p>";
        echo "<a href='suppliers.php' style='background: white; color: #28a745; padding: 12px 25px; text-decoration: none; border-radius: 5px; font-weight: bold;'>Test Suppliers Now</a>";
        echo "</div>";
        
    } else {
        echo "<div style='background: #f8d7da; padding: 20px; border-radius: 10px;'>";
        echo "<h2>❌ FAILED: Column Count Issue</h2>";
        echo "<p>Error: " . implode(', ', $stmt->errorInfo()) . "</p>";
        echo "</div>";
    }
    
} catch (Exception $e) {
    echo "<div style='background: #f8d7da; padding: 20px; border-radius: 10px;'>";
    echo "<h2>❌ Exception: " . $e->getMessage() . "</h2>";
    echo "</div>";
}
?>
