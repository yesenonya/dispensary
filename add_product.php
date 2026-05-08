<?php
require_once 'config.php';

// Check if user is logged in
requireLogin();

// Check permissions
if (!hasPermission('manage_inventory')) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'error' => 'You do not have permission to add products']);
    exit;
}

// Initialize database connection
$database = new Database();
$db = $database->getConnection();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $errors = validateRequired([
        'name' => $_POST['name'] ?? '',
        'category' => $_POST['category'] ?? '',
        'unit_price' => $_POST['unit_price'] ?? '',
        'cost_price' => $_POST['cost_price'] ?? '',
        'current_stock' => $_POST['current_stock'] ?? '',
        'min_stock_level' => $_POST['min_stock_level'] ?? ''
    ]);
    
    if (empty($errors)) {
        $name = sanitize($_POST['name']);
        $category = sanitize($_POST['category']);
        $unit_price = floatval($_POST['unit_price']);
        $cost_price = floatval($_POST['cost_price']);
        $current_stock = intval($_POST['current_stock']);
        $min_stock_level = intval($_POST['min_stock_level']);
        $description = sanitize($_POST['description'] ?? '');
        
        $user = getCurrentUser();
        $branch = $_SESSION['branch'] ?? 'HQ';
        
        try {
            // Insert new product
            $query = "INSERT INTO products (name, category, description, unit_price, cost_price, current_stock, min_stock_level, is_active) 
                     VALUES (:name, :category, :description, :unit_price, :cost_price, :current_stock, :min_stock_level, 1)";
            
            $stmt = $db->prepare($query);
            $stmt->bindParam(':name', $name);
            $stmt->bindParam(':category', $category);
            $stmt->bindParam(':description', $description);
            $stmt->bindParam(':unit_price', $unit_price);
            $stmt->bindParam(':cost_price', $cost_price);
            $stmt->bindParam(':current_stock', $current_stock);
            $stmt->bindParam(':min_stock_level', $min_stock_level);
            $stmt->execute();
            
            $product_id = $db->lastInsertId();
            
            // Log activity
            logActivity($user['id'], 'Product Added', "Added new product: $name", $branch);
            
            header('Content-Type: application/json');
            echo json_encode([
                'success' => true, 
                'product_id' => $product_id,
                'message' => 'Product added successfully'
            ]);
            
        } catch (Exception $e) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'error' => 'Failed to add product: ' . $e->getMessage()]);
        }
    } else {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'error' => 'Please fill in all required fields']);
    }
} else {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'error' => 'Invalid request method']);
}
?>
