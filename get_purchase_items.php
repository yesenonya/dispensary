<?php
require_once 'config.php';

// Check if user is logged in
requireLogin();

// Get purchase ID from request
$purchase_id = sanitize($_GET['purchase_id'] ?? '');

if (empty($purchase_id)) {
    echo json_encode(['success' => false, 'message' => 'Purchase ID is required']);
    exit;
}

// Initialize database connection
$database = new Database();
$db = $database->getConnection();

try {
    // Get purchase items with medicine details
    $query = "SELECT pi.*, m.name as medicine_name 
              FROM purchase_items pi 
              LEFT JOIN medicines m ON pi.medicine_id = m.id 
              WHERE pi.purchase_id = :purchase_id 
              ORDER BY pi.id";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(':purchase_id', $purchase_id);
    $stmt->execute();
    
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Format the response
    $formatted_items = [];
    foreach ($items as $item) {
        $formatted_items[] = [
            'medicine_name' => $item['medicine_name'] ?? 'Manual Entry',
            'quantity' => $item['quantity'],
            'unit_price' => $item['unit_price'],
            'total' => $item['total']
        ];
    }
    
    echo json_encode([
        'success' => true,
        'items' => $formatted_items
    ]);
    
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>
