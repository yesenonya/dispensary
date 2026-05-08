<?php
// Test version of receipt endpoint without authentication
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "Content-Type: application/json\n\n";

try {
    require_once 'config.php';
    
    // Initialize database connection
    $database = new Database();
    $db = $database->getConnection();
    
    if (!$db) {
        echo json_encode(['success' => false, 'message' => 'Database connection failed']);
        exit;
    }
    
    // Get receipt type and date from request
    $receipt_type = $_GET['type'] ?? '';
    $receipt_date = $_GET['date'] ?? '';
    
    echo "DEBUG: Type = $receipt_type, Date = $receipt_date\n";
    
    if (empty($receipt_type) || empty($receipt_date)) {
        echo json_encode([
            'success' => false, 
            'message' => 'Missing parameters. Type: ' . $receipt_type . ', Date: ' . $receipt_date
        ]);
        exit;
    }
    
    switch ($receipt_type) {
        case 'sales':
            // Test simple query first
            $query = "SELECT COUNT(*) as count FROM sales WHERE DATE(sale_date) = DATE(:date)";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':date', $receipt_date);
            $stmt->execute();
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            
            echo "DEBUG: Found {$result['count']} sales records for date $receipt_date\n";
            
            if ($result['count'] > 0) {
                // Get actual sales data
                $query = "SELECT s.*, p.name as patient_name, u.full_name as staff_name
                         FROM sales s 
                         LEFT JOIN patients p ON s.patient_id = p.id 
                         LEFT JOIN users u ON s.staff_id = u.id
                         WHERE DATE(s.sale_date) = DATE(:date) 
                         ORDER BY s.sale_date DESC 
                         LIMIT 1";
                
                $stmt = $db->prepare($query);
                $stmt->bindParam(':date', $receipt_date);
                $stmt->execute();
                $receipt_data = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($receipt_data) {
                    echo json_encode([
                        'success' => true,
                        'message' => 'Test successful',
                        'debug_data' => $receipt_data,
                        'test_count' => $result['count']
                    ]);
                } else {
                    echo json_encode(['success' => false, 'message' => 'No sales data found despite count > 0']);
                }
            } else {
                echo json_encode(['success' => false, 'message' => 'No sales records found for date: ' . $receipt_date]);
            }
            break;
            
        default:
            echo json_encode(['success' => false, 'message' => 'Invalid receipt type: ' . $receipt_type]);
            break;
    }
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false, 
        'message' => 'Exception: ' . $e->getMessage(),
        'trace' => $e->getTraceAsString()
    ]);
}
?>
