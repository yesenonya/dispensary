<?php
require_once 'config.php';

$database = new Database();
$db = $database->getConnection();

echo "Fixing sale_items table structure...\n";

try {
    // Drop the existing sale_items table
    $db->exec("DROP TABLE IF EXISTS sale_items");
    echo "Dropped existing sale_items table\n";
    
    // Recreate sale_items table with correct structure
    $create_table = "CREATE TABLE sale_items (
        id int(11) NOT NULL AUTO_INCREMENT,
        sale_id varchar(50) NOT NULL,
        product_id int(11) DEFAULT NULL,
        product_name varchar(255) DEFAULT NULL,
        quantity int(11) NOT NULL,
        unit_price decimal(10,2) NOT NULL,
        total_price decimal(10,2) NOT NULL,
        created_at timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY idx_sale_id (sale_id),
        FOREIGN KEY (sale_id) REFERENCES sales(sale_id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    
    $db->exec($create_table);
    echo "Created sale_items table with correct structure\n";
    
    // Verify the structure
    $result = $db->query('DESCRIBE sale_items');
    echo "\nNew sale_items table structure:\n";
    while($row = $result->fetch(PDO::FETCH_ASSOC)) {
        echo $row['Field'] . ' - ' . $row['Type'] . ' - ' . $row['Null'] . ' - ' . $row['Key'] . "\n";
    }
    
    echo "\nSale items table fixed successfully!\n";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>
