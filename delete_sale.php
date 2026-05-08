<?php
/**
 * Delete Sale
 * 
 * Handles deletion of sales transactions with proper inventory restoration.
 */

require_once 'config.php';

// Check if user is logged in
requireLogin();

// Check permissions
if (!hasPermission('delete_sales')) {
    jsonResponse(['success' => false, 'error' => 'You do not have permission to delete sales']);
}

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'error' => 'Invalid request method']);
}

// Get sale ID
$saleId = sanitize($_POST['sale_id'] ?? '');

if (empty($saleId)) {
    jsonResponse(['success' => false, 'error' => 'Sale ID is required']);
}

// Initialize database connection
$database = new Database();
$pdo = $database->getConnection();

try {
    // Start transaction
    $pdo->beginTransaction();
    
    // Get sale details and items for inventory restoration
    $saleQuery = "SELECT s.*, si.product_id, si.quantity 
                  FROM sales s 
                  LEFT JOIN sale_items si ON s.id = si.sale_id 
                  WHERE s.id = :sale_id";
    $stmt = $pdo->prepare($saleQuery);
    $stmt->bindParam(':sale_id', $saleId);
    $stmt->execute();
    $saleData = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($saleData)) {
        throw new Exception('Sale not found');
    }
    
    // Restore inventory for each item
    foreach ($saleData as $item) {
        if (!empty($item['product_id']) && !empty($item['quantity'])) {
            $updateStock = "UPDATE products SET current_stock = current_stock + :quantity WHERE id = :product_id";
            $stmt = $pdo->prepare($updateStock);
            $stmt->bindParam(':quantity', $item['quantity']);
            $stmt->bindParam(':product_id', $item['product_id']);
            $stmt->execute();
        }
    }
    
    // Delete sale items first (foreign key constraint)
    $deleteItems = "DELETE FROM sale_items WHERE sale_id = :sale_id";
    $stmt = $pdo->prepare($deleteItems);
    $stmt->bindParam(':sale_id', $saleId);
    $stmt->execute();
    
    // Delete the sale
    $deleteSale = "DELETE FROM sales WHERE id = :sale_id";
    $stmt = $pdo->prepare($deleteSale);
    $stmt->bindParam(':sale_id', $saleId);
    $stmt->execute();
    
    // Log activity
    $user = getCurrentUser();
    logActivity($user['id'], 'Sale Deleted', "Sale $saleId deleted and inventory restored", $_SESSION['branch'] ?? 'HQ');
    
    // Commit transaction
    $pdo->commit();
    
    jsonResponse(['success' => true, 'message' => 'Sale deleted successfully and inventory restored']);
    
} catch (Exception $e) {
    // Rollback transaction
    $pdo->rollBack();
    
    jsonResponse(['success' => false, 'error' => 'Failed to delete sale: ' . $e->getMessage()]);
}
?>
