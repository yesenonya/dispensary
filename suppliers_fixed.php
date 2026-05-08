<?php
require_once 'config.php';

echo "<h2>🔧 Suppliers Table Fix</h2>";

try {
    $database = new Database();
    $pdo = $database->getConnection();
    
    echo "✅ Database connected<br><br>";
    
    // Drop and recreate suppliers table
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
    
    // Add sample supplier
    $stmt = $pdo->prepare("INSERT INTO suppliers (name, contact_person, phone, email, address, products_specialized, payment_terms, notes, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1)");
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
    
    echo "<div style='background: #d4edda; padding: 20px; border-radius: 10px; text-align: center;'>";
    echo "<h2>🎉 Suppliers Table Fixed!</h2>";
    echo "<p>The suppliers table has been recreated with correct ID structure</p>";
    echo "<a href='suppliers.php' style='background: white; color: #28a745; padding: 12px 25px; text-decoration: none; border-radius: 5px; font-weight: bold;'>Test Suppliers Now</a>";
    echo "</div>";
    
} catch (Exception $e) {
    echo "<div style='background: #f8d7da; padding: 15px; border-left: 4px solid #dc3545;'>";
    echo "<h3>❌ Error: " . $e->getMessage() . "</h3>";
    echo "</div>";
}
?>
