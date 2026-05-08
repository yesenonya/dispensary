<?php
require_once 'config.php';

echo "<h2>Foreign Key Diagnosis</h2>";

try {
    $database = new Database();
    $db = $database->getConnection();
    
    if (!$db) {
        echo "❌ Database connection failed<br>";
        exit;
    }
    
    echo "<h3>Check sales table actual structure:</h3>";
    $query = "DESCRIBE sales";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $sales_columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table border='1' cellpadding='5'>";
    echo "<tr><th>Field</th><th>Type</th><th>Key</th></tr>";
    foreach ($sales_columns as $column) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($column['Field']) . "</td>";
        echo "<td>" . htmlspecialchars($column['Type']) . "</td>";
        echo "<td>" . htmlspecialchars($column['Key']) . "</td>";
        echo "</tr>";
    }
    echo "</table><br>";
    
    echo "<h3>Check sale_items table actual structure:</h3>";
    $query = "DESCRIBE sale_items";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $sale_items_columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table border='1' cellpadding='5'>";
    echo "<tr><th>Field</th><th>Type</th><th>Key</th></tr>";
    foreach ($sale_items_columns as $column) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($column['Field']) . "</td>";
        echo "<td>" . htmlspecialchars($column['Type']) . "</td>";
        echo "<td>" . htmlspecialchars($column['Key']) . "</td>";
        echo "</tr>";
    }
    echo "</table><br>";
    
    echo "<h3>Check foreign key constraints:</h3>";
    
    // Check what foreign key actually exists
    $query = "SELECT 
        TABLE_NAME, COLUMN_NAME, REFERENCED_TABLE_NAME, REFERENCED_COLUMN_NAME
        FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE 
        WHERE TABLE_SCHEMA = DATABASE() 
        AND TABLE_NAME = 'sale_items' 
        AND REFERENCED_TABLE_NAME = 'sales'";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $foreign_keys = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table border='1' cellpadding='5'>";
    echo "<tr><th>Table</th><th>Column</th><th>References</th><th>Referenced Column</th></tr>";
    foreach ($foreign_keys as $fk) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($fk['TABLE_NAME']) . "</td>";
        echo "<td>" . htmlspecialchars($fk['COLUMN_NAME']) . "</td>";
        echo "<td>" . htmlspecialchars($fk['REFERENCED_TABLE_NAME']) . "</td>";
        echo "<td>" . htmlspecialchars($fk['REFERENCED_COLUMN_NAME']) . "</td>";
        echo "</tr>";
    }
    echo "</table><br>";
    
    echo "<h3>Conclusion:</h3>";
    echo "<p>This will show us the actual foreign key relationship between sale_items and sales tables.</p>";
    
} catch (Exception $e) {
    echo "❌ Error: " . htmlspecialchars($e->getMessage()) . "<br>";
}
?>
