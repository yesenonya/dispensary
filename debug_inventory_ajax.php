<?php
// Add this at the very top of inventory.php to debug AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    // Enable error reporting for debugging
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
    
    // Log the incoming request
    error_log("Inventory AJAX Request: " . json_encode($_POST));
    
    // Set response headers
    header('Content-Type: application/json');
    
    try {
        require_once 'config.php';
        $database = new Database();
        $db = $database->getConnection();
        
        if (isset($_POST['action'])) {
            switch ($_POST['action']) {
                case 'add_product':
                    $errors = validateRequired([
                        'name' => $_POST['name'] ?? '',
                        'category' => $_POST['category'] ?? '',
                        'unit_price' => $_POST['unit_price'] ?? '',
                        'cost_price' => $_POST['cost_price'] ?? ''
                    ]);
                    
                    if (empty($errors)) {
                        $name = sanitize($_POST['name']);
                        $category = sanitize($_POST['category']);
                        $description = sanitize($_POST['description'] ?? '');
                        $unit_price = floatval($_POST['unit_price']);
                        $cost_price = floatval($_POST['cost_price']);
                        $current_stock = intval($_POST['current_stock'] ?? 0);
                        $min_stock_level = intval($_POST['min_stock_level'] ?? 10);
                        $max_stock_level = intval($_POST['max_stock_level'] ?? 1000);
                        $reorder_point = intval($_POST['reorder_point'] ?? 20);
                        $unit_of_measure = sanitize($_POST['unit_of_measure'] ?? 'units');
                        
                        $query = "INSERT INTO products (name, category, description, unit_price, cost_price, 
                                current_stock, min_stock_level, max_stock_level, reorder_point, unit_of_measure) 
                                VALUES (:name, :category, :description, :unit_price, :cost_price, 
                                :current_stock, :min_stock, :max_stock, :reorder, :uom)";
                        
                        $stmt = $db->prepare($query);
                        $stmt->bindParam(':name', $name);
                        $stmt->bindParam(':category', $category);
                        $stmt->bindParam(':description', $description);
                        $stmt->bindParam(':unit_price', $unit_price);
                        $stmt->bindParam(':cost_price', $cost_price);
                        $stmt->bindParam(':current_stock', $current_stock);
                        $stmt->bindParam(':min_stock', $min_stock_level);
                        $stmt->bindParam(':max_stock', $max_stock_level);
                        $stmt->bindParam(':reorder', $reorder_point);
                        $stmt->bindParam(':uom', $unit_of_measure);
                        
                        if ($stmt->execute()) {
                            $user = getCurrentUser();
                            $branch = $_SESSION['branch'] ?? 'HQ';
                            logActivity($user['id'], 'Product Added', "New product added: $name", $branch);
                            
                            // Debug: Log success
                            error_log("Product added successfully: $name");
                            
                            echo json_encode(['success' => true, 'message' => 'Product added successfully']);
                        } else {
                            $error_info = $stmt->errorInfo();
                            error_log("Product add failed: " . json_encode($error_info));
                            echo json_encode(['success' => false, 'error' => 'Failed to add product: ' . $error_info[2]]);
                        }
                    } else {
                        error_log("Validation errors: " . json_encode($errors));
                        echo json_encode(['success' => false, 'error' => 'Please fill in all required fields: ' . implode(', ', $errors)]);
                    }
                    break;
                    
                default:
                    echo json_encode(['success' => false, 'error' => 'Unknown action']);
                    break;
            }
        }
    } catch (Exception $e) {
        error_log("Exception in inventory AJAX: " . $e->getMessage());
        echo json_encode(['success' => false, 'error' => 'Server error: ' . $e->getMessage()]);
    }
    
    exit; // Important: exit after AJAX response
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Debug Inventory AJAX</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        .form-group { margin-bottom: 15px; }
        label { display: block; margin-bottom: 5px; font-weight: bold; }
        input, textarea, select { width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; }
        button { background: #007bff; color: white; padding: 10px 20px; border: none; border-radius: 4px; cursor: pointer; }
        button:hover { background: #0056b3; }
        .result { margin-top: 20px; padding: 10px; border-radius: 4px; }
        .success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .error { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        .debug { background: #e2e3e5; color: #383d41; border: 1px solid #d6d8db; font-family: monospace; }
    </style>
</head>
<body>
    <h2>Debug Inventory AJAX Request</h2>
    
    <form id="debugForm">
        <div class="form-group">
            <label>Product Name:</label>
            <input type="text" name="name" value="Debug Product" required>
        </div>
        
        <div class="form-group">
            <label>Category:</label>
            <input type="text" name="category" value="Debug Category" required>
        </div>
        
        <div class="form-group">
            <label>Description:</label>
            <textarea name="description">Debug Description</textarea>
        </div>
        
        <div class="form-group">
            <label>Unit Price:</label>
            <input type="text" name="unit_price" value="10.50" required>
        </div>
        
        <div class="form-group">
            <label>Cost Price:</label>
            <input type="text" name="cost_price" value="5.25" required>
        </div>
        
        <div class="form-group">
            <label>Current Stock:</label>
            <input type="text" name="current_stock" value="100">
        </div>
        
        <div class="form-group">
            <label>Min Stock Level:</label>
            <input type="text" name="min_stock_level" value="10">
        </div>
        
        <div class="form-group">
            <label>Max Stock Level:</label>
            <input type="text" name="max_stock_level" value="1000">
        </div>
        
        <div class="form-group">
            <label>Reorder Point:</label>
            <input type="text" name="reorder_point" value="20">
        </div>
        
        <div class="form-group">
            <label>Unit of Measure:</label>
            <input type="text" name="unit_of_measure" value="units">
        </div>
        
        <input type="hidden" name="action" value="add_product">
        
        <button type="submit">Test AJAX Product Save</button>
    </form>
    
    <div id="result"></div>
    
    <script>
        document.getElementById('debugForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            const resultDiv = document.getElementById('result');
            
            resultDiv.innerHTML = '<div class="result debug">Sending AJAX request...</div>';
            
            console.log('Sending request with data:');
            for (let [key, value] of formData.entries()) {
                console.log(key + ':', value);
            }
            
            fetch('debug_inventory_ajax.php', {
                method: 'POST',
                body: formData
            })
            .then(response => {
                console.log('Response status:', response.status);
                console.log('Response headers:', response.headers);
                
                return response.text().then(text => {
                    console.log('Raw response text:', text);
                    try {
                        return JSON.parse(text);
                    } catch (e) {
                        console.log('JSON parse error:', e);
                        throw new Error('Invalid JSON response: ' + text);
                    }
                });
            })
            .then(data => {
                console.log('Parsed data:', data);
                
                if (data.success) {
                    resultDiv.innerHTML = '<div class="result success">✅ Success: ' + data.message + '</div>';
                } else {
                    resultDiv.innerHTML = '<div class="result error">❌ Error: ' + data.error + '</div>';
                }
            })
            .catch(error => {
                console.error('Fetch error:', error);
                resultDiv.innerHTML = '<div class="result error">❌ Fetch Error: ' + error.message + '</div>';
            });
        });
    </script>
    
    <p><a href='inventory.php'>Go to Inventory Page</a></p>
</body>
</html>
