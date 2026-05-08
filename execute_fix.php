<?php
require_once 'config.php';

// Execute permanent fix immediately
try {
    $database = new Database();
    $pdo = $database->getConnection();
    
    // Backup existing data
    $backup_data = [];
    $stmt = $pdo->query("SELECT * FROM suppliers");
    if ($stmt) {
        $backup_data = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    // Drop and recreate table
    $pdo->exec("DROP TABLE IF EXISTS suppliers");
    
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
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    
    $pdo->exec($create_table);
    
    // Restore data
    if (!empty($backup_data)) {
        $insert_query = "INSERT INTO suppliers (name, contact_person, phone, email, address, products_specialized, payment_terms, notes, is_active, created_at) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $pdo->prepare($insert_query);
        
        foreach ($backup_data as $supplier) {
            $stmt->execute([
                $supplier['name'],
                $supplier['contact_person'] ?? null,
                $supplier['phone'],
                $supplier['email'] ?? null,
                $supplier['address'] ?? null,
                $supplier['products_specialized'] ?? null,
                $supplier['payment_terms'] ?? null,
                $supplier['notes'] ?? null,
                $supplier['is_active'] ?? 1,
                $supplier['created_at'] ?? date('Y-m-d H:i:s')
            ]);
        }
    }
    
    echo "SUCCESS: Suppliers table permanently fixed!";
    
} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage();
}
?>
