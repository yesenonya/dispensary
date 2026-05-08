<?php
require_once 'config.php';

global $db;

echo "=== SALES DATA CHECK ===\n";

// Check if sales table exists and has data
try {
    $stmt = $db->query('SELECT COUNT(*) as count FROM sales');
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "Sales records count: " . $result['count'] . "\n";
    
    if ($result['count'] > 0) {
        $stmt = $db->query('SELECT id, total_amount, created_at FROM sales LIMIT 5');
        $sales = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo "Recent sales:\n";
        foreach ($sales as $sale) {
            echo "Sale ID: " . $sale['id'] . ", Amount: " . $sale['total_amount'] . ", Date: " . $sale['created_at'] . "\n";
        }
    }
} catch (Exception $e) {
    echo "Error checking sales: " . $e->getMessage() . "\n";
}

echo "\n=== PURCHASES DATA CHECK ===\n";

// Check purchases for comparison
try {
    $stmt = $db->query('SELECT COUNT(*) as count FROM purchases');
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "Purchase records count: " . $result['count'] . "\n";
    
    if ($result['count'] > 0) {
        $stmt = $db->query('SELECT id, total_amount, created_at FROM purchases LIMIT 3');
        $purchases = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo "Recent purchases:\n";
        foreach ($purchases as $purchase) {
            echo "Purchase ID: " . $purchase['id'] . ", Amount: " . $purchase['total_amount'] . ", Date: " . $purchase['created_at'] . "\n";
        }
    }
} catch (Exception $e) {
    echo "Error checking purchases: " . $e->getMessage() . "\n";
}

echo "\n=== SALES TABLE STRUCTURE ===\n";
try {
    $stmt = $db->query('DESCRIBE sales');
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($columns as $column) {
        echo "Column: " . $column['Field'] . " | Type: " . $column['Type'] . "\n";
    }
} catch (Exception $e) {
    echo "Error describing sales table: " . $e->getMessage() . "\n";
}
?>
