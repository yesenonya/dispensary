<?php
/**
 * Delete Purchase
 * 
 * Handles deletion of purchase transactions with proper inventory adjustment.
 */

require_once 'config.php';

// Check if user is logged in
requireLogin();

// Check permissions
if (!hasPermission('delete_purchases')) {
    jsonResponse(['success' => false, 'error' => 'You do not have permission to delete purchases']);
}

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'error' => 'Invalid request method']);
}

// Get purchase ID
$purchaseId = sanitize($_POST['purchase_id'] ?? '');

if (empty($purchaseId)) {
    jsonResponse(['success' => false, 'error' => 'Purchase ID is required']);
}

// Initialize database connection
$database = new Database();
$pdo = $database->getConnection();

try {
    // Start transaction
    $pdo->beginTransaction();
    
    // Get purchase details and items for inventory adjustment
    $purchaseQuery = "SELECT p.*, pi.product_id, pi.quantity 
                     FROM purchases p 
                     LEFT JOIN purchase_items pi ON p.id = pi.purchase_id 
                     WHERE p.id = :purchase_id";
    $stmt = $pdo->prepare($purchaseQuery);
    $stmt->bindParam(':purchase_id', $purchaseId);
    $stmt->execute();
    $purchaseData = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($purchaseData)) {
        throw new Exception('Purchase not found');
    }
    
    // Adjust inventory for each item (reduce stock since purchase is being deleted)
    foreach ($purchaseData as $item) {
        if (!empty($item['product_id']) && !empty($item['quantity'])) {
            // Reduce stock because the purchase that added stock is being deleted
            $updateStock = "UPDATE products SET current_stock = current_stock - :quantity WHERE id = :product_id";
            $stmt = $pdo->prepare($updateStock);
            $stmt->bindParam(':quantity', $item['quantity']);
            $stmt->bindParam(':product_id', $item['product_id']);
            $stmt->execute();
        }
    }
    
    // Delete purchase items first (foreign key constraint)
    $deleteItems = "DELETE FROM purchase_items WHERE purchase_id = :purchase_id";
    $stmt = $pdo->prepare($deleteItems);
    $stmt->bindParam(':purchase_id', $purchaseId);
    $stmt->execute();
    
    // Delete the purchase
    $deletePurchase = "DELETE FROM purchases WHERE id = :purchase_id";
    $stmt = $pdo->prepare($deletePurchase);
    $stmt->bindParam(':purchase_id', $purchaseId);
    $stmt->execute();
    
    // Log activity
    $user = getCurrentUser();
    logActivity($user['id'], 'Purchase Deleted', "Purchase $purchaseId deleted and inventory adjusted", $_SESSION['branch'] ?? 'HQ');
    
    // Commit transaction
    $pdo->commit();
    
    jsonResponse(['success' => true, 'message' => 'Purchase deleted successfully and inventory adjusted']);
    
} catch (Exception $e) {
    // Rollback transaction
    $pdo->rollBack();
    
    jsonResponse(['success' => false, 'error' => 'Failed to delete purchase: ' . $e->getMessage()]);
}
?>
