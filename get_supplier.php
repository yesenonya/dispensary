<?php
/**
 * Get Supplier Data
 * 
 * Returns supplier data for editing in JSON format.
 */

require_once 'config.php';

// Check if user is logged in
requireLogin();

// Check permissions
if (!hasPermission('manage_suppliers')) {
    jsonResponse(['success' => false, 'error' => 'You do not have permission to manage suppliers']);
}

// Get supplier ID from URL
$supplierId = sanitize($_GET['id'] ?? '');

if (empty($supplierId)) {
    jsonResponse(['success' => false, 'error' => 'Supplier ID is required']);
}

// Initialize database connection
$database = new Database();
$pdo = $database->getConnection();

try {
    // Fetch supplier details
    $supplierQuery = "SELECT * FROM suppliers WHERE id = :supplier_id";
    $stmt = $pdo->prepare($supplierQuery);
    $stmt->bindParam(':supplier_id', $supplierId);
    $stmt->execute();
    $supplier = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$supplier) {
        jsonResponse(['success' => false, 'error' => 'Supplier not found']);
    }

    jsonResponse(['success' => true, 'supplier' => $supplier]);

} catch (Exception $e) {
    jsonResponse(['success' => false, 'error' => 'Failed to fetch supplier: ' . $e->getMessage()]);
}
?>
