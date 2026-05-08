<?php
require_once 'config.php';

echo "<h2>Sales Completion Debugger</h2>";

try {
    $database = new Database();
    $db = $database->getConnection();
    
    if (!$db) {
        echo "❌ Database connection failed<br>";
        exit;
    }
    
    echo "<h3>Step 1: Test Basic Sales INSERT</h3>";
    
    // Test the exact INSERT that sales.php uses
    try {
        $test_sale_id = 'TEST' . time();
        $query = "INSERT INTO sales (new_id, patient_id, customer_name, payment_method, prescription_id,
                discount_percentage, discount_amount, subtotal, vat_amount, total_amount, staff_id, branch, notes) 
                VALUES (:new_id, :patient_id, :customer_name, :payment_method, :prescription_id,
                :discount_pct, :discount_amt, :subtotal, :vat, :total, :staff_id, :branch, :notes)";
        
        $stmt = $db->prepare($query);
        $stmt->bindParam(':new_id', $test_sale_id);
        $stmt->bindValue(':patient_id', null);
        $stmt->bindValue(':customer_name', 'Test Customer');
        $stmt->bindValue(':payment_method', 'Cash');
        $stmt->bindValue(':prescription_id', null);
        $stmt->bindValue(':discount_pct', 0);
        $stmt->bindValue(':discount_amt', 0);
        $stmt->bindValue(':subtotal', 100);
        $stmt->bindValue(':vat', 0);
        $stmt->bindValue(':total', 100);
        $stmt->bindValue(':staff_id', 1);
        $stmt->bindValue(':branch', 'HQ');
        $stmt->bindValue(':notes', '');
        
        $stmt->execute();
        echo "✅ Basic sales INSERT successful<br>";
        
        // Clean up
        $delete_query = "DELETE FROM sales WHERE new_id = :new_id";
        $delete_stmt = $db->prepare($delete_query);
        $delete_stmt->bindParam(':new_id', $test_sale_id);
        $delete_stmt->execute();
        
    } catch (Exception $e) {
        echo "❌ Basic sales INSERT failed: " . htmlspecialchars($e->getMessage()) . "<br>";
    }
    
    echo "<h3>Step 2: Test Sale Items INSERT</h3>";
    
    try {
        // First create a test sale
        $test_sale_id = 'TEST' . time();
        $sale_query = "INSERT INTO sales (new_id, customer_name, payment_method, total_amount, staff_id, branch) 
                      VALUES (:new_id, 'Test Customer', 'Cash', 100.00, 1, 'HQ')";
        $sale_stmt = $db->prepare($sale_query);
        $sale_stmt->bindParam(':new_id', $test_sale_id);
        $sale_stmt->execute();
        
        // Now test sale items INSERT
        $item_query = "INSERT INTO sale_items (sale_id, product_id, quantity, unit_price, total_price) 
                      VALUES (:sale_id, :product_id, :quantity, :unit_price, :total_price)";
        
        $item_stmt = $db->prepare($item_query);
        $item_stmt->bindParam(':sale_id', $test_sale_id);
        $item_stmt->bindValue(':product_id', 1);
        $item_stmt->bindValue(':quantity', 2);
        $item_stmt->bindValue(':unit_price', 50);
        $item_stmt->bindValue(':total_price', 100);
        
        $item_stmt->execute();
        echo "✅ Sale items INSERT successful<br>";
        
        // Clean up
        $delete_items_query = "DELETE FROM sale_items WHERE sale_id = :sale_id";
        $delete_items_stmt = $db->prepare($delete_items_query);
        $delete_items_stmt->bindParam(':sale_id', $test_sale_id);
        $delete_items_stmt->execute();
        
        $delete_sale_query = "DELETE FROM sales WHERE new_id = :new_id";
        $delete_sale_stmt = $db->prepare($delete_sale_query);
        $delete_sale_stmt->bindParam(':new_id', $test_sale_id);
        $delete_sale_stmt->execute();
        
    } catch (Exception $e) {
        echo "❌ Sale items INSERT failed: " . htmlspecialchars($e->getMessage()) . "<br>";
    }
    
    echo "<h3>Step 3: Check Required Functions</h3>";
    
    // Check if generateId function exists
    if (function_exists('generateId')) {
        echo "✅ generateId function exists<br>";
        $test_id = generateId('RCP');
        echo "✅ generateId test: " . htmlspecialchars($test_id) . "<br>";
    } else {
        echo "❌ generateId function missing<br>";
    }
    
    // Check if getCurrentUser function exists
    if (function_exists('getCurrentUser')) {
        echo "✅ getCurrentUser function exists<br>";
        $test_user = getCurrentUser();
        if ($test_user && isset($test_user['id'])) {
            echo "✅ getCurrentUser test: User ID = " . htmlspecialchars($test_user['id']) . "<br>";
        } else {
            echo "❌ getCurrentUser returns invalid user data<br>";
        }
    } else {
        echo "❌ getCurrentUser function missing<br>";
    }
    
    echo "<h3>Step 4: Check Session Data</h3>";
    
    if (session_status() === PHP_SESSION_ACTIVE) {
        echo "✅ Session is active<br>";
        if (isset($_SESSION['branch'])) {
            echo "✅ Branch in session: " . htmlspecialchars($_SESSION['branch']) . "<br>";
        } else {
            echo "ℹ️ No branch in session, will use default 'HQ'<br>";
        }
    } else {
        echo "❌ Session not active<br>";
    }
    
    echo "<h3>Step 5: Check Products Table</h3>";
    
    try {
        $product_query = "SELECT COUNT(*) as count FROM products";
        $product_stmt = $db->prepare($product_query);
        $product_stmt->execute();
        $product_result = $product_stmt->fetch(PDO::FETCH_ASSOC);
        
        echo "✅ Products table has " . htmlspecialchars($product_result['count']) . " records<br>";
        
        if ($product_result['count'] > 0) {
            $sample_query = "SELECT id, name, current_stock FROM products LIMIT 1";
            $sample_stmt = $db->prepare($sample_query);
            $sample_stmt->execute();
            $sample_result = $sample_stmt->fetch(PDO::FETCH_ASSOC);
            
            echo "✅ Sample product: ID=" . htmlspecialchars($sample_result['id']) . 
                 ", Name=" . htmlspecialchars($sample_result['name']) . 
                 ", Stock=" . htmlspecialchars($sample_result['current_stock']) . "<br>";
        }
        
    } catch (Exception $e) {
        echo "❌ Products table check failed: " . htmlspecialchars($e->getMessage()) . "<br>";
    }
    
    echo "<h3>Step 6: Simulate Complete Sale Process</h3>";
    
    try {
        // Simulate the complete process
        $db->beginTransaction();
        
        $sale_id = generateId('RCP');
        $user = getCurrentUser();
        $branch = $_SESSION['branch'] ?? 'HQ';
        
        // Define all variables exactly like sales.php
        $patient_id = null;
        $customer_name = 'Debug Customer';
        $payment_method = 'Cash';
        $prescription_id = null;
        $discount_percentage = 0;
        $discount_amount = 0;
        $subtotal = 50;
        $vat_amount = 0;
        $total_amount = 50;
        $notes = 'Debug test sale';
        
        // Insert sale - exact same query as sales.php
        $sale_query = "INSERT INTO sales (new_id, patient_id, customer_name, payment_method, prescription_id,
                        discount_percentage, discount_amount, subtotal, vat_amount, total_amount, staff_id, branch, notes) 
                        VALUES (:new_id, :patient_id, :customer_name, :payment_method, :prescription_id,
                        :discount_pct, :discount_amt, :subtotal, :vat, :total, :staff_id, :branch, :notes)";
        
        $sale_stmt = $db->prepare($sale_query);
        $sale_stmt->bindParam(':new_id', $sale_id);
        $sale_stmt->bindParam(':patient_id', $patient_id);
        $sale_stmt->bindParam(':customer_name', $customer_name);
        $sale_stmt->bindParam(':payment_method', $payment_method);
        $sale_stmt->bindParam(':prescription_id', $prescription_id);
        $sale_stmt->bindParam(':discount_pct', $discount_percentage);
        $sale_stmt->bindParam(':discount_amt', $discount_amount);
        $sale_stmt->bindParam(':subtotal', $subtotal);
        $sale_stmt->bindParam(':vat', $vat_amount);
        $sale_stmt->bindParam(':total', $total_amount);
        $sale_stmt->bindParam(':staff_id', $user['id']);
        $sale_stmt->bindParam(':branch', $branch);
        $sale_stmt->bindParam(':notes', $notes);
        
        $sale_stmt->execute();
        
        // Insert sale item
        $item_query = "INSERT INTO sale_items (sale_id, product_id, quantity, unit_price, total_price) 
                      VALUES (:sale_id, :product_id, :quantity, :unit_price, :total_price)";
        
        $item_stmt = $db->prepare($item_query);
        $item_stmt->bindParam(':sale_id', $sale_id);
        $item_stmt->bindValue(':product_id', 1);
        $item_stmt->bindValue(':quantity', 1);
        $item_stmt->bindValue(':unit_price', 50);
        $item_stmt->bindValue(':total_price', 50);
        
        $item_stmt->execute();
        
        $db->commit();
        echo "✅ Complete sale process simulation successful<br>";
        
        // Clean up
        $delete_items_query = "DELETE FROM sale_items WHERE sale_id = :sale_id";
        $delete_items_stmt = $db->prepare($delete_items_query);
        $delete_items_stmt->bindParam(':sale_id', $sale_id);
        $delete_items_stmt->execute();
        
        $delete_sale_query = "DELETE FROM sales WHERE new_id = :new_id";
        $delete_sale_stmt = $db->prepare($delete_sale_query);
        $delete_sale_stmt->bindParam(':new_id', $sale_id);
        $delete_sale_stmt->execute();
        
    } catch (Exception $e) {
        $db->rollBack();
        echo "❌ Complete sale process failed: " . htmlspecialchars($e->getMessage()) . "<br>";
    }
    
    echo "<h3>✅ Debug Complete!</h3>";
    echo "<p>Check the results above to identify any issues with the sales completion process.</p>";
    
} catch (Exception $e) {
    echo "❌ Error: " . htmlspecialchars($e->getMessage()) . "<br>";
}
?>
