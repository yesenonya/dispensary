<?php
require_once 'config.php';

header('Content-Type: application/json');

try {
    $database = new Database();
    $db = $database->getConnection();
    
    $query = "SELECT s.*, p.name as patient_name, u.full_name as staff_name
             FROM sales s 
             LEFT JOIN patients p ON s.patient_id = p.id 
             LEFT JOIN users u ON s.staff_id = u.id
             ORDER BY s.sale_date DESC 
             LIMIT 10";
    
    $stmt = $db->prepare($query);
    $stmt->execute();
    $sales = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'sales' => $sales,
        'count' => count($sales)
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
?>
