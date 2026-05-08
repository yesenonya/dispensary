<?php
require_once 'config.php';

// Check if user is logged in
requireLogin();

// Check permissions
if (!hasPermission('manage_inventory')) {
    jsonResponse(['error' => 'You do not have permission to manage purchases'], 403);
}

// Handle POST request
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $database = new Database();
        $db = $database->getConnection();
        
        // Get form data with detailed debugging
        $supplier_id = sanitize($_POST['supplier_id'] ?? '');
        $product_id = sanitize($_POST['product_id'] ?? '');
        $quantity = intval($_POST['quantity'] ?? 0);
        $unit_price = floatval($_POST['unit_price'] ?? 0);
        $payment_method = sanitize($_POST['payment_method'] ?? 'Cash');
        
        // Debug: Log received data
        error_log("Purchase form data: supplier_id=$supplier_id, product_id=$product_id, quantity=$quantity, unit_price=$unit_price");
        
        // More lenient validation with detailed error messages
        $errors = [];
        
        if (empty($supplier_id)) {
            $errors[] = "Supplier is required";
        }
        
        if (empty($product_id)) {
            $errors[] = "Product is required";
        }
        
        if ($quantity <= 0) {
            $errors[] = "Quantity must be greater than 0";
        }
        
        if ($unit_price <= 0) {
            $errors[] = "Unit price must be greater than 0";
        }
        
        if (!empty($errors)) {
            jsonResponse(['error' => 'Validation failed: ' . implode(', ', $errors), 'details' => $errors], 400);
        }
        
        // Get product details
        $product_query = "SELECT name FROM products WHERE id = :product_id";
        $product_stmt = $db->prepare($product_query);
        $product_stmt->bindParam(':product_id', $product_id);
        $product_stmt->execute();
        $product = $product_stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$product) {
            jsonResponse(['error' => 'Product not found'], 404);
        }
        
        // Calculate total amount
        $total_amount = $quantity * $unit_price;
        
        // Start transaction
        $db->beginTransaction();
        
        // Insert purchase record
        $purchase_query = "INSERT INTO purchases (supplier_id, product_id, quantity, unit_price, total_amount, payment_method, branch, created_at) 
                          VALUES (:supplier_id, :product_id, :quantity, :unit_price, :total_amount, :payment_method, :branch, NOW())";
        $purchase_stmt = $db->prepare($purchase_query);
        $purchase_stmt->bindParam(':supplier_id', $supplier_id);
        $purchase_stmt->bindParam(':product_id', $product_id);
        $purchase_stmt->bindParam(':quantity', $quantity);
        $purchase_stmt->bindParam(':unit_price', $unit_price);
        $purchase_stmt->bindParam(':total_amount', $total_amount);
        $purchase_stmt->bindParam(':payment_method', $payment_method);
        $purchase_stmt->bindParam(':branch', $_SESSION['branch']);
        $purchase_stmt->execute();
        
        $purchase_id = $db->lastInsertId();
        
        // Update product stock (add to current stock)
        $stock_query = "UPDATE products SET current_stock = current_stock + :quantity, cost_price = :unit_price WHERE id = :product_id";
        $stock_stmt = $db->prepare($stock_query);
        $stock_stmt->bindParam(':quantity', $quantity);
        $stock_stmt->bindParam(':unit_price', $unit_price);
        $stock_stmt->bindParam(':product_id', $product_id);
        $stock_stmt->execute();
        
        // Log activity
        logActivity($_SESSION['user']['id'], 'Purchase', "Recorded purchase of {$product['name']} (Qty: {$quantity}, Total: {$total_amount})", $_SESSION['branch']);
        
        // Commit transaction
        $db->commit();
        
        // Return success response with purchase data for receipt
        jsonResponse([
            'success' => true,
            'purchase_id' => $purchase_id,
            'data' => [
                'supplier_id' => $supplier_id,
                'product_id' => $product_id,
                'product_name' => $product['name'],
                'quantity' => $quantity,
                'unit_price' => $unit_price,
                'total_amount' => $total_amount,
                'subtotal' => $total_amount,
                'payment_method' => $payment_method,
                'items' => [
                    [
                        'product_name' => $product['name'],
                        'quantity' => $quantity,
                        'unit_price' => $unit_price,
                        'total_price' => $total_amount
                    ]
                ]
            ]
        ]);
        
    } catch (PDOException $e) {
        // Rollback transaction on error
        if (isset($db) && $db->inTransaction()) {
            $db->rollBack();
        }
        jsonResponse(['error' => 'Database error: ' . $e->getMessage()], 500);
    } catch (Exception $e) {
        jsonResponse(['error' => 'Server error: ' . $e->getMessage()], 500);
    }
} else {
    jsonResponse(['error' => 'Invalid request method'], 405);
}
?>
