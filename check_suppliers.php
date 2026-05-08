<?php
require_once 'config.php';

echo "<h2>Supplier Check</h2>";

try {
    $database = new Database();
    $pdo = $database->getConnection();
    
    // Check table exists
    $stmt = $pdo->query("SHOW TABLES LIKE 'suppliers'");
    if ($stmt->rowCount() == 0) {
        echo "❌ Suppliers table doesn't exist. Creating it...<br>";
        $pdo->exec("CREATE TABLE suppliers (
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
        )");
        echo "✅ Suppliers table created<br>";
    }
    
    // Count suppliers
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM suppliers");
    $count = $stmt->fetchColumn();
    echo "Total suppliers: {$count}<br>";
    
    if ($count > 0) {
        $stmt = $pdo->query("SELECT * FROM suppliers ORDER BY created_at DESC LIMIT 5");
        $suppliers = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo "<h3>Recent suppliers:</h3>";
        foreach ($suppliers as $s) {
            echo "ID: {$s['id']}, Name: {$s['name']}, Active: {$s['is_active']}, Created: {$s['created_at']}<br>";
        }
    } else {
        echo "❌ No suppliers found<br>";
    }
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "<br>";
}

echo "<br><a href='suppliers.php'>Go to Suppliers Page</a>";
?>
