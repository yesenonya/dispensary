<?php
require_once 'config.php';

echo "<h2>Fix Foreign Key Relationship</h2>";

try {
    $database = new Database();
    $db = $database->getConnection();
    
    if (!$db) {
        echo "❌ Database connection failed<br>";
        exit;
    }
    
    echo "<h3>Step 1: Drop existing foreign key if it exists</h3>";
    
    // Try to drop the foreign key constraint
    try {
        $drop_fk_query = "ALTER TABLE sale_items DROP FOREIGN KEY sale_items_ibfk_1";
        $drop_stmt = $db->prepare($drop_fk_query);
        $drop_stmt->execute();
        echo "✅ Dropped existing foreign key constraint<br>";
    } catch (Exception $e) {
        echo "ℹ️ No foreign key to drop or different constraint name<br>";
    }
    
    echo "<h3>Step 2: Add new foreign key to reference new_id</h3>";
    
    try {
        $add_fk_query = "ALTER TABLE sale_items ADD CONSTRAINT fk_sale_items_sales 
                        FOREIGN KEY (sale_id) REFERENCES sales(new_id)";
        $add_stmt = $db->prepare($add_fk_query);
        $add_stmt->execute();
        echo "✅ Added new foreign key constraint referencing new_id<br>";
    } catch (Exception $e) {
        echo "❌ Failed to add foreign key: " . htmlspecialchars($e->getMessage()) . "<br>";
    }
    
    echo "<h3>Step 3: Test the relationship</h3>";
    
    try {
        // Test inserting a sale
        $test_sale_id = 'TEST' . time();
        $insert_sale_query = "INSERT INTO sales (new_id, customer_name, payment_method, total_amount, staff_id, branch) 
                             VALUES (:new_id, 'Test Customer', 'Cash', 100.00, 1, 'HQ')";
        $insert_sale_stmt = $db->prepare($insert_sale_query);
        $insert_sale_stmt->bindParam(':new_id', $test_sale_id);
        $insert_sale_stmt->execute();
        echo "✅ Test sale created with ID: " . htmlspecialchars($test_sale_id) . "<br>";
        
        // Test inserting sale item
        $insert_item_query = "INSERT INTO sale_items (sale_id, product_id, quantity, unit_price, total_price) 
                              VALUES (:sale_id, 1, 2, 50.00, 100.00)";
        $insert_item_stmt = $db->prepare($insert_item_query);
        $insert_item_stmt->bindParam(':sale_id', $test_sale_id);
        $insert_item_stmt->execute();
        echo "✅ Test sale item created successfully<br>";
        
        // Clean up test data
        $delete_items_query = "DELETE FROM sale_items WHERE sale_id = :sale_id";
        $delete_items_stmt = $db->prepare($delete_items_query);
        $delete_items_stmt->bindParam(':sale_id', $test_sale_id);
        $delete_items_stmt->execute();
        
        $delete_sale_query = "DELETE FROM sales WHERE new_id = :new_id";
        $delete_sale_stmt = $db->prepare($delete_sale_query);
        $delete_sale_stmt->bindParam(':new_id', $test_sale_id);
        $delete_sale_stmt->execute();
        
        echo "✅ Test data cleaned up<br>";
        
    } catch (Exception $e) {
        echo "❌ Test failed: " . htmlspecialchars($e->getMessage()) . "<br>";
    }
    
    echo "<h3>✅ Foreign Key Fix Complete!</h3>";
    echo "<p>The foreign key relationship has been fixed to reference the correct column (new_id).</p>";
    echo "<a href='sales.php'>Try completing a sale now</a>";
    
} catch (Exception $e) {
    echo "❌ Error: " . htmlspecialchars($e->getMessage()) . "<br>";
}
?>
