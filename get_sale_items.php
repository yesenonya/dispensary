<?php
require_once 'config.php';

// Check if user is logged in
requireLogin();

// Get sale ID from request
$sale_id = sanitize($_GET['sale_id'] ?? '');

if (empty($sale_id)) {
    echo json_encode(['success' => false, 'message' => 'Sale ID is required']);
    exit;
}

// Initialize database connection
$database = new Database();
$db = $database->getConnection();

try {
    // Get sale items with medicine details
    $query = "SELECT si.*, m.name as medicine_name 
              FROM sale_items si 
              LEFT JOIN medicines m ON si.medicine_id = m.id 
              WHERE si.sale_id = :sale_id 
              ORDER BY si.id";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(':sale_id', $sale_id);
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
