<?php
require_once 'config.php';

echo "<h2>🔧 Simple Fix</h2>";

try {
    $database = new Database();
    $pdo = $database->getConnection();
    
    echo "Database connected<br>";
    
    // Check current table structure first
    $stmt = $pdo->query("DESCRIBE suppliers");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<h3>Current suppliers table columns:</h3>";
    echo "<table border='1'>";
    echo "<tr><th>Column</th><th>Type</th></tr>";
    foreach ($columns as $col) {
        echo "<tr><td>{$col['Field']}</td><td>{$col['Type']}</td></tr>";
    }
    echo "</table>";
    
    // Drop and recreate with correct structure
    $pdo->exec("DROP TABLE IF EXISTS suppliers");
    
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
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    
    $pdo->exec($create_sql);
    echo "Suppliers table recreated<br>";
    
    // Add sample supplier
    $insert_query = "INSERT INTO suppliers (name, contact_person, phone, email, address, products_specialized, payment_terms, notes, is_active) 
                     VALUES (?, ?, ?, ?, ?, ?, ?, 1)";
    $stmt = $pdo->prepare($insert_query);
    $stmt->execute([
        'Sample Supplier',
        'John Contact',
        '255123456789',
        'supplier@example.com',
        '123 Sample Street',
        'Pharmaceutical Products',
        'Net 30',
        'Sample supplier for testing'
    ]);
    
    echo "<div style='background: #d4edda; padding: 20px;'>";
    echo "<h2>✅ Fix Complete!</h2>";
    echo "<p>Suppliers table recreated with correct structure.</p>";
    echo "<a href='suppliers.php' style='background: #28a745; color: white; padding: 10px; text-decoration: none; border-radius: 5px;'>Test Suppliers Now</a>";
    echo "</div>";
    
} catch (Exception $e) {
    echo "<div style='background: #f8d7da; padding: 20px;'>";
    echo "<h2>❌ Error: " . $e->getMessage() . "</h2>";
    echo "</div>";
}
?>
