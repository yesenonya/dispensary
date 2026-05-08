<?php
require_once 'config.php';

// Simulate a sale submission
$_SERVER['REQUEST_METHOD'] = 'POST';
$_POST['action'] = 'complete_sale';
$_POST['items'] = json_encode([
    [
        'product_id' => 1,
        'product_name' => 'Amoxicillin 250mg',
        'quantity' => 1,
        'unit_price' => 100,
        'total_price' => 100
    ]
]);
$_POST['customer_name'] = 'Test Customer';
$_POST['payment_method'] = 'Cash';
$_POST['total_amount'] = 100;

// Mock user session
$_SESSION['user'] = ['id' => 1, 'full_name' => 'Test User'];
$_SESSION['branch'] = 'HQ';

echo "Testing sale process...\n";

$database = new Database();
$db = $database->getConnection();

try {
    // Get and validate form data
    $items = json_decode($_POST["items"] ?? "[]", true);
    $customer_name = sanitize($_POST["customer_name"] ?? "");
    $payment_method = sanitize($_POST["payment_method"] ?? "");
    $total_amount = floatval($_POST["total_amount"] ?? 0);
    
    if (empty($items) || empty($customer_name) || empty($payment_method)) {
        echo "ERROR: Missing required fields\n";
        exit;
    }
    
    echo "Validation passed\n";
    
    // Generate sale ID
    $sale_id = generateId("RCP");
    echo "Generated sale ID: $sale_id\n";
    
    // Start transaction
    $db->beginTransaction();
    
    // Insert sale
    $insert_query = "INSERT INTO sales (sale_id, customer_name, total_amount, payment_method, sale_date) 
                     VALUES (:sale_id, :customer_name, :total, :payment_method, NOW())";
    
    $stmt = $db->prepare($insert_query);
    $result = $stmt->execute([
        ":sale_id" => $sale_id,
        ":customer_name" => $customer_name,
        ":total" => $total_amount,
        ":payment_method" => $payment_method
    ]);
    
    if ($result) {
        echo "Sale inserted successfully\n";
        
        // Insert sale items
        foreach ($items as $index => $item) {
            $product_id = sanitize($item['product_id']);
            $quantity = sanitize($item['quantity']);
            $unit_price = sanitize($item['unit_price']);
            $total_price = sanitize($item['total_price']);
            $product_name = sanitize($item['product_name'] ?? '');
            
            $item_query = "INSERT INTO sale_items (sale_id, product_id, product_name, quantity, unit_price, total_price) 
                           VALUES (:sale_id, :product_id, :product_name, :quantity, :unit_price, :total_price)";
            
            $item_stmt = $db->prepare($item_query);
            $item_result = $item_stmt->execute([
                ':sale_id' => $sale_id,
                ':product_id' => $product_id,
                ':product_name' => $product_name,
                ':quantity' => $quantity,
                ':unit_price' => $unit_price,
                ':total_price' => $total_price
            ]);
            
            if ($item_result) {
                echo "Item " . ($index + 1) . " inserted successfully\n";
            } else {
                echo "ERROR: Failed to insert item " . ($index + 1) . "\n";
            }
        }
        
        $db->commit();
        echo "Transaction committed successfully\n";
        
        // Verify the sale was saved
        $verify_query = "SELECT s.*, si.product_name, si.quantity 
                        FROM sales s 
                        LEFT JOIN sale_items si ON s.sale_id = si.sale_id 
                        WHERE s.sale_id = :sale_id";
        $verify_stmt = $db->prepare($verify_query);
        $verify_stmt->bindParam(':sale_id', $sale_id);
        $verify_stmt->execute();
        $verify_result = $verify_stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo "\nVerification results:\n";
        foreach ($verify_result as $row) {
            echo json_encode($row) . "\n";
        }
        
    } else {
        echo "ERROR: Failed to insert sale\n";
    }
    
} catch (Exception $e) {
    $db->rollBack();
    echo "ERROR: " . $e->getMessage() . "\n";
}

echo "\nTest completed.\n";
?>
