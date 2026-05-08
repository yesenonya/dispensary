<?php
require_once 'config.php';

$database = new Database();
$db = $database->getConnection();

echo "Clearing all test sales data...\n";

try {
    // First clear all sale items (due to foreign key constraint)
    $delete_items = $db->exec("DELETE FROM sale_items");
    echo "Deleted $delete_items sale items\n";
    
    // Then clear all sales
    $delete_sales = $db->exec("DELETE FROM sales");
    echo "Deleted $delete_sales sales\n";
    
    // Reset auto-increment counters
    $db->exec("ALTER TABLE sales AUTO_INCREMENT = 1");
    $db->exec("ALTER TABLE sale_items AUTO_INCREMENT = 1");
    echo "Reset auto-increment counters\n";
    
    // Verify the tables are empty
    $sales_count = $db->query("SELECT COUNT(*) as count FROM sales")->fetch(PDO::FETCH_ASSOC)['count'];
    $items_count = $db->query("SELECT COUNT(*) as count FROM sale_items")->fetch(PDO::FETCH_ASSOC)['count'];
    
    echo "\nVerification:\n";
    echo "Sales remaining: $sales_count\n";
    echo "Sale items remaining: $items_count\n";
    
    if ($sales_count == 0 && $items_count == 0) {
        echo "\n✅ All test sales cleared successfully!\n";
        echo "You can now start recording real sales with correct details.\n";
    } else {
        echo "\n❌ Some data remains - please check manually.\n";
    }
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>
